export const AI_BASE_URL = 'https://rizhao-api.waveary.com';
export const AI_TOKEN_KEY = 'rizhao.ai.access-token.v1';
export const AI_HISTORY_KEY = 'rizhao.ai.history.v1';
export const MAX_INPUT_LENGTH = 4000;

function failure(code, message, retryAfter = 0) {
  const error = new Error(message);
  error.code = code;
  error.retryAfter = retryAfter;
  return error;
}

export function validateAccessToken(value) {
  const token = typeof value === 'string' ? value.trim() : '';
  if (/^(?:sk-|Bearer\s)/i.test(token)) {
    throw failure('INVALID_TOKEN', '请填写服务器 APP_ACCESS_TOKEN 的值，不是 DeepSeek 密钥，也不用加 Bearer。');
  }
  if (token.length < 32 || token.length > 4096 || /\s/.test(token)) {
    throw failure('INVALID_TOKEN', '测试访问口令应为 32 至 4096 位，不能含空格或换行。');
  }
  return token;
}

// Send only completed pairs. Failed or cancelled questions never enter later context.
export function buildChatContext(history, question) {
  const content = typeof question === 'string' ? question.trim() : '';
  if (!content || content.length > MAX_INPUT_LENGTH) {
    throw failure('INVALID_INPUT', '请输入问题，每条最多 4000 字符。');
  }
  const pairs = [];
  for (let i = 0; i < history.length - 1; i++) {
    const user = history[i], assistant = history[i + 1];
    if (user.role !== 'user' || assistant.role !== 'assistant' ||
        user.status !== 'done' || assistant.status !== 'done') continue;
    if (![user.content, assistant.content].every(text => typeof text === 'string' && text.trim() && text.length <= 4000)) continue;
    pairs.push([{ role: 'user', content: user.content.trim() }, { role: 'assistant', content: assistant.content.trim() }]);
    i++;
  }
  const result = [{ role: 'user', content }];
  let total = content.length;
  for (let i = pairs.length - 1; i >= 0; i--) {
    const pair = pairs[i];
    const size = pair[0].content.length + pair[1].content.length;
    if (result.length + 2 > 20 || total + size > 12000) break;
    result.unshift(...pair);
    total += size;
  }
  return result;
}

const ERROR_MESSAGES = {
  400: '对话内容不符合接口要求，请缩短问题或开始新对话。',
  401: '测试访问口令无效，请打开“连接”检查配置。',
  413: '对话内容过长，请缩短问题后重试。',
  429: '请求过于频繁或服务额度已用完，请稍后再试。',
  502: '模型服务暂时不可用，请稍后重试。',
  504: '回复等待超时，请稍后重试。'
};

export function requestAiReply(messages, accessToken, client = uni) {
  const token = validateAccessToken(accessToken);
  let task, rejectRequest, settled = false;
  const promise = new Promise((resolve, reject) => {
    rejectRequest = reject;
    task = client.request({
      url: `${AI_BASE_URL}/api/chat`, method: 'POST', timeout: 130000,
      header: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
      data: { messages },
      success(res) {
        if (settled) return;
        settled = true;
        if (res.statusCode !== 200) {
          const headers = res.header || {};
          const seconds = Number(headers['Retry-After'] || headers['retry-after']);
          reject(failure(res.statusCode === 401 ? 'UNAUTHORIZED' : 'HTTP_ERROR',
            ERROR_MESSAGES[res.statusCode] || '服务暂时无法响应，请稍后重试。',
            res.statusCode === 429 && Number.isFinite(seconds) ? Math.max(0, seconds) : 0));
          return;
        }
        if (!res.data || typeof res.data.reply !== 'string' || !res.data.reply.trim()) {
          reject(failure('INVALID_REPLY', '服务未返回有效回答，请重试。'));
          return;
        }
        resolve({ content: res.data.reply.trim(), truncated: res.data.finishReason === 'length' });
      },
      fail(error) {
        if (settled) return;
        settled = true;
        reject(failure('NETWORK_ERROR', /timeout/i.test(error.errMsg || '')
          ? '回复等待超时。服务器可能已处理请求，重试会再次发送。'
          : '连接失败，请检查网络后重试。'));
      }
    });
  });
  return {
    promise,
    abort() {
      if (settled) return;
      settled = true;
      rejectRequest(failure('CANCELLED', '已停止等待。服务器可能已经处理请求。'));
      if (task && typeof task.abort === 'function') task.abort();
    }
  };
}

export function loadChatHistory(storage = uni) {
  try {
    const saved = storage.getStorageSync(AI_HISTORY_KEY);
    if (!Array.isArray(saved)) return [];
    return saved.slice(-60).filter(message => message && typeof message.id === 'string' &&
      ['user', 'assistant'].includes(message.role) && typeof message.content === 'string' &&
      message.content.length > 0 && message.content.length <= 16000 &&
      ['done', 'failed', 'pending'].includes(message.status))
      .map(message => ({
        id: message.id, role: message.role, content: message.content,
        status: message.status === 'pending' ? 'failed' : message.status,
        error: message.status === 'pending' ? '上次回复未完成，可重试。' : '',
        truncated: message.truncated === true
      }));
  } catch (_) { return []; }
}

export function saveChatHistory(messages, storage = uni) {
  storage.setStorageSync(AI_HISTORY_KEY, messages.slice(-60).map(message => ({
    id: message.id, role: message.role, content: message.content,
    status: message.status, truncated: message.truncated === true
  })));
}
