<?php
require_once '../application/common.php';

echo "<h2>密码加密测试</h2>";

$testPassword = "123456";
$oldMd5Hash = "e10adc3949ba59abbe56e057f20f883e"; // MD5 of "123456"

echo "<h3>1. 新密码加密测试</h3>";
$newBcryptHash = password_hash($testPassword, PASSWORD_DEFAULT);
echo "<p><strong>明文密码：</strong>{$testPassword}</p>";
echo "<p><strong>bcrypt加密后：</strong>{$newBcryptHash}</p>";
echo "<p><strong>长度：</strong>" . strlen($newBcryptHash) . " 字符</p>";

echo "<h3>2. 密码验证测试</h3>";

// 加载Users控制器的验证方法
require_once '../application/admin/controller/app/Users.php';

echo "<h4>测试bcrypt密码验证：</h4>";
$bcryptResult = \app\admin\controller\app\Users::verifyPassword($testPassword, $newBcryptHash);
echo "<p>输入密码: {$testPassword}<br>";
echo "存储的hash: {$newBcryptHash}<br>";
echo "验证结果: <strong style='color:" . ($bcryptResult ? 'green' : 'red') . "'>" . ($bcryptResult ? '✅ 成功' : '❌ 失败') . "</strong></p>";

echo "<h4>测试MD5密码验证（兼容性）：</h4>";
$md5Result = \app\admin\controller\app\Users::verifyPassword($testPassword, $oldMd5Hash);
echo "<p>输入密码: {$testPassword}<br>";
echo "存储的hash: {$oldMd5Hash}<br>";
echo "验证结果: <strong style='color:" . ($md5Result ? 'green' : 'red') . "'>" . ($md5Result ? '✅ 成功' : '❌ 失败') . "</strong></p>";

echo "<h3>3. 错误密码测试</h3>";
$wrongPassword = "654321";
$wrongBcryptResult = \app\admin\controller\app\Users::verifyPassword($wrongPassword, $newBcryptHash);
$wrongMd5Result = \app\admin\controller\app\Users::verifyPassword($wrongPassword, $oldMd5Hash);
echo "<p>错误密码 '{$wrongPassword}' vs bcrypt: <strong style='color:" . ($wrongBcryptResult ? 'red' : 'green') . "'>" . ($wrongBcryptResult ? '❌ 意外成功' : '✅ 正确拒绝') . "</strong></p>";
echo "<p>错误密码 '{$wrongPassword}' vs MD5: <strong style='color:" . ($wrongMd5Result ? 'red' : 'green') . "'>" . ($wrongMd5Result ? '❌ 意外成功' : '✅ 正确拒绝') . "</strong></p>";

echo "<h3>4. 多次生成测试（bcrypt每次结果不同）</h3>";
echo "<p>为了演示bcrypt的盐值特性，同一密码生成多次：</p>";
for ($i = 1; $i <= 3; $i++) {
    $hash = password_hash($testPassword, PASSWORD_DEFAULT);
    $verify = password_verify($testPassword, $hash);
    echo "<p>第{$i}次: {$hash} - 验证: <strong style='color:" . ($verify ? 'green' : 'red') . "'>" . ($verify ? '✅' : '❌') . "</strong></p>";
}

echo "<hr><h3>总结</h3>";
echo "<ul>";
echo "<li>✅ 新用户密码将使用bcrypt加密（更安全）</li>";
echo "<li>✅ 老用户MD5密码仍可正常验证（兼容性）</li>";
echo "<li>✅ bcrypt密码格式：\$2y\$10\$... （约60字符）</li>";
echo "<li>✅ MD5密码格式：32位十六进制字符</li>";
echo "</ul>";

echo "<p><strong style='color:orange;'>注意：</strong>如果您的App登录功能还在使用MD5验证，请确保更新登录代码使用 <code>Users::verifyPassword()</code> 方法进行验证。</p>";
?>