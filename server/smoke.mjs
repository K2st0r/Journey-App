// One real, billable model request. Run explicitly after deployment.
const token = process.env.APP_ACCESS_TOKEN?.trim();
if (!token) throw new Error('APP_ACCESS_TOKEN is missing. Use --env-file=.env.');
const port = process.env.PORT || '3107';
try {
  const response = await fetch(`http://127.0.0.1:${port}/api/chat`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
    body: JSON.stringify({ messages: [{ role: 'user', content: '请用两句话介绍山东日照，不要编造实时信息。' }] }),
    signal: AbortSignal.timeout(70000)
  });
  console.log(`HTTP ${response.status}`);
  console.log(JSON.stringify(await response.json(), null, 2));
  if (!response.ok) process.exitCode = 1;
} catch {
  console.error('Smoke request failed: check service status, port and network.');
  process.exitCode = 1;
}
