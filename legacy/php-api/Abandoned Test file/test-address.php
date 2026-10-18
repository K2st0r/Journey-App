<?php
// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// JWT相关常量
if (!defined('JWT_SECRET')) {
    define('JWT_SECRET', 'REPLACE_WITH_LOCAL_SECRET');
}
if (!defined('JWT_EXPIRE')) {
    define('JWT_EXPIRE', 3600); // 1小时
}

// 数据库配置常量
define('DB_HOST', 'localhost');
define('DB_NAME', 'api_zwolno_icu');
define('DB_USER', 'api_zwolno_icu');
define('DB_PASS', 'REPLACE_WITH_LOCAL_SECRET');
define('DB_CHARSET', 'utf8mb4');

// 日志记录函数
function logMessage($level, $message, $data = null) {
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] [$level] $message";
    if ($data !== null) {
        $logEntry .= " | Data: " . json_encode($data, JSON_UNESCAPED_UNICODE);
    }
    error_log($logEntry);
}

// 测试数据
$testUsers = [
    [
        'username' => 'test_user_address',
        'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
        'nickname' => '地址测试用户',
        'phone' => '13800138000',
        'email' => 'test_address@example.com'
    ]
];

$testAddresses = [
    [
        'name' => '张三',
        'phone' => '13800138001',
        'province' => '山西省',
        'city' => '太原市',
        'district' => '小店区',
        'detail' => '学府街道xxx小区1号楼101室',
        'is_default' => 1
    ],
    [
        'name' => '李四',
        'phone' => '13800138002',
        'province' => '山西省',
        'city' => '太原市',
        'district' => '迎泽区',
        'detail' => '柳巷街道xxx大厦2号楼202室',
        'is_default' => 0
    ],
    [
        'name' => '王五',
        'phone' => '13800138003',
        'province' => '北京市',
        'city' => '北京市',
        'district' => '朝阳区',
        'detail' => '三里屯街道xxx公寓3号楼303室',
        'is_default' => 0
    ]
];

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>地址管理测试页面</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 20px; 
            background-color: #f5f5f5; 
        }
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            background: white; 
            padding: 20px; 
            border-radius: 8px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
        }
        .section { 
            margin-bottom: 30px; 
            padding: 20px; 
            border: 1px solid #ddd; 
            border-radius: 5px; 
        }
        .section h3 { 
            margin-top: 0; 
            color: #333; 
            border-bottom: 2px solid #4CAF50; 
            padding-bottom: 10px; 
        }
        .button { 
            background-color: #4CAF50; 
            color: white; 
            padding: 10px 20px; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            margin: 5px; 
            font-size: 14px; 
        }
        .button:hover { 
            background-color: #45a049; 
        }
        .button.danger { 
            background-color: #f44336; 
        }
        .button.danger:hover { 
            background-color: #da190b; 
        }
        .result { 
            background-color: #f9f9f9; 
            padding: 15px; 
            border-radius: 4px; 
            margin-top: 10px; 
            white-space: pre-wrap; 
            font-family: monospace; 
            border-left: 4px solid #4CAF50; 
        }
        .error { 
            border-left-color: #f44336; 
            background-color: #ffebee; 
        }
        .status { 
            padding: 10px; 
            margin: 10px 0; 
            border-radius: 4px; 
        }
        .status.success { 
            background-color: #d4edda; 
            color: #155724; 
            border: 1px solid #c3e6cb; 
        }
        .status.error { 
            background-color: #f8d7da; 
            color: #721c24; 
            border: 1px solid #f5c6cb; 
        }
        .status.info { 
            background-color: #d1ecf1; 
            color: #0c5460; 
            border: 1px solid #bee5eb; 
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .address-list {
            margin-top: 20px;
        }
        .address-item {
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            margin-bottom: 10px;
            background-color: #fafafa;
        }
        .address-item.default {
            border-color: #4CAF50;
            background-color: #f1f8e9;
        }
        .address-actions {
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏠 地址管理测试页面</h1>
        <p>测试地址相关API功能</p>

        <!-- 基础环境检查 -->
        <div class="section">
            <h3>📋 基础环境检查</h3>
            <?php
            // 检查PHP版本
            echo "<div class='status info'>";
            echo "PHP版本: " . PHP_VERSION . "<br>";
            echo "当前时间: " . date('Y-m-d H:i:s') . "<br>";
            
            // 检查数据库连接
            try {
                $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
                $conn->set_charset(DB_CHARSET);
                
                if ($conn->connect_error) {
                    throw new Exception("数据库连接失败: " . $conn->connect_error);
                }
                
                echo "数据库连接: ✅ 成功<br>";
                echo "数据库名称: " . DB_NAME . "<br>";
                
                // 检查address表是否存在
                $result = $conn->query("SHOW TABLES LIKE 'address'");
                if ($result->num_rows > 0) {
                    echo "address表: ✅ 存在<br>";
                    
                    // 检查表结构
                    $result = $conn->query("DESCRIBE address");
                    echo "表字段: ";
                    $fields = [];
                    while ($row = $result->fetch_assoc()) {
                        $fields[] = $row['Field'];
                    }
                    echo implode(', ', $fields) . "<br>";
                } else {
                    echo "address表: ❌ 不存在<br>";
                }
                
                // 检查用户数量
                $result = $conn->query("SELECT COUNT(*) as count FROM users");
                $userCount = $result->fetch_assoc()['count'];
                echo "用户数量: " . $userCount . "<br>";
                
                // 检查地址数量
                $result = $conn->query("SELECT COUNT(*) as count FROM address");
                $addressCount = $result->fetch_assoc()['count'];
                echo "地址数量: " . $addressCount . "<br>";
                
                $conn->close();
                
            } catch (Exception $e) {
                echo "数据库连接: ❌ 失败 - " . $e->getMessage() . "<br>";
            }
            echo "</div>";
            ?>
        </div>

        <!-- 创建测试表 -->
        <div class="section">
            <h3>🏗️ 创建地址表</h3>
            <button class="button" onclick="createTables()">创建/更新地址表</button>
            <div id="createResult"></div>
        </div>

        <!-- 插入测试数据 -->
        <div class="section">
            <h3>📝 插入测试数据</h3>
            <button class="button" onclick="insertTestData()">插入测试用户</button>
            <button class="button" onclick="insertTestAddresses()">插入测试地址</button>
            <button class="button danger" onclick="clearTestData()">清空测试数据</button>
            <div id="insertResult"></div>
        </div>

        <!-- 手动添加地址 -->
        <div class="section">
            <h3>➕ 手动添加地址</h3>
            <form id="addAddressForm">
                <div class="form-group">
                    <label>收货人姓名:</label>
                    <input type="text" id="addressName" value="测试用户" required>
                </div>
                <div class="form-group">
                    <label>手机号码:</label>
                    <input type="text" id="addressPhone" value="13800138000" required>
                </div>
                <div class="form-group">
                    <label>省份:</label>
                    <input type="text" id="addressProvince" value="山西省" required>
                </div>
                <div class="form-group">
                    <label>城市:</label>
                    <input type="text" id="addressCity" value="太原市" required>
                </div>
                <div class="form-group">
                    <label>区县:</label>
                    <input type="text" id="addressDistrict" value="小店区" required>
                </div>
                <div class="form-group">
                    <label>详细地址:</label>
                    <input type="text" id="addressDetail" value="测试街道xxx号" required>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" id="isDefault"> 设为默认地址
                    </label>
                </div>
                <button type="button" class="button" onclick="addAddress()">添加地址</button>
            </form>
            <div id="addAddressResult"></div>
        </div>

        <!-- 地址列表 -->
        <div class="section">
            <h3>📋 地址列表管理</h3>
            <button class="button" onclick="loadAddressList()">刷新地址列表</button>
            <button class="button" onclick="loadDefaultAddress()">获取默认地址</button>
            <div id="addressListResult"></div>
        </div>

        <!-- API测试 -->
        <div class="section">
            <h3>🔧 API接口测试</h3>
            <button class="button" onclick="testGetAddressList()">测试GET /api/address</button>
            <button class="button" onclick="testGetDefaultAddress()">测试GET /api/address/default</button>
            <button class="button" onclick="testAddAddress()">测试POST /api/address</button>
            <div id="apiTestResult"></div>
        </div>
    </div>

    <script>
        // 创建表
        function createTables() {
            fetch('?action=createTables', {
                method: 'POST'
            })
            .then(response => response.text())
            .then(data => {
                document.getElementById('createResult').innerHTML = data;
            })
            .catch(error => {
                document.getElementById('createResult').innerHTML = '<div class="result error">请求失败: ' + error + '</div>';
            });
        }

        // 插入测试用户数据
        function insertTestData() {
            fetch('?action=insertTestData', {
                method: 'POST'
            })
            .then(response => response.text())
            .then(data => {
                document.getElementById('insertResult').innerHTML = data;
            })
            .catch(error => {
                document.getElementById('insertResult').innerHTML = '<div class="result error">请求失败: ' + error + '</div>';
            });
        }

        // 插入测试地址数据
        function insertTestAddresses() {
            fetch('?action=insertTestAddresses', {
                method: 'POST'
            })
            .then(response => response.text())
            .then(data => {
                document.getElementById('insertResult').innerHTML = data;
                loadAddressList(); // 自动刷新地址列表
            })
            .catch(error => {
                document.getElementById('insertResult').innerHTML = '<div class="result error">请求失败: ' + error + '</div>';
            });
        }

        // 清空测试数据
        function clearTestData() {
            if (confirm('确定要清空所有测试数据吗？')) {
                fetch('?action=clearTestData', {
                    method: 'POST'
                })
                .then(response => response.text())
                .then(data => {
                    document.getElementById('insertResult').innerHTML = data;
                    loadAddressList(); // 自动刷新地址列表
                })
                .catch(error => {
                    document.getElementById('insertResult').innerHTML = '<div class="result error">请求失败: ' + error + '</div>';
                });
            }
        }

        // 添加地址
        function addAddress() {
            const formData = {
                name: document.getElementById('addressName').value,
                phone: document.getElementById('addressPhone').value,
                province: document.getElementById('addressProvince').value,
                city: document.getElementById('addressCity').value,
                district: document.getElementById('addressDistrict').value,
                detail: document.getElementById('addressDetail').value,
                isDefault: document.getElementById('isDefault').checked ? 1 : 0
            };

            fetch('?action=addAddress', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.text())
            .then(data => {
                document.getElementById('addAddressResult').innerHTML = data;
                loadAddressList(); // 自动刷新地址列表
            })
            .catch(error => {
                document.getElementById('addAddressResult').innerHTML = '<div class="result error">请求失败: ' + error + '</div>';
            });
        }

        // 加载地址列表
        function loadAddressList() {
            fetch('?action=getAddressList', {
                method: 'GET'
            })
            .then(response => response.text())
            .then(data => {
                document.getElementById('addressListResult').innerHTML = data;
            })
            .catch(error => {
                document.getElementById('addressListResult').innerHTML = '<div class="result error">请求失败: ' + error + '</div>';
            });
        }

        // 加载默认地址
        function loadDefaultAddress() {
            fetch('?action=getDefaultAddress', {
                method: 'GET'
            })
            .then(response => response.text())
            .then(data => {
                document.getElementById('addressListResult').innerHTML = data;
            })
            .catch(error => {
                document.getElementById('addressListResult').innerHTML = '<div class="result error">请求失败: ' + error + '</div>';
            });
        }

        // 设置默认地址
        function setDefaultAddress(addressId) {
            fetch('?action=setDefaultAddress&id=' + addressId, {
                method: 'POST'
            })
            .then(response => response.text())
            .then(data => {
                alert('操作完成');
                loadAddressList(); // 刷新列表
            })
            .catch(error => {
                alert('操作失败: ' + error);
            });
        }

        // 删除地址
        function deleteAddress(addressId) {
            if (confirm('确定要删除这个地址吗？')) {
                fetch('?action=deleteAddress&id=' + addressId, {
                    method: 'POST'
                })
                .then(response => response.text())
                .then(data => {
                    alert('删除完成');
                    loadAddressList(); // 刷新列表
                })
                .catch(error => {
                    alert('删除失败: ' + error);
                });
            }
        }

        // API测试
        function testGetAddressList() {
            testApiCall('/api/address', 'GET');
        }

        function testGetDefaultAddress() {
            testApiCall('/api/address/default', 'GET');
        }

        function testAddAddress() {
            const testData = {
                name: 'API测试用户',
                phone: '13800138999',
                province: '山西省',
                city: '太原市',
                district: '万柏林区',
                detail: 'API测试地址',
                isDefault: 0
            };
            testApiCall('/api/address', 'POST', testData);
        }

        function testApiCall(url, method, data = null) {
            const options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': 'Bearer test_token_for_api_testing'
                }
            };

            if (data) {
                options.body = JSON.stringify(data);
            }

            fetch('?action=testApi&url=' + encodeURIComponent(url) + '&method=' + method + (data ? '&data=' + encodeURIComponent(JSON.stringify(data)) : ''), {
                method: 'POST'
            })
            .then(response => response.text())
            .then(result => {
                document.getElementById('apiTestResult').innerHTML = result;
            })
            .catch(error => {
                document.getElementById('apiTestResult').innerHTML = '<div class="result error">API测试失败: ' + error + '</div>';
            });
        }

        // 页面加载完成后自动加载地址列表
        window.onload = function() {
            loadAddressList();
        };
    </script>
