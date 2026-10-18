<?php
/**
 * 错误日志查看工具
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

$logFile = realpath(dirname(__FILE__) . '/../../logs/app_error.log');
$lines = isset($_GET['lines']) ? (int)$_GET['lines'] : 50;

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>App错误日志查看器</title>
    <style>
        body {
            font-family: 'Microsoft YaHei', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .content {
            padding: 20px;
        }
        .controls {
            margin-bottom: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
        }
        .controls a {
            display: inline-block;
            padding: 8px 15px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-right: 10px;
            margin-bottom: 5px;
        }
        .controls a:hover {
            background: #0056b3;
        }
        .log-content {
            background: #1e1e1e;
            color: #f8f8f2;
            padding: 20px;
            border-radius: 6px;
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 14px;
            line-height: 1.5;
            max-height: 600px;
            overflow-y: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .error-line {
            margin-bottom: 10px;
            padding: 5px;
            border-left: 3px solid #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
        }
        .timestamp {
            color: #50fa7b;
            font-weight: bold;
        }
        .level {
            color: #ff79c6;
            font-weight: bold;
        }
        .message {
            color: #f8f8f2;
        }
        .no-logs {
            text-align: center;
            color: #6c757d;
            font-style: italic;
            padding: 40px;
        }
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin: 15px 0;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 App错误日志查看器</h1>
            <p>实时查看智绘日照App控制器错误日志</p>
        </div>

        <div class="content">
            <div class="controls">
                <a href="?lines=20">最近20行</a>
                <a href="?lines=50">最近50行</a>
                <a href="?lines=100">最近100行</a>
                <a href="?lines=200">最近200行</a>
                <a href="?clear=1" onclick="return confirm('确定要清空日志吗？')">清空日志</a>
                <a href="javascript:location.reload()">刷新</a>
                <a href="../test/">返回测试中心</a>
            </div>

            <?php
            // 处理清空日志
            if (isset($_GET['clear'])) {
                if (file_exists($logFile)) {
                    file_put_contents($logFile, "# App错误日志\n# 格式：[时间] [级别] 错误信息\n");
                    echo '<div class="info-box"><strong>✅ 日志已清空</strong></div>';
                }
            }

            if (file_exists($logFile)) {
                $logContent = file_get_contents($logFile);
                
                if (trim($logContent)) {
                    // 按行分割并取最后N行
                    $logLines = explode("\n", $logContent);
                    $logLines = array_filter($logLines, function($line) {
                        return trim($line) && !str_starts_with(trim($line), '#');
                    });
                    
                    if (count($logLines) > 0) {
                        $logLines = array_slice($logLines, -$lines);
                        
                        echo '<div class="info-box">';
                        echo '<strong>📊 日志信息：</strong><br>';
                        echo '日志文件: ' . $logFile . '<br>';
                        echo '文件大小: ' . round(filesize($logFile) / 1024, 2) . ' KB<br>';
                        echo '显示行数: ' . count($logLines) . ' / 总共 ' . count(explode("\n", $logContent)) . ' 行<br>';
                        echo '最后更新: ' . date('Y-m-d H:i:s', filemtime($logFile));
                        echo '</div>';
                        
                        echo '<div class="log-content">';
                        foreach ($logLines as $line) {
                            if (trim($line)) {
                                // 解析日志行
                                if (preg_match('/\[([^\]]+)\]\s+\[([^\]]+)\]\s+(.+)/', $line, $matches)) {
                                    echo '<div class="error-line">';
                                    echo '<span class="timestamp">[' . $matches[1] . ']</span> ';
                                    echo '<span class="level">[' . $matches[2] . ']</span> ';
                                    echo '<span class="message">' . htmlspecialchars($matches[3]) . '</span>';
                                    echo '</div>';
                                } else {
                                    echo '<div>' . htmlspecialchars($line) . '</div>';
                                }
                            }
                        }
                        echo '</div>';
                    } else {
                        echo '<div class="no-logs">📝 日志文件为空或只包含注释</div>';
                    }
                } else {
                    echo '<div class="no-logs">📝 日志文件为空</div>';
                }
            } else {
                echo '<div class="no-logs">❌ 日志文件不存在: ' . $logFile . '</div>';
            }
            ?>

            <div style="margin-top: 30px; text-align: center; color: #6c757d; font-size: 14px;">
                查看时间: <?php echo date('Y-m-d H:i:s'); ?> | 
                访问IP: <?php echo $_SERVER['REMOTE_ADDR'] ?? '未知'; ?>
            </div>
        </div>
    </div>

    <script>
        // 自动刷新功能
        setInterval(function() {
            if (document.visibilityState === 'visible') {
                location.reload();
            }
        }, 10000); // 10秒自动刷新
    </script>
</body>
</html>