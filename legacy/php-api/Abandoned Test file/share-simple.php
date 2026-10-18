<?php
// 简化版分享页面，用于测试
echo "PHP is working!";

// 获取景点ID
$buildingId = isset($_GET['id']) ? intval($_GET['id']) : 1;

// 设置基本信息（测试用）
$building = [
    'id' => $buildingId,
    'name' => '双塔寺',
    'description' => '双塔寺始建于北魏，是中国现存最古老的砖塔之一，也是山西地区重要的佛教胜地。',
    'location' => '山西省太原市',
    'visit_count' => 1234
];

$shareTitle = $building['name'] . ' - 晋中AR文化遗产';
$shareDescription = '发现晋中文化遗产之美，开启AR导览体验';
$shareImage = 'https://api.zwolno.icu/uploads/buildings/default.jpg';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($shareTitle); ?></title>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            color: #2d3748;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            min-height: 100vh;
            padding: 40px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #6366f1;
            margin-bottom: 10px;
        }
        
        .subtitle {
            font-size: 1.2rem;
            color: #64748b;
        }
        
        .content {
            background: #f8fafc;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .description {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #4a5568;
            margin-bottom: 20px;
        }
        
        .info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .info-item {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .info-number {
            font-size: 2rem;
            font-weight: 700;
            color: #6366f1;
            display: block;
        }
        
        .info-label {
            font-size: 0.9rem;
            color: #64748b;
            margin-top: 5px;
        }
        
        .buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .btn {
            padding: 15px 25px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: transform 0.2s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #06b6d4, #0ea5e9);
            color: white;
        }
        
        .footer {
            text-align: center;
            margin-top: 40px;
            padding: 20px;
            background: #1e293b;
            color: white;
            border-radius: 10px;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
            
            .title {
                font-size: 2rem;
            }
            
            .info {
                grid-template-columns: 1fr;
            }
            
            .buttons {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 class="title"><?php echo htmlspecialchars($building['name']); ?></h1>
            <p class="subtitle">晋中AR文化遗产 · 探索历史文化</p>
        </div>
        
        <div class="content">
            <div class="description">
                <?php echo htmlspecialchars($building['description']); ?>
            </div>
            
            <div class="info">
                <div class="info-item">
                    <span class="info-number"><?php echo number_format($building['visit_count']); ?></span>
                    <div class="info-label">访问量</div>
                </div>
                <div class="info-item">
                    <span class="info-number">★ 4.8</span>
                    <div class="info-label">用户评分</div>
                </div>
                <div class="info-item">
                    <span class="info-number">千年</span>
                    <div class="info-label">历史底蕴</div>
                </div>
            </div>
            
            <div class="buttons">
                <a href="#" class="btn btn-primary" onclick="alert('开启AR导览功能')">
                    🔍 开启AR导览
                </a>
                <a href="#" class="btn btn-secondary" onclick="shareBuilding()">
                    📤 分享给朋友
                </a>
            </div>
        </div>
        
        <div class="footer">
            <p><strong>晋中AR文化遗产</strong></p>
            <p>传承历史文化 · 拥抱科技未来</p>
        </div>
    </div>
    
    <script>
        function shareBuilding() {
            const shareData = {
                title: '<?php echo addslashes($shareTitle); ?>',
                text: '<?php echo addslashes($shareDescription); ?>',
                url: window.location.href
            };
            
            if (navigator.share) {
                navigator.share(shareData).catch(err => console.log('分享失败:', err));
            } else {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(window.location.href).then(() => {
                        alert('链接已复制到剪贴板！');
                    });
                } else {
                    prompt('请复制以下链接分享：', window.location.href);
                }
            }
        }
        
        console.log('页面加载完成，景点ID:', <?php echo $buildingId; ?>);
    </script>
</body>
</html> 