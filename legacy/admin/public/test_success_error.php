<?php
// 测试success和error方法的返回格式

require_once '../application/common.php';

// 模拟Backend控制器的success方法行为
class TestController {
    
    public function testSuccess() {
        // 模拟FastAdmin Backend的success方法
        $data = [
            'code' => 1,
            'msg' => '编辑成功',
            'time' => time(),
            'data' => null
        ];
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        return;
    }
    
    public function testError() {
        // 模拟FastAdmin Backend的error方法
        $data = [
            'code' => 0,
            'msg' => '操作失败',
            'time' => time(),
            'data' => null
        ];
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        return;
    }
}

$test = new TestController();

$action = $_GET['action'] ?? 'success';

echo "<h2>FastAdmin Success/Error 格式测试</h2>";
echo "<p><a href='?action=success'>测试 Success</a> | <a href='?action=error'>测试 Error</a></p>";

if ($_GET['format'] == 'json') {
    // 直接返回JSON用于AJAX测试
    if ($action == 'success') {
        $test->testSuccess();
    } else {
        $test->testError();
    }
} else {
    // 显示格式用于查看
    echo "<h3>当前测试: " . ($action == 'success' ? 'Success' : 'Error') . " 格式</h3>";
    
    echo "<h4>JSON格式预览：</h4>";
    echo "<pre>";
    if ($action == 'success') {
        $data = [
            'code' => 1,
            'msg' => '编辑成功',
            'time' => time(),
            'data' => null
        ];
    } else {
        $data = [
            'code' => 0,
            'msg' => '操作失败',  
            'time' => time(),
            'data' => null
        ];
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    echo "</pre>";
    
    echo "<h4>AJAX测试：</h4>";
    echo "<button onclick='testAjax(\"" . $action . "\")'>发送AJAX请求</button>";
    echo "<div id='result' style='margin-top:10px;padding:10px;border:1px solid #ccc;'></div>";
    
    echo "<script>
    function testAjax(action) {
        fetch('?action=' + action + '&format=json')
        .then(response => response.json())
        .then(data => {
            document.getElementById('result').innerHTML = 
                '<strong>返回结果：</strong><br>' + 
                'Code: ' + data.code + '<br>' + 
                'Message: ' + data.msg + '<br>' +
                'Time: ' + data.time + '<br>' +
                'JSON: <pre>' + JSON.stringify(data, null, 2) + '</pre>';
        })
        .catch(error => {
            document.getElementById('result').innerHTML = '<span style=\"color:red;\">错误: ' + error + '</span>';
        });
    }
    </script>";
}
?>