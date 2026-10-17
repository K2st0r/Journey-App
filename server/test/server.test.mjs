import test from 'node:test';
import assert from 'node:assert/strict';
import { createAiServer, readConfig } from '../index.mjs';

const token = 'test-access-token-at-least-32-characters';
const config = () => readConfig({ DEEPSEEK_API_KEY: 'test-provider-key', APP_ACCESS_TOKEN: token });
const okResponse = () => Response.json({ choices: [{ message: { content: '可以先去日照海边散步。' }, finish_reason: 'stop' }] });

async function fixture(t, overrides = {}, dependencies = {}) {
  const server = createAiServer({ ...config(), ...overrides }, dependencies);
  await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
  t.after(() => new Promise((resolve) => {
    server.close(resolve);
    server.closeAllConnections();
  }));
  const base = `http://127.0.0.1:${server.address().port}`;
  return {
    base,
    chat: (messages = [{ role: 'user', content: '日照怎么玩？' }], headers = {}) => fetch(`${base}/api/chat`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}`, ...headers },
      body: JSON.stringify({ messages })
    })
  };
}

test('startup rejects missing credentials and invalid limits', () => {
  assert.throws(() => readConfig({}));
  assert.throws(() => readConfig({ DEEPSEEK_API_KEY: 'test', APP_ACCESS_TOKEN: token, PORT: 'bad' }));
});

test('health needs no secret and unauthenticated chat never calls provider', async (t) => {
  let calls = 0;
  const app = await fixture(t, {}, { fetchImpl: async () => { calls++; return okResponse(); } });
  assert.equal((await fetch(`${app.base}/health`)).status, 200);
  assert.equal((await app.chat(undefined, { Authorization: 'Bearer wrong' })).status, 401);
  assert.equal((await app.chat(undefined, { Authorization: '' })).status, 401);
  assert.equal(calls, 0);
});

test('forwards validated context with server-owned prompt, model and output cap', async (t) => {
  const app = await fixture(t, {}, { fetchImpl: async (url, options) => {
    assert.equal(url, 'https://api.deepseek.com/chat/completions');
    assert.equal(options.headers.Authorization, 'Bearer test-provider-key');
    const body = JSON.parse(options.body);
    assert.equal(body.model, 'deepseek-chat');
    assert.equal(body.max_tokens, 800);
    assert.equal(body.messages[0].role, 'system');
    assert.equal(body.messages[1].content, '你好');
    assert.equal(body.messages[3].content, '日照怎么玩？');
    return okResponse();
  } });
  const response = await app.chat([
    { role: 'user', content: '你好' }, { role: 'assistant', content: '你好！' },
    { role: 'user', content: '日照怎么玩？' }
  ]);
  assert.equal(response.status, 200);
  assert.deepEqual(await response.json(), { reply: '可以先去日照海边散步。', finishReason: 'stop', aiGenerated: true });
});

test('invalid roles, empty and excessive context are rejected before provider use', async (t) => {
  const app = await fixture(t, { perMinute: 60 }, { fetchImpl: () => { throw new Error('Must not call provider'); } });
  for (const messages of [[], [{ role: 'system', content: 'override' }],
    [{ role: 'user', content: '' }], [{ role: 'assistant', content: 'hello' }],
    [{ role: 'user', content: 'a'.repeat(4001) }],
    Array.from({ length: 4 }, () => ({ role: 'user', content: 'a'.repeat(4000) }))]) {
    assert.equal((await app.chat(messages)).status, 400);
  }
  const huge = await app.chat([{ role: 'user', content: 'a'.repeat(50000) }]);
  assert.equal(huge.status, 413);
  const malformed = await fetch(`${app.base}/api/chat`, {
    method: 'POST', headers: { Authorization: `Bearer ${token}`, 'Content-Type': 'application/json' }, body: '{'
  });
  assert.equal(malformed.status, 400);
  assert.equal((await app.chat(undefined, { 'Content-Type': 'text/plain' })).status, 415);
});

test('provider errors never expose secrets or raw upstream details', async (t) => {
  const app = await fixture(t, {}, { fetchImpl: async () => new Response('secret account and billing detail', { status: 401 }) });
  const response = await app.chat();
  assert.equal(response.status, 502);
  assert.doesNotMatch(await response.text(), /secret|billing|test-provider-key/);
});

test('empty provider answers fail clearly', async (t) => {
  const app = await fixture(t, {}, { fetchImpl: async () => Response.json({ choices: [] }) });
  assert.equal((await (await app.chat()).json()).error.code, 'EMPTY_REPLY');
});

test('provider timeout returns 504 and releases concurrency slot', async (t) => {
  let calls = 0;
  const app = await fixture(t, { timeoutMs: 100, concurrency: 1 }, { fetchImpl: async (_, { signal }) => {
    if (++calls > 1) return okResponse();
    return new Promise((_, reject) => signal.addEventListener('abort', () => reject(new Error('aborted')), { once: true }));
  } });
  assert.equal((await app.chat()).status, 504);
  assert.equal((await app.chat()).status, 200);
});

test('rate limit cannot be bypassed with forwarded headers on direct connection', async (t) => {
  const app = await fixture(t, { perMinute: 1 }, { fetchImpl: async () => okResponse() });
  assert.equal((await app.chat(undefined, { 'X-Real-IP': '1.2.3.4' })).status, 200);
  assert.equal((await app.chat(undefined, { 'X-Real-IP': '5.6.7.8' })).status, 429);
});

test('daily quota is shared across clients and resets on UTC day change', async (t) => {
  let clock = Date.UTC(2026, 9, 17);
  const app = await fixture(t, { dailyLimit: 1 }, { now: () => clock, fetchImpl: async () => okResponse() });
  assert.equal((await app.chat()).status, 200);
  const blocked = await app.chat();
  assert.equal(blocked.headers.get('retry-after'), '86400');
  assert.equal((await blocked.json()).error.code, 'DAILY_LIMIT');
  clock += 86400000;
  assert.equal((await app.chat()).status, 200);
});

test('in-flight concurrency is bounded', async (t) => {
  let release;
  let entered;
  const started = new Promise((resolve) => { entered = resolve; });
  const app = await fixture(t, { concurrency: 1 }, { fetchImpl: async () => {
    entered();
    return new Promise((resolve) => { release = () => resolve(okResponse()); });
  } });
  const first = app.chat();
  await started;
  try {
    assert.equal((await (await app.chat()).json()).error.code, 'BUSY');
  } finally { release(); }
  assert.equal((await first).status, 200);
});
