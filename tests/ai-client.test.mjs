import { test, afterEach } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';

const source = fs.readFileSync(new URL('../api/ai.js', import.meta.url), 'utf8');
const moduleUrl = `data:text/javascript;base64,${Buffer.from(source).toString('base64')}`;
const ai = await import(moduleUrl);
const componentSource = fs.readFileSync(new URL('../pages/ai/chat.vue', import.meta.url), 'utf8')
  .match(/<script>([\s\S]*?)<\/script>/)[1].replace("'@/api/ai.js'", JSON.stringify(moduleUrl));
const component = (await import(`data:text/javascript;base64,${Buffer.from(componentSource).toString('base64')}`)).default;
const token = 'test-device-access-token-only-123456789';
const message = (role, content, status = 'done') => ({ id: `${role}-${content}`, role, content, status });
afterEach(() => { delete globalThis.uni; });

test('context excludes failed turns and retains recent complete pairs within both limits', () => {
  const history = [message('user', 'failed question', 'failed')];
  for (let i = 0; i < 20; i++) history.push(message('user', `question ${i}`), message('assistant', `answer ${i}`));
  const result = ai.buildChatContext(history, ' next ');
  assert.equal(result.length, 19);
  assert.deepEqual(result[0], { role: 'user', content: 'question 11' });
  assert.deepEqual(result.at(-1), { role: 'user', content: 'next' });
  const longHistory = Array.from({ length: 4 }, () => [message('user', 'a'.repeat(3000)), message('assistant', 'b'.repeat(3000))]).flat();
  assert.equal(ai.buildChatContext(longHistory, 'c'.repeat(4000)).length, 3);
  assert.throws(() => ai.buildChatContext([], ' '.repeat(12)));
  assert.throws(() => ai.buildChatContext([], 'x'.repeat(4001)));
});

test('provider keys, bearer prefixes and malformed access tokens are rejected', () => {
  for (const value of ['', 'short', 'sk-' + 'x'.repeat(40), 'Bearer ' + token, 'x '.repeat(40)]) {
    assert.throws(() => ai.validateAccessToken(value), { code: 'INVALID_TOKEN' });
  }
  assert.equal(ai.validateAccessToken(` ${token} `), token);
});

test('client sends only the selected context and device token to the fixed HTTPS endpoint', async () => {
  let request;
  const client = { request(options) { request = options; options.success({ statusCode: 200, data: { reply: ' 日照回答 ', finishReason: 'length' } }); } };
  const context = ai.buildChatContext([], '介绍日照');
  assert.deepEqual(await ai.requestAiReply(context, token, client).promise, { content: '日照回答', truncated: true });
  assert.equal(request.url, 'https://rizhao-api.waveary.com/api/chat');
  assert.equal(request.header.Authorization, `Bearer ${token}`);
  assert.deepEqual(request.data, { messages: context });
  assert.ok(request.timeout > 120000);
});

test('error bodies and HTML are not exposed; retry-after, malformed responses and network timeouts are handled', async () => {
  const responses = [
    [{ statusCode: 401, data: { error: { message: 'private upstream details' } } }, 'UNAUTHORIZED'],
    [{ statusCode: 429, header: { 'Retry-After': '5' }, data: '<html>private</html>' }, 'HTTP_ERROR'],
    [{ statusCode: 200, data: { reply: ' ' } }, 'INVALID_REPLY']
  ];
  for (const [response, code] of responses) {
    await assert.rejects(ai.requestAiReply([], token, { request(options) { options.success(response); } }).promise, error => {
      assert.equal(error.code, code);
      assert.ok(!/private|html/.test(error.message));
      if (response.statusCode === 429) assert.equal(error.retryAfter, 5);
      return true;
    });
  }
  await assert.rejects(ai.requestAiReply([], token, { request(options) { options.fail({ errMsg: 'request:fail timeout' }); } }).promise, { code: 'NETWORK_ERROR' });
});

