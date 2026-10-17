import { createServer } from 'node:http';
import { timingSafeEqual } from 'node:crypto';
import { pathToFileURL } from 'node:url';

const MAX_BODY_BYTES = 48 * 1024;
const SYSTEM_PROMPT = `你是“日照同行”的文旅传播助手，用自然、清楚的中文帮助用户了解山东日照、规划游览和创作传播文案。
先回答用户当前的问题，必要时再询问日期、时间、预算、兴趣和出行方式，不要一次追问太多。
提供行程时说明是假设性的建议，考虑路程、休息与天气影响；提供文案时说明是 AI 生成草稿，供用户核实修改。
你当前没有联网检索、实时天气、票务、定位或预订工具。不要声称已查询、已预订或已执行操作。
不要编造历史典故、引用、开放时间、票价、电话和实时信息；不确定时明确说明，并建议以景区或政府官方发布为准。
避免夸大宣传和危险的赶海、游泳建议。尊重用户隐私，不索取身份证、密码或支付信息。`;

class HttpError extends Error {
  constructor(status, code, message) {
    super(message);
    this.status = status;
    this.code = code;
  }
}

export function readConfig(env = process.env) {
  const apiKey = env.DEEPSEEK_API_KEY?.trim();
  const accessToken = env.APP_ACCESS_TOKEN?.trim();
  if (!apiKey || !accessToken || accessToken.length < 32) {
    throw new Error('Set DEEPSEEK_API_KEY and APP_ACCESS_TOKEN (at least 32 characters) in the server .env.');
  }
  const integer = (name, fallback, min, max) => {
    const value = Number(env[name] ?? fallback);
    if (!Number.isInteger(value) || value < min || value > max) {
      throw new Error(`Invalid ${name}: expected integer ${min}..${max}`);
    }
    return value;
  };
  return {
    apiKey, accessToken,
    model: env.DEEPSEEK_MODEL?.trim() || 'deepseek-chat',
    port: integer('PORT', 3107, 1024, 65535),
    timeoutMs: integer('REQUEST_TIMEOUT_MS', 60000, 100, 120000),
    perMinute: integer('REQUESTS_PER_MINUTE', 6, 1, 60),
    dailyLimit: integer('MAX_DAILY_REQUESTS', 100, 1, 10000),
    concurrency: integer('MAX_CONCURRENT_REQUESTS', 2, 1, 10),
    outputTokens: integer('MAX_OUTPUT_TOKENS', 800, 64, 4096),
    trustNginx: env.TRUST_NGINX === 'true'
  };
}

function reply(res, status, payload, extraHeaders = {}) {
  if (res.destroyed || res.writableEnded) return;
  res.writeHead(status, {
    'Content-Type': 'application/json; charset=utf-8',
    'Cache-Control': 'no-store',
    'X-Content-Type-Options': 'nosniff',
    ...extraHeaders
  });
  res.end(JSON.stringify(payload));
}

async function readMessages(req) {
  if (!/^application\/json(?:\s*;|$)/i.test(req.headers['content-type'] || '')) {
    throw new HttpError(415, 'JSON_REQUIRED', '请使用 JSON 格式发送请求。');
  }
  if (Number(req.headers['content-length']) > MAX_BODY_BYTES) {
    throw new HttpError(413, 'BODY_TOO_LARGE', '输入内容过长，请缩短后重试。');
  }
  const chunks = [];
  let size = 0;
  for await (const chunk of req) {
    size += chunk.length;
    if (size > MAX_BODY_BYTES) {
      throw new HttpError(413, 'BODY_TOO_LARGE', '输入内容过长，请缩短后重试。');
    }
    chunks.push(chunk);
  }
  let data;
  try { data = JSON.parse(Buffer.concat(chunks).toString('utf8')); }
  catch { throw new HttpError(400, 'INVALID_JSON', '请求内容无法解析。'); }
  const messages = data?.messages;
  if (!Array.isArray(messages) || messages.length < 1 || messages.length > 20) {
    throw new HttpError(400, 'INVALID_MESSAGES', '请提供 1 至 20 条对话消息。');
  }
  let total = 0;
  const cleaned = messages.map((message) => {
    if (!message || !['user', 'assistant'].includes(message.role) ||
        typeof message.content !== 'string' || !message.content.trim() || message.content.length > 4000) {
      throw new HttpError(400, 'INVALID_MESSAGE', '消息角色或内容不符合要求，每条最多 4000 字符。');
    }
    total += message.content.length;
    return { role: message.role, content: message.content.trim() };
  });
  if (total > 12000 || cleaned.at(-1).role !== 'user') {
    throw new HttpError(400, 'INVALID_CONTEXT', '上下文最多 12000 字符，最后一条必须是用户消息。');
  }
  return cleaned;
}

