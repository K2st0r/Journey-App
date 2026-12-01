<div align="center">
  <img src="docs/readme-cover.svg" alt="日照拾光：让每一次出发，都有故事可讲" width="100%" />
  <h1>日照拾光 · Rizhao Moments</h1>
  <p><strong>看见一座城，也讲好它的故事。</strong></p>
  <p>一个面向日照滨海文旅的 Android 应用原型，把旅行探索、文化内容与 AI 传播创作连接起来。</p>
  <p>
    <img src="https://img.shields.io/badge/平台-Android-2b856e?style=flat-square" alt="Android" />
    <img src="https://img.shields.io/badge/前端-uni--app-287a96?style=flat-square" alt="uni-app" />
    <img src="https://img.shields.io/badge/方向-AI%20文旅传播-d98d50?style=flat-square" alt="AI 文旅传播" />
    <img src="https://img.shields.io/badge/状态-参赛原型-666b78?style=flat-square" alt="参赛原型" />
  </p>
  <p>简体中文 · <a href="docs/i18n/en.md">English</a> · <a href="docs/i18n/ja.md">日本語</a> · <a href="docs/i18n/ko.md">한국어</a></p>
  <p><a href="#界面一览">界面一览</a> · <a href="#为什么是日照拾光">项目特色</a> · <a href="#探索体验">探索体验</a> · <a href="#当前进度">当前进度</a> · <a href="#本地运行">本地运行</a> · <a href="#使用与商业授权">使用与授权</a></p>
</div>

---

## 让日照的风景，成为能带走的故事

从海滨风光到地方文化，旅行中值得记住的不只是一个地点。**日照拾光**以日照为起点，将景点探索、文化内容与 AI 对话放进同一次旅程，尝试让游客看得更深入，也为讲述和分享提供灵感。

> **发现日照** → **了解背后的文化** → **与 AI 交流** → **把旅途讲给更多人听**

项目面向日照滨海文旅传播，参赛方向为 **AI 传播工具创新**。个性化行程建议和传播文案生成是后续建设方向，目前仍在完善。

## 界面一览

<table align="center">
  <tr>
    <td align="center"><img src="docs/showcase/discover.jpg" alt="景点列表界面" width="200" /><br /><strong>发现景点</strong></td>
    <td align="center"><img src="docs/showcase/spot.jpg" alt="景点详情界面" width="200" /><br /><strong>了解景点</strong></td>
  </tr>
  <tr>
    <td align="center"><img src="docs/showcase/culture.jpg" alt="文化内容详情界面" width="200" /><br /><strong>探索文化</strong></td>
    <td align="center"><img src="docs/showcase/navigation.jpg" alt="导航入口界面" width="200" /><br /><strong>导航入口</strong></td>
  </tr>
</table>

*截图来自历史版本，App 界面为简体中文。界面与当前版本可能不同，图中评分和数值仅供演示。*

## 为什么是日照拾光

- **一座城市，一条完整的探索线索**：从日照景点进入地方文化与遗产内容，把“去哪里”与“这里有什么故事”连接起来。

- **AI 陪你继续探索**：App 内可通过文字对话提出旅行与文化相关问题；支持连续追问、复制回答和本机保存最近对话，让灵感可以延续。

- **从图文走向多视角体验**：项目提供 AR、3D 与地图相关入口，为景点和文化内容探索提供更多呈现方式。

- **不止浏览，也期待分享**：社区与用户系统已有基础页面；项目正朝着行程建议、传播文案和分享体验持续完善，让发现有机会成为自己的旅行故事。

## 探索体验

| 你想做什么 | 可以从哪里开始 |
| :--- | :--- |
| 认识日照 | 浏览景点、文化遗产和旅行内容，发现值得了解的地方。 |
| 寻找灵感 | 打开 App 内 AI 聊天页，提出问题并继续追问。 |
| 换一种方式了解 | 从 AR、3D 和地图相关入口探索内容。 |
| 记录与交流 | 体验社区、商城及用户系统的基础页面。 |