</body>
</html>

<?php
// 处理AJAX请求
if (isset($_GET['action'])) {
    handleAction($_GET['action']);
    exit;
}

function handleAction($action) {
    global $testUsers, $testAddresses;
    
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->set_charset(DB_CHARSET);
        
        if ($conn->connect_error) {
            throw new Exception("数据库连接失败: " . $conn->connect_error);
        }
        
        switch ($action) {
            case 'createTables':
                createTables($conn);
                break;
            case 'insertTestData':
                insertTestData($conn, $testUsers);
                break;
            case 'insertTestAddresses':
                insertTestAddresses($conn, $testAddresses);
                break;
            case 'clearTestData':
                clearTestData($conn);
                break;
            case 'addAddress':
                addAddressManual($conn);
                break;
            case 'getAddressList':
                getAddressList($conn);
                break;
            case 'getDefaultAddress':
                getDefaultAddress($conn);
                break;
            case 'setDefaultAddress':
                setDefaultAddress($conn, $_GET['id']);
                break;
            case 'deleteAddress':
                deleteAddress($conn, $_GET['id']);
                break;
            case 'testApi':
                testApi();
                break;
            default:
                echo '<div class="result error">未知操作: ' . $action . '</div>';
        }
        
        $conn->close();
        
    } catch (Exception $e) {
        echo '<div class="result error">操作失败: ' . $e->getMessage() . '</div>';
    }
}