test('cancellation aborts once and ignores late callbacks without retrying', async () => {
  let options, aborted = 0, calls = 0;
  const request = ai.requestAiReply([], token, { request(value) { calls++; options = value; return { abort() { aborted++; } }; } });
  const rejected = assert.rejects(request.promise, { code: 'CANCELLED' });
  request.abort();
  request.abort();
  options.success({ statusCode: 200, data: { reply: 'late answer' } });
  await rejected;
  assert.equal(aborted, 1);
  assert.equal(calls, 1);
});

test('history is bounded, strips arbitrary properties and recovers interrupted requests', () => {
  let saved;
  const history = Array.from({ length: 80 }, (_, i) => ({ ...message('user', `问题 ${i}`, 'pending'), secret: 'do not persist' }));
  ai.saveChatHistory(history, { setStorageSync(key, value) { assert.equal(key, ai.AI_HISTORY_KEY); saved = value; } });
  assert.equal(saved.length, 60);
  assert.equal(saved[0].secret, undefined);
  const loaded = ai.loadChatHistory({ getStorageSync() { return [...saved, null, { role: 'system', content: 'wrong' }]; } });
  assert.equal(loaded.at(-1).status, 'failed');
  assert.match(loaded.at(-1).error, /未完成/);
  assert.deepEqual(ai.loadChatHistory({ getStorageSync() { throw Error('storage unavailable'); } }), []);
});

function page() {
  const data = new Map([[ai.AI_TOKEN_KEY, token]]);
  const calls = [];
  globalThis.uni = {
    getStorageSync: key => data.get(key),
    setStorageSync: (key, value) => data.set(key, structuredClone(value)),
    removeStorageSync: key => data.delete(key),
    request(options) { calls.push(options); return { abort() {} }; },
    showToast() {}, hideKeyboard() {}
  };
  const vm = { ...component.data(), $nextTick: callback => callback() };
  for (const [name, method] of Object.entries(component.methods)) vm[name] = method.bind(vm);
  Object.defineProperty(vm, 'canSend', { get: () => component.computed.canSend.call(vm) });
  component.onLoad.call(vm);
  return { vm, calls, data };
}

test('page prevents duplicate sends and keeps completed context for a follow-up', async () => {
  const { vm, calls } = page();
  vm.draft = '介绍日照';
  const sending = vm.sendQuestion();
  await vm.sendQuestion();
  assert.equal(calls.length, 1);
  calls[0].success({ statusCode: 200, data: { reply: '日照在山东沿海。' } });
  await sending;
  assert.equal(vm.busy, false);
  assert.equal(vm.messages.length, 2);
  vm.draft = '那两天怎么玩？';
  const followup = vm.sendQuestion();
  assert.deepEqual(calls[1].data.messages.map(item => item.role), ['user', 'assistant', 'user']);
  calls[1].success({ statusCode: 200, data: { reply: '可以先看海。' } });
  await followup;
});

test('page retries a failed question without duplicating it or sending prior failed turns', async () => {
  const { vm, calls } = page();
  vm.draft = '看海';
  const sending = vm.sendQuestion();
  calls[0].fail({ errMsg: 'network disconnected' });
  await sending;
  assert.equal(vm.messages[0].status, 'failed');
  const retry = vm.retryLast();
  assert.equal(vm.messages.length, 1);
  assert.equal(calls[1].data.messages.length, 1);
  calls[1].success({ statusCode: 200, data: { reply: '可以了解万平口。' } });
  await retry;
  assert.equal(vm.messages.length, 2);
});

test('leaving the page aborts waiting and does not write a late answer into saved history', async () => {
  const { vm, calls, data } = page();
  vm.draft = '文化';
  const sending = vm.sendQuestion();
  component.onUnload.call(vm);
  calls[0].success({ statusCode: 200, data: { reply: 'late' } });
  await sending;
  const restored = ai.loadChatHistory({ getStorageSync: key => data.get(key) });
  assert.equal(restored.length, 1);
  assert.equal(restored[0].status, 'failed');
});