> 项目仍为参赛原型，各功能成熟度不同。AR、3D、地图和业务页面的入口不代表完整服务或实景导航均已通过验收；AI 对话当前需要配置测试访问口令。

## 当前进度

- **已有基础**：日照景点与文化展示、AR/3D 内容入口，以及地图、社区、商城和用户系统的基础页面。
- **AI 对话**：四处入口已连接 App 内聊天页，后端通过 Node.js 服务转发模型请求；支持连续对话、取消等待、手动重试和本地记录。当前为受控测试，需要配置访问口令。
- **仍在完善**：真实设备上的模型对话、文化问答、个性化行程建议和传播文案生成。安卓模拟器曾在调试基座初始化时停留启动画面，设备端界面和软键盘验收尚未完成。
- **历史业务**：旧 PHP 接口、后台与下载站作为源码归档保留，尚未完成运行及安全审查，不应直接部署。

具体记录与已知限制见 [开发进度和历史记录](docs/project-history.md)，AI 后端配置和测试见 [后端说明](server/README.md)。

## 技术路径

```text
uni-app / Vue 前端（Android）
        │
        ├── 景点与文化 · AR / 3D · 地图 · 社区
        │
        └── App 内 AI 聊天页
                    │ HTTPS
                    ▼
             Node.js AI 服务
                    │
                    ▼
                模型 API
```

AI 服务要求 Node.js 22 或以上。模型密钥只配置在服务端；访问口令、地图密钥、签名文件等不应提交到仓库。当前共享测试口令属于演示方案，正式发布前仍需完善身份认证与额度管理。

## 本地运行

1. 克隆仓库并使用 **HBuilderX** 打开项目根目录。
2. 在项目根目录安装依赖：

   ```bash
   npm install
   ```

3. 启动 Android 模拟器或连接手机，在 HBuilderX 中选择 **运行 → 运行到手机或模拟器**。
4. 如需测试 AI 对话，按 [AI 后端说明](server/README.md)配置服务；在 App 的“测试连接”中填写服务端的 `APP_ACCESS_TOKEN`，不要填写模型密钥。

> 本项目为参赛开发原型，并非开箱即用的生产服务。部分历史接口依赖额外配置；设备运行与功能验收情况请参考上方进度说明。

## 项目结构

```text
pages/                  应用页面：景点、文化、AI、AR、社区等
static/                 应用静态资源
server/                 AI 对话服务与部署说明
legacy/                 旧业务接口、后台和下载站源码归档
tests/                  客户端测试
docs/                   项目介绍素材与开发记录
```

运行现有 AI 客户端与服务端测试：

```bash
node --test tests/ai-client.test.mjs server/test/server.test.mjs
```

## 使用与商业授权

- **个人非商业使用**：欢迎个人学习、研究和自行使用本项目。
- **商业使用**：如将本项目或其代码用于商业产品、商业服务或其他营利用途，请先联系我们，取得商业授权并按约定支付授权费用后再使用。具体授权范围和费用以双方约定为准。
- **第三方内容**：项目中包含的第三方组件、素材、SDK 和服务可能适用各自的许可或使用条款；使用前请自行核对并取得所需授权。本项目的授权说明不替代第三方授权。

📮 商业合作与授权：[malavehovarterls985@gmail.com](mailto:malavehovarterls985@gmail.com)

## 接下来的方向

- 完成真实设备上的 AI 对话与连续追问验收。
- 围绕日照文化问答、个性化行程建议和传播文案建立完整体验。
- 逐项核对历史业务接口，完善安全、稳定性与发布流程。

---

<div align="center">
  <strong>日出东方，故事从这里开始。</strong><br />
  <sub>RIZHAO · A JOURNEY WORTH SHARING</sub>
</div>