// 创建表
function createTables($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS `address` (
        `id` BIGINT PRIMARY KEY AUTO_INCREMENT,
        `user_id` BIGINT NOT NULL COMMENT '用户ID',
        `name` VARCHAR(50) NOT NULL COMMENT '收货人姓名',
        `phone` VARCHAR(20) NOT NULL COMMENT '收货人电话',
        `province` VARCHAR(20) NOT NULL COMMENT '省份',
        `city` VARCHAR(20) NOT NULL COMMENT '城市',
        `district` VARCHAR(20) NOT NULL COMMENT '区县',
        `detail` VARCHAR(200) NOT NULL COMMENT '详细地址',
        `is_default` TINYINT NOT NULL DEFAULT 0 COMMENT '是否默认地址：0-否，1-是',
        `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `update_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='收货地址表'";
    
    if ($conn->query($sql) === TRUE) {
        echo '<div class="result">address表创建/更新成功</div>';
    } else {
        throw new Exception("创建表失败: " . $conn->error);
    }
}

// 插入测试用户数据
function insertTestData($conn, $testUsers) {
    $successCount = 0;
    $errors = [];
    
    foreach ($testUsers as $user) {
        $sql = "INSERT IGNORE INTO users (username, password, nickname, phone, email, create_time) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssss", 
            $user['username'], 
            $user['password'], 
            $user['nickname'], 
            $user['phone'], 
            $user['email']
        );
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $successCount++;
            }
        } else {
            $errors[] = "插入用户 {$user['username']} 失败: " . $stmt->error;
        }
    }
    
    $result = "成功插入 $successCount 个测试用户";
    if (!empty($errors)) {
        $result .= "\n错误信息:\n" . implode("\n", $errors);
    }
    
    echo '<div class="result">' . nl2br($result) . '</div>';
}

