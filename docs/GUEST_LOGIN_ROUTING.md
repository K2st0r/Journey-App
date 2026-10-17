# 游客登录路由配置指南

## 路由配置完成

游客登录API的路由已成功配置到后端系统中。

### 🔄 配置内容

#### 1. **路由规则添加**
在 `api-back/index.php` 文件的用户模块路由中添加了：

```php
case 'guest-login':
    require_once __DIR__ . '/user/guest-login.php';
    break;
```

#### 2. **支持的URL格式**
以下URL格式都可以正确访问游客登录API：

- ✅ `POST /api/user/guest-login`
- ✅ `POST /user/guest-login`
- ✅ `POST api/user/guest-login`
- ✅ `POST user/guest-login`

#### 3. **API文档更新**
在后端API首页 (`/api/`) 添加了游客登录接口的说明：

```
POST /api/user/guest-login - 游客登录（自动创建游客账号）
```

### 🔧 路由工作原理

#### **请求处理流程**：
```
1. 前端请求 → /api/user/guest-login
2. .htaccess重写 → index.php
3. 路径解析 → module=user, action=guest-login
4. 路由匹配 → require_once user/guest-login.php
5. API执行 → 返回JSON响应
```

#### **路径解析逻辑**：
```php
// 解析URL: /api/user/guest-login
$module = 'user';        // 第一段
$action = 'guest-login'; // 第二段

// 匹配路由
if ($module === 'user') {
    switch ($action) {
        case 'guest-login':
            require_once __DIR__ . '/user/guest-login.php';
            break;
    }
}
```

### 📋 验证步骤

#### 1. **文件检查**
确保以下文件存在：
- [x] `api-back/user/guest-login.php` - API实现文件
- [x] `api-back/index.php` - 包含路由配置
- [x] `api-back/.htaccess` - URL重写规则

#### 2. **路由测试**
运行测试脚本验证路由配置：
```bash
cd api-back
php test-route-guest-login.php
```

#### 3. **API测试**
使用curl测试API功能：
```bash
# 完整测试
curl -X POST \
  https://your-domain.com/api/user/guest-login \
  -H 'Content-Type: application/json' \
  -d '{}'

# 简化测试
curl -X POST https://your-domain.com/api/user/guest-login
```

#### 4. **前端测试**
在应用中点击游客登录按钮，检查：
- [ ] 网络请求是否发送到正确的URL
- [ ] 是否收到正确的API响应
- [ ] 用户信息是否正确保存

### 🛡️ 安全配置

#### **CORS设置**
路由配置包含完整的CORS支持：
```php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization');
```

#### **请求方法检查**
API只接受POST请求：
```php
if (!checkRequestMethod('POST')) {
    jsonResponse(405, '方法不允许');
}
```

### 🔍 故障排除

#### **常见问题及解决方案**

1. **404错误 - API不存在**
   - 检查URL路径是否正确
   - 确认.htaccess文件存在且配置正确
   - 验证Apache mod_rewrite模块已启用

2. **500错误 - 服务器内部错误**
   - 检查guest-login.php文件语法
   - 确认数据库连接正常
   - 查看错误日志文件

3. **403错误 - 禁止访问**
   - 检查文件权限设置
   - 确认Web服务器可以访问PHP文件

4. **路由不匹配**
   - 运行`php test-route-guest-login.php`检查路由配置
   - 确认index.php中包含guest-login路由规则

#### **调试方法**

1. **查看访问日志**：
```bash
tail -f /var/log/apache2/access.log
# 或
tail -f api-back/debug.log
```

2. **查看错误日志**：
```bash
tail -f /var/log/apache2/error.log
# 或
tail -f api-back/logs/error.log
```

3. **测试基础路由**：
```bash
curl -I https://your-domain.com/api/
```

### 📊 性能考虑

#### **路由性能**
- 使用switch语句进行快速路由匹配
- 文件包含仅在匹配时执行
- 支持URL缓存（通过.htaccess配置）

#### **监控建议**
- 监控游客登录API的响应时间
- 记录游客账号创建频率
- 定期清理长期未使用的游客账号

### 🔄 更新记录

- **2025-01-XX**: 游客登录路由配置完成
- 在index.php中添加guest-login路由规则
- 更新API文档页面包含游客登录说明
- 创建路由测试和验证脚本

### 📞 技术支持

如果遇到路由相关问题：
1. 首先运行测试脚本进行诊断
2. 检查服务器配置和权限
3. 查看相关日志文件
4. 确认数据库连接和表结构

现在游客登录功能的路由已完全配置完成，可以正常使用！
