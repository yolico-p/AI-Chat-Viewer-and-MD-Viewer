# AI Chat Viewer - 部署配置说明

## 环境变量配置

本项目使用环境变量来管理敏感配置信息，避免将密码等敏感信息提交到代码仓库。

### 方法一：使用 .env 文件（推荐）

1. 复制 `.env.example` 文件为 `.env`：
   ```bash
   cp .env.example .env
   ```

2. 编辑 `.env` 文件，填入实际的数据库配置：
   ```
   DB_HOST=localhost
   DB_NAME=ai_chat_viewer
   DB_USER=ai_chat_viewer
   DB_PASS=your_actual_password
   ```

3. 确保 `.env` 文件不会被提交到 Git（已在 `.gitignore` 中配置）

### 方法二：系统环境变量

在服务器上设置系统环境变量：

**Linux/Mac:**
```bash
export DB_HOST=localhost
export DB_NAME=ai_chat_viewer
export DB_USER=ai_chat_viewer
export DB_PASS=your_actual_password
```

**Windows:**
```powershell
setx DB_HOST "localhost"
setx DB_NAME "ai_chat_viewer"
setx DB_USER "ai_chat_viewer"
setx DB_PASS "your_actual_password"
```

### 方法三：Web 服务器配置

**Apache (.htaccess):**
```apache
SetEnv DB_HOST localhost
SetEnv DB_NAME ai_chat_viewer
SetEnv DB_USER ai_chat_viewer
SetEnv DB_PASS your_actual_password
```

**Nginx (配合 PHP-FPM):**
```nginx
fastcgi_param DB_HOST localhost;
fastcgi_param DB_NAME ai_chat_viewer;
fastcgi_param DB_USER ai_chat_viewer;
fastcgi_param DB_PASS your_actual_password;
```

## 数据库初始化

项目会自动创建所需的数据库表。确保：

1. 已创建数据库 `ai_chat_viewer`
2. 数据库用户有相应的权限
3. 配置文件中的连接信息正确

## 文件权限设置

确保以下目录可写：

```bash
chmod 755 uploads/
chmod 644 .env
```

## 安全建议

1. **不要**将 `.env` 文件提交到版本控制系统
2. 使用强密码作为数据库密码
3. 定期更新密码
4. 限制数据库用户的权限（只授予必要的权限）
5. 在生产环境中启用 HTTPS
6. 定期备份数据库

## 故障排查

如果配置不生效：

1. 检查环境变量是否正确设置
2. 查看 PHP 错误日志
3. 确认 `getenv()` 函数未被禁用
4. 检查 Web 服务器配置是否允许传递环境变量