// 插入测试地址数据
function insertTestAddresses($conn, $testAddresses) {
    // 获取测试用户ID
    $result = $conn->query("SELECT id FROM users WHERE username = 'test_user_address' LIMIT 1");
    if ($result->num_rows == 0) {
        echo '<div class="result error">请先创建测试用户</div>';
        return;
    }
    
    $userId = $result->fetch_assoc()['id'];
    
    $successCount = 0;
    $errors = [];
    
    foreach ($testAddresses as $address) {
        $sql = "INSERT INTO address (user_id, name, phone, province, city, district, detail, is_default) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issssssi", 
            $userId,
            $address['name'], 
            $address['phone'], 
            $address['province'], 
            $address['city'], 
            $address['district'], 
            $address['detail'],
            $address['is_default']
        );
        
        if ($stmt->execute()) {
            $successCount++;
        } else {
            $errors[] = "插入地址 {$address['name']} 失败: " . $stmt->error;
        }
    }
    
    $result = "成功插入 $successCount 个测试地址";
    if (!empty($errors)) {
        $result .= "\n错误信息:\n" . implode("\n", $errors);
    }
    
    echo '<div class="result">' . nl2br($result) . '</div>';
}

// 清空测试数据
function clearTestData($conn) {
    $conn->query("DELETE FROM address WHERE user_id IN (SELECT id FROM users WHERE username = 'test_user_address')");
    $deletedAddresses = $conn->affected_rows;
    
    $conn->query("DELETE FROM users WHERE username = 'test_user_address'");
    $deletedUsers = $conn->affected_rows;
    
    echo "<div class='result'>清空完成<br>删除地址: $deletedAddresses 条<br>删除用户: $deletedUsers 条</div>";
}

