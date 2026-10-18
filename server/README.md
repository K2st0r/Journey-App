# 日照同行 AI 后端 0.1.0

本服务将 App 的文字对话转发给 DeepSeek。要求 Node.js 22 或以上，无额外 npm 依赖，不在服务器运行模型。当前为受控测试版；App 四处 AI 入口已接入原生聊天页，设备配置测试口令后可进行实际联调。本次客户端更新不需要更换已部署的后端。

## 1. 上传与配置

在宝塔文件管理中，将部署包解压到 `/www/rizhao-ai`，确保 `index.mjs` 直接位于该目录，不要多套一层文件夹。不要将 `.env` 放在网站公开根目录。

宝塔终端执行：

```bash
cd /www/rizhao-ai
cp -n .env.example .env
node -e "console.log(require('node:crypto').randomBytes(32).toString('hex'))"
```

最后一条生成测试访问口令。在宝塔文件编辑器打开 `.env`：

- `DEEPSEEK_API_KEY` 填自己的 DeepSeek 密钥，不发到聊天或提交到 Git。
- `APP_ACCESS_TOKEN` 填刚生成的随机口令，不能与模型密钥相同。
- `TRUST_NGINX` 改为 `true`，仅在使用下方指定代理配置时启用。
- 其他配置先保留默认值，确认 3107 端口未被其他服务占用。

只填等号右边，不在值两侧添加空格。宝塔终端运行：

```bash
id www
test -x /www/server/nodejs/v24.22.0/bin/node
ss -ltnp 'sport = :3107'
chown -R root:www /www/rizhao-ai
chmod 750 /www/rizhao-ai
chmod 640 /www/rizhao-ai/.env
/www/server/nodejs/v24.22.0/bin/node --test
```

`id www` 应显示现有 www 用户；`test -x` 成功无输出；`ss` 应没有监听记录。如果不符合，先停止安装并检查，不要覆盖现有服务。测试全部使用模拟模型，不产生 API 费用。

## 2. 后台启动

使用系统自带 systemd，无需 PM2，不要同时在宝塔 Node 项目管理器中再启动一份。

```bash
cp /www/rizhao-ai/deploy/rizhao-ai.service /etc/systemd/system/rizhao-ai.service
systemctl daemon-reload
systemctl enable --now rizhao-ai
systemctl status rizhao-ai --no-pager
curl --max-time 10 http://127.0.0.1:3107/health
```

最后应返回 `{"ok":true,"service":"rizhao-ai"}`，这只说明进程存活，不代表模型可用。

如果启动失败，查看日志：

```bash
journalctl -u rizhao-ai -n 50 --no-pager
```

修改 `.env` 后用 `systemctl restart rizhao-ai` 生效。此服务绑定 `127.0.0.1`，不要在安全组或防火墙开放 3107。升级 Node 后，需相应调整 service 文件中的绝对路径，再执行 daemon-reload 和重启。

## 3. 连接 HTTPS

宝塔 → 网站 → **rizhao-api.waveary.com** → 设置 → 配置文件。先备份当前配置，将 `deploy/nginx-locations.conf` 中的两个 `location` 块加到现有 `server { ... }` 内，不要替换整个文件，不要修改原 Waveary.com 站点、SSL 或证书验证配置。若已有同名 location，先核对冲突，不要重复添加。

先检测语法，只有成功后才重载：

```bash
/www/server/nginx/sbin/nginx -t
```

成功后在宝塔重载 Nginx。访问 `https://rizhao-api.waveary.com/health` 应返回相同 JSON，再开启这个新站点的强制 HTTPS。

如果出现 502，检查服务状态和代理端口。如果 404，核对是否编辑了正确站点以及 location 是否生效。如果是 HTML 拦截页，检查 WAF/站点访问规则，不要全局关闭网站防护。

## 4. 验证真实模型

以下命令会发起 **一次收费的 DeepSeek 请求**，模型密钥从 `.env` 读取，不进入命令历史：

```bash
cd /www/rizhao-ai
/www/server/nodejs/v24.22.0/bin/node --env-file=.env smoke.mjs
```

应返回 HTTP 200 和日照介绍。若失败，检查模型名称、密钥、账户余额及服务器出站 HTTPS；服务对 App 隐藏供应商详细错误，以免泄露账户信息。

## 接口约定

`POST /api/chat`，请求头为 `Content-Type: application/json` 和 `Authorization: Bearer <APP_ACCESS_TOKEN>`。这是测试访问口令，绝不是 DeepSeek 密钥。

```json
{
  "messages": [
    { "role": "user", "content": "我有半天时间，想在日照看看海。" }
  ]
}
```

App 下次请求附带前面 user/assistant 消息，服务端不存历史。最多 20 条，每条 4000 字符，合计 12000 字符，最后一条必须是 user。system 提示词、模型、输出上限均由服务端控制。

```json
{
  "reply": "模型回答文本",
  "finishReason": "stop",
  "aiGenerated": true
}
```

App 应显示 AI 内容提示；`finishReason` 为 `length` 表示输出到达上限，不应自动重复收费请求。失败返回 `{"error":{"code":"...","message":"中文提示"}}`：401 为访问口令无效；429 为频率、并发或日额度限制；502 为模型或网络异常；504 为等待超时。当前不支持流式输出，也不放行跨域浏览器调用；Android 原生 uni.request 不需要浏览器 CORS。

## App 内接入

在 HBuilderX 将当前根项目运行到 Android，点击首页、景点导览、AR 导航或“我的”中的 AI 入口，均进入 `pages/ai/chat`。首次在“测试连接”填写本服务 `.env` 中 `APP_ACCESS_TOKEN` 的值，只保存在设备；不要把 DeepSeek 密钥填写进 App。已保存时点击“连接”可重新配置。

App 发送最近完整的成功问答与当前问题，按消息条数和字符数双重裁剪；服务器不保存历史，App 在本机保留最近 60 条，点击“新对话”可清除。失败重试由用户主动发起，429 按 Retry-After 暂停发送；停止或离开页面会停止客户端等待，但已发送的请求仍可能产生模型费用。

本机验证：在根目录执行 `node --test tests/ai-client.test.mjs server/test/server.test.mjs`。自动测试使用模拟上游和请求，不产生 API 费用。端到端验收需在设备配置访问口令，确认中文回答、连续追问、断网与重新进入页面行为。

## 当前保护与边界

- 默认每 IP 每分钟 6 次、全服务并发 2 次、每天最多 100 次上游尝试、每次最多输出 800 tokens；失败的上游尝试也消耗次数，不自动重试。
- 限额是单进程内存计数，每日按 UTC 切换，重启会清零；不等于严格费用上限，需结合供应商可用的余额和用量管理。不要部署多实例绕过计数。
- 测试口令用于少量受邀设备，不能当作公开 App 的用户身份认证。公开发布前必须增加用户登录、可撤销凭证和持久化的用户额度；App 内置共享口令可以被提取。
- `TRUST_NGINX=true` 只信任 Nginx 覆写的 X-Real-IP，不信任客户端转发链；前面若有 CDN，应重新核对真实 IP 配置。日志不记录对话和密钥。
- 此版没有知识库、实时数据或事实核验工具，提示词只能降低编造风险，不能保证事实准确。App 需要用户核实生成内容。

## 更新与回滚

更新前备份旧部署代码及 `.env`，保留在非公开目录。上传新代码时保留原 `.env`，先测试再重启，验证 health 和一次真实请求。回滚时恢复上一份代码并重启。本服务未触碰数据库和原网站。