export function createAiServer(config, { fetchImpl = fetch, now = Date.now } = {}) {
  const clients = new Map();
  let active = 0;
  let day = '';
  let dailyCount = 0;
  const expectedAuth = Buffer.from(`Bearer ${config.accessToken}`);
  const server = createServer(async (req, res) => {
    if (req.method === 'GET' && req.url === '/health') {
      return reply(res, 200, { ok: true, service: 'rizhao-ai' });
    }
    if (req.method !== 'POST' || req.url !== '/api/chat') {
      return reply(res, 404, { error: { code: 'NOT_FOUND', message: '接口不存在。' } });
    }
    const auth = Buffer.from(req.headers.authorization || '');
    if (auth.length !== expectedAuth.length || !timingSafeEqual(auth, expectedAuth)) {
      return reply(res, 401, { error: { code: 'UNAUTHORIZED', message: '访问凭证无效或未配置。' } });
    }
    let reserved = false;
    let controller;
    let timer;
    const onClose = () => { if (!res.writableEnded) controller?.abort(); };
    try {
      const time = now();
      // Bound the rate-limit map and expire idle clients without a background timer.
      for (const [key, value] of clients) {
        if (time - value.start >= 60000) clients.delete(key);
      }
      const ip = (config.trustNginx && req.headers['x-real-ip']) || req.socket.remoteAddress;
      let client = clients.get(ip);
      if (!client) {
        if (clients.size >= 10000) throw new HttpError(429, 'BUSY', '服务繁忙，请稍后重试。');
        client = { start: time, count: 0 };
        clients.set(ip, client);
      }
      if (client.count >= config.perMinute) {
        throw new HttpError(429, 'RATE_LIMIT', '发送过于频繁，请一分钟后重试。');
      }
      client.count += 1;
      const messages = await readMessages(req);
      const currentDay = new Date(now()).toISOString().slice(0, 10);
      if (day !== currentDay) { day = currentDay; dailyCount = 0; }
      if (dailyCount >= config.dailyLimit) {
        throw new HttpError(429, 'DAILY_LIMIT', '今日服务额度已用完，请明天再试。');
      }
      if (active >= config.concurrency) {
        throw new HttpError(429, 'BUSY', '助手正在处理其他请求，请稍后重试。');
      }
      if (res.destroyed) return;
      active += 1;
      dailyCount += 1;
      reserved = true;
      controller = new AbortController();
      res.on('close', onClose);
      timer = setTimeout(() => controller.abort(), config.timeoutMs);
      const upstream = await fetchImpl('https://api.deepseek.com/chat/completions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${config.apiKey}` },
        body: JSON.stringify({
          model: config.model,
          messages: [{ role: 'system', content: SYSTEM_PROMPT }, ...messages],
          stream: false,
          max_tokens: config.outputTokens
        }),
        signal: controller.signal
      });
      if (!upstream.ok) {
        await upstream.body?.cancel();
        // Never expose provider bodies, account details, or credentials to the client.
        throw new HttpError(502, 'MODEL_UNAVAILABLE', '模型服务暂时不可用，请联系管理员或稍后重试。');
      }
      const data = await upstream.json();
      const content = data?.choices?.[0]?.message?.content;
      if (typeof content !== 'string' || !content.trim()) {
        throw new HttpError(502, 'EMPTY_REPLY', '模型未返回有效内容，请重试。');
      }
      reply(res, 200, { reply: content.trim(), finishReason: data.choices[0].finish_reason || null, aiGenerated: true });
    } catch (error) {
      const failure = error instanceof HttpError ? error : controller?.signal.aborted
        ? new HttpError(504, 'TIMEOUT', '回复等待超时，请稍后重试。')
        : new HttpError(502, 'SERVICE_ERROR', '服务连接失败，请稍后重试。');
      const retryAfter = failure.code === 'DAILY_LIMIT'
        ? Math.max(1, Math.ceil((86400000 - (now() % 86400000)) / 1000))
        : failure.code === 'BUSY' ? 5 : 60;
      reply(res, failure.status, { error: { code: failure.code, message: failure.message } },
        failure.status === 429 ? { 'Retry-After': String(retryAfter) } : {});
    } finally {
      clearTimeout(timer);
      res.off('close', onClose);
      if (reserved) active -= 1;
    }
  });
  server.requestTimeout = 15000;
  server.headersTimeout = 10000;
  server.maxRequestsPerSocket = 100;
  return server;
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  try {
    const config = readConfig();
    const server = createAiServer(config);
    server.on('error', (error) => {
      console.error(`AI service could not start (${error.code || 'unknown'}).`);
      process.exitCode = 1;
    });
    server.listen(config.port, '127.0.0.1', () => {
      console.log(`Rizhao AI listening on 127.0.0.1:${config.port}`);
    });
    const shutdown = () => {
      server.close(() => process.exit(0));
      setTimeout(() => process.exit(1), 10000).unref();
    };
    process.on('SIGTERM', shutdown);
    process.on('SIGINT', shutdown);
  } catch (error) {
    console.error(error.message);
    process.exitCode = 1;
  }
}