// 手动添加地址
function addAddressManual($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // 获取测试用户ID
    $result = $conn->query("SELECT id FROM users WHERE username = 'test_user_address' LIMIT 1");
    if ($result->num_rows == 0) {
        echo '<div class="result error">请先创建测试用户</div>';
        return;
    }
    
    $userId = $result->fetch_assoc()['id'];
    
    // 如果设置为默认地址，先将其他地址设为非默认
    if ($input['isDefault']) {
        $conn->query("UPDATE address SET is_default = 0 WHERE user_id = $userId");
    }
    
    $sql = "INSERT INTO address (user_id, name, phone, province, city, district, detail, is_default) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssssi", 
        $userId,
        $input['name'], 
        $input['phone'], 
        $input['province'], 
        $input['city'], 
        $input['district'], 
        $input['detail'],
        $input['isDefault']
    );
    
    if ($stmt->execute()) {
        echo '<div class="result">地址添加成功，ID: ' . $conn->insert_id . '</div>';
    } else {
        echo '<div class="result error">地址添加失败: ' . $stmt->error . '</div>';
    }
}

// 获取地址列表
function getAddressList($conn) {
    // 获取测试用户ID
    $result = $conn->query("SELECT id FROM users WHERE username = 'test_user_address' LIMIT 1");
    if ($result->num_rows == 0) {
        echo '<div class="result error">请先创建测试用户</div>';
        return;
    }
    
    $userId = $result->fetch_assoc()['id'];
    
    $sql = "SELECT * FROM address WHERE user_id = ? ORDER BY is_default DESC, create_time DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo '<div class="address-list">';
        echo '<h4>地址列表 (共 ' . $result->num_rows . ' 条)</h4>';
        
        while ($row = $result->fetch_assoc()) {
            $defaultClass = $row['is_default'] ? 'default' : '';
            $defaultLabel = $row['is_default'] ? ' [默认]' : '';
            
            echo '<div class="address-item ' . $defaultClass . '">';
            echo '<strong>' . htmlspecialchars($row['name']) . '</strong> ' . htmlspecialchars($row['phone']) . $defaultLabel . '<br>';
            echo htmlspecialchars($row['province'] . $row['city'] . $row['district'] . $row['detail']) . '<br>';
            echo '<small>创建时间: ' . $row['create_time'] . '</small>';
            echo '<div class="address-actions">';
            if (!$row['is_default']) {
                echo '<button class="button" onclick="setDefaultAddress(' . $row['id'] . ')">设为默认</button>';
            }
            echo '<button class="button danger" onclick="deleteAddress(' . $row['id'] . ')">删除</button>';
            echo '</div>';
            echo '</div>';
        }
        
        echo '</div>';
    } else {
        echo '<div class="result">暂无地址数据</div>';
    }
}

