# 游客登录功能部署指南

## 概述
游客登录功能允许用户无需注册即可快速体验应用。系统会自动为游客创建临时账号，昵称格式为"游客XXXX"（XXXX为4位随机数字）。

## 功能特点
- ✅ 自动创建游客账号
- ✅ 唯一用户名生成（guest_时间戳_随机码）
- ✅ 友好的昵称显示（游客XXXX）
- ✅ 完整的登录流程（包含token和用户信息）
- ✅ 数据库标记游客用户（is_guest字段）
- ✅ 专用游客头像

## 部署步骤

### 1. 数据库升级
首先需要为现有数据库添加游客支持字段：

```bash
# 在服务器上执行
cd /path/to/api-back
php tools/upgrade-guest-support.php
```

或者手动执行SQL：
```sql
-- 添加is_guest字段
ALTER TABLE users ADD COLUMN is_guest TINYINT(1) DEFAULT 0 COMMENT '是否为游客用户(0-否,1-是)';

-- 添加索引
ALTER TABLE users ADD INDEX idx_is_guest (is_guest);
```

### 2. 后端API部署
确保以下文件已正确部署：
- `api-back/user/guest-login.php` - 游客登录API
- `api-back/sql/add_guest_support.sql` - 数据库升级脚本
- `api-back/tools/upgrade-guest-support.php` - 升级工具

### 3. 前端更新
确保以下文件已更新：
- `api/user.js` - 添加guestLogin方法
- `pages/login/login.vue` - 更新游客登录逻辑
- `static/login/tourist.png` - 游客头像图标

### 4. 测试验证
执行测试脚本验证功能：

```bash
cd /path/to/api-back
php test-guest-login.php
```

### 5. 前端测试
在应用中点击游客登录按钮，检查：
- [ ] 是否显示"正在创建游客账号..."加载提示
- [ ] 是否成功创建游客账号
- [ ] 是否正确跳转到首页
- [ ] 用户信息是否正确显示

## API 接口

### 游客登录 API
```
POST /api/user/guest-login
```

**请求参数：** 无

**响应示例：**
```json
{
  "code": 200,
  "message": "游客登录成功",
  "data": {
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "userInfo": {
      "id": 123,
      "username": "guest_1704067200_1234",
      "nickname": "游客1234",
      "avatar": "/static/login/tourist.png",
      "gender": 0,
      "role": 0,
      "isGuest": true
    }
  }
}
```

## 数据库设计

### users 表新增字段
```sql
is_guest TINYINT(1) DEFAULT 0 COMMENT '是否为游客用户(0-否,1-是)'
```

### 游客用户特征
- 用户名格式：`guest_{timestamp}_{random4digits}`
- 昵称格式：`游客{random4digits}`
- 头像：`/static/login/tourist.png`
- is_guest：`1`
- 密码：系统生成（用户无需知道）

## 安全考虑

1. **用户名唯一性**：使用时间戳+随机码确保唯一性
2. **重试机制**：如果用户名冲突，最多重试5次
3. **密码安全**：游客密码经过哈希加密存储
4. **权限控制**：游客用户role为0（普通用户权限）
5. **日志记录**：所有游客登录操作都会记录日志

## 故障排除

### 常见问题

1. **数据库连接失败**
   - 检查数据库配置文件
   - 确认数据库服务正常运行

2. **is_guest字段不存在**
   - 运行数据库升级脚本
   - 手动执行SQL添加字段

3. **前端API调用失败**
   - 检查API路径配置
   - 确认后端API文件存在

4. **游客登录后权限异常**
   - 检查token生成逻辑
   - 验证用户信息存储

### 调试方法

1. **查看游客用户**：
```sql
SELECT * FROM users WHERE is_guest = 1 ORDER BY create_time DESC LIMIT 10;
```

2. **查看登录日志**：
检查服务器日志文件中的游客登录记录

3. **API测试**：
使用Postman或curl测试游客登录API

## 维护建议

1. **定期清理**：建议定期清理长期未使用的游客账号
2. **监控统计**：监控游客登录使用情况
3. **性能优化**：如果游客用户量大，考虑添加更多索引

## 更新记录
- 2025-01-XX：初始版本完成
- 添加了完整的前后端游客登录支持
- 实现了自动账号创建和唯一昵称生成
