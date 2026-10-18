<?php
/**
 * 智绘日照FastAdmin测试入口页面
 */
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>智绘日照FastAdmin测试中心</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Microsoft YaHei', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #333;
        }
        .container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
            text-align: center;
            max-width: 600px;
            width: 90%;
        }
        .logo {
            font-size: 48px;
            margin-bottom: 20px;
        }
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-weight: 300;
            font-size: 28px;
        }
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 16px;
        }
        .test-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        .test-card {
            background: linear-gradient(45deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            text-decoration: none;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
        }
        .test-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.2);
            text-decoration: none;
            color: white;
        }
        .test-card.database {
            background: linear-gradient(45deg, #4facfe 0%, #00f2fe 100%);
        }
        .test-card.config {
            background: linear-gradient(45deg, #43e97b 0%, #38f9d7 100%);
        }
        .test-card.model {
            background: linear-gradient(45deg, #fa709a 0%, #fee140 100%);
        }
        .card-icon {
            font-size: 32px;
            margin-bottom: 15px;
            display: block;
        }
        .card-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .card-desc {
            font-size: 14px;
            opacity: 0.9;
        }
        .info-section {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            text-align: left;
        }
        .info-title {
            font-weight: 600;
            margin-bottom: 10px;
            color: #495057;
        }
        .info-list {
            list-style: none;
            padding: 0;
        }
        .info-list li {
            padding: 5px 0;
            border-bottom: 1px solid #e9ecef;
        }
        .info-list li:last-child {
            border-bottom: none;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            background: #28a745;
            color: white;
            border-radius: 12px;
            font-size: 12px;
            margin-left: 10px;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
            color: #6c757d;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">🏗️</div>
        <h1>智绘日照FastAdmin测试中心</h1>
        <p class="subtitle">双数据库连接配置测试与验证平台</p>

        <div class="test-cards">
            <a href="env_test.php" class="test-card database">
                <span class="card-icon">🌟</span>
                <div class="card-title">环境配置测试</div>
                <div class="card-desc">基于.env文件的完整测试 (推荐)</div>
            </a>

            <a href="simple_test.php" class="test-card config">
                <span class="card-icon">⚡</span>
                <div class="card-title">简化版测试</div>
                <div class="card-desc">原生PDO连接测试，无框架依赖</div>
            </a>

            <a href="config_test.php" class="test-card model">
                <span class="card-icon">⚙️</span>
                <div class="card-title">配置文件测试</div>
                <div class="card-desc">验证database.php配置参数</div>
            </a>
        </div>

        <div class="info-section">
            <div class="info-title">📋 测试项目清单</div>
            <ul class="info-list">
                <li>✅ 数据库配置文件已更新 <span class="status-badge">完成</span></li>
                <li>✅ 双数据库连接配置 <span class="status-badge">完成</span></li>
                <li>🔄 App业务模型创建 <span class="status-badge" style="background:#ffc107;">进行中</span></li>
                <li>⏳ 后台菜单结构设计 <span class="status-badge" style="background:#6c757d;">待开始</span></li>
                <li>⏳ 控制器与视图创建 <span class="status-badge" style="background:#6c757d;">待开始</span></li>
            </ul>
        </div>

        <div class="info-section">
            <div class="info-title">🗂️ 系统配置信息</div>
            <ul class="info-list">
                <li><strong>数据库名称:</strong> api_zwolno_icu</li>
                <li><strong>FastAdmin表前缀:</strong> fa_</li>
                <li><strong>App业务表前缀:</strong> 无前缀</li>
                <li><strong>测试环境:</strong> <?php echo $_SERVER['SERVER_NAME'] ?? 'localhost'; ?></li>
                <li><strong>PHP版本:</strong> <?php echo PHP_VERSION; ?></li>
            </ul>
        </div>

        <div class="footer">
            <p>测试时间: <?php echo date('Y-m-d H:i:s'); ?></p>
            <p>访问路径: <?php echo $_SERVER['REQUEST_URI'] ?? '/admin/test/'; ?></p>
        </div>
    </div>

    <script>
        // 简单的交互效果
        document.querySelectorAll('.test-card').forEach(card => {
            card.addEventListener('click', function(e) {
                // 添加点击动画
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 150);
            });
        });
    </script>
</body>
</html>