// 获取默认地址
function getDefaultAddress($conn) {
    // 获取测试用户ID
    $result = $conn->query("SELECT id FROM users WHERE username = 'test_user_address' LIMIT 1");
    if ($result->num_rows == 0) {
        echo '<div class="result error">请先创建测试用户</div>';
        return;
    }
    
    $userId = $result->fetch_assoc()['id'];
    
    $sql = "SELECT * FROM address WHERE user_id = ? AND is_default = 1 LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo '<div class="address-list">';
        echo '<h4>默认地址</h4>';
        echo '<div class="address-item default">';
        echo '<strong>' . htmlspecialchars($row['name']) . '</strong> ' . htmlspecialchars($row['phone']) . ' [默认]<br>';
        echo htmlspecialchars($row['province'] . $row['city'] . $row['district'] . $row['detail']) . '<br>';
        echo '<small>创建时间: ' . $row['create_time'] . '</small>';
        echo '</div>';
        echo '</div>';
    } else {
        echo '<div class="result">未找到默认地址</div>';
    }
}

// 设置默认地址
function setDefaultAddress($conn, $addressId) {
    // 获取测试用户ID
    $result = $conn->query("SELECT id FROM users WHERE username = 'test_user_address' LIMIT 1");
    if ($result->num_rows == 0) {
        return;
    }
    
    $userId = $result->fetch_assoc()['id'];
    
    // 先将所有地址设为非默认
    $conn->query("UPDATE address SET is_default = 0 WHERE user_id = $userId");
    
    // 设置指定地址为默认
    $sql = "UPDATE address SET is_default = 1 WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $addressId, $userId);
    $stmt->execute();
}

// 删除地址
function deleteAddress($conn, $addressId) {
    // 获取测试用户ID
    $result = $conn->query("SELECT id FROM users WHERE username = 'test_user_address' LIMIT 1");
    if ($result->num_rows == 0) {
        return;
    }
    
    $userId = $result->fetch_assoc()['id'];
    
    $sql = "DELETE FROM address WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $addressId, $userId);
    $stmt->execute();
}

// 测试API
function testApi() {
    $url = $_GET['url'];
    $method = $_GET['method'];
    $data = isset($_GET['data']) ? json_decode($_GET['data'], true) : null;
    
    // 构建完整的API URL
    $baseUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
    $apiUrl = $baseUrl . '/api-back/manage/address.php';
    
    // 如果URL包含路径参数，需要特殊处理
    if ($url !== '/api/address') {
        $apiUrl .= str_replace('/api/address', '', $url);
    }
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer test_token_for_api_testing'
    ];
    
    $options = [
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'timeout' => 10
        ]
    ];
    
    if ($data) {
        $options['http']['content'] = json_encode($data);
    }
    
    $context = stream_context_create($options);
    
    try {
        $response = @file_get_contents($apiUrl, false, $context);
        
        if ($response === false) {
            $error = error_get_last();
            throw new Exception("API请求失败: " . $error['message']);
        }
        
        echo '<div class="result">';
        echo '<strong>API测试结果:</strong><br>';
        echo 'URL: ' . $apiUrl . '<br>';
        echo 'Method: ' . $method . '<br>';
        if ($data) {
            echo 'Request Data: ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '<br>';
        }
        echo 'Response: <br>' . json_encode(json_decode($response), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        echo '</div>';
        
    } catch (Exception $e) {
        echo '<div class="result error">API测试失败: ' . $e->getMessage() . '</div>';
    }
}
?> 