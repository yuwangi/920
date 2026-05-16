# 电话号码查询系统

一个现代化的电话号码查询与管理系统，支持随机展示、关键词搜索、热门搜索统计、管理员管理等功能。

## 🛠 技术栈

- **Frontend**: React 18 + WindiCSS + Vite
- **Backend**: PHP 8.2 + PDO SQLite
- **Database**: SQLite 3
- **Web Server**: Apache (后端) + Nginx (前端)
- **容器化**: Docker + Docker Compose

## ✨ 核心功能

### 普通用户功能
- 📱 首页随机展示 15 条电话记录
- 🔍 关键词搜索 (支持姓名、电话、公司)
- 🔥 热门搜索词展示与快捷搜索
- 📊 美观的卡片式布局展示

### 管理员功能
- 🔐 安全登录认证
- 📋 所有记录管理 (查看、编辑)
- 📤 CSV 批量导入 (智能去重)
- 🚫 记录排除管理 (排除的记录不在首页显示)
- ♻️ 恢复排除记录
- 📝 完整的操作日志记录

## 🚀 启动指南

### 前置要求
- Docker Desktop 已安装并运行
- 端口 3000 和 8080 未被占用

### 一键启动

2. **启动所有服务**
```bash
docker compose up --build
```

3. **等待容器启动完成** (首次构建约 3-5 分钟)

容器启动成功后，你将看到以下日志:
```
phonebook-backend   | Seed completed: 120 phone records created
phonebook-frontend  | /docker-entrypoint.sh: Launching /docker-entrypoint.d/...
```

## 🔗 服务地址

- **前端应用**: http://localhost:3000
- **后端 API**: http://localhost:8080/api
- **数据库文件**: `./data/phonebook.db`

## 🧪 测试账号

### 管理员账号
- 用户名: `admin`
- 密码: `admin123`

### 演示数据
系统已自动填充 120+ 条演示电话记录，包含真实的中文姓名、公司和地址信息。

## 📁 项目结构

```
.
├── backend/                # PHP 后端
│   ├── src/
│   │   ├── Database.php   # 数据库连接管理
│   │   ├── Logger.php     # 日志记录
│   │   └── Controllers/   # 控制器
│   ├── database/
│   │   ├── schema.sql     # 数据库架构
│   │   └── seed.php       # 数据填充
│   ├── public/
│   │   └── index.php      # API 路由入口
│   └── Dockerfile
│
├── frontend/              # React 前端
│   ├── src/
│   │   ├── pages/        # 页面组件
│   │   ├── components/   # 通用组件
│   │   └── services/     # API 服务
│   ├── Dockerfile
│   └── nginx.conf
│
├── data/                  # 数据持久化目录 (自动创建)
├── docker-compose.yml     # 容器编排配置
└── README.md
```

## 💡 使用说明

### 普通用户

1. 访问 http://localhost:3000
2. 查看首页随机展示的 15 条记录
3. 使用搜索栏输入关键词进行搜索
4. 点击热门搜索词快速搜索

### 管理员

1. 点击右上角"管理员登录"
2. 使用测试账号登录
3. 在管理后台可以:
   - **记录管理**: 查看所有记录，点击"编辑"修改信息，点击"排除"隐藏记录
   - **导入数据**: 以 CSV 格式批量导入数据，自动去重
   - **排除列表**: 查看已排除的记录，点击"恢复"重新显示

### CSV 导入格式

```csv
姓名,电话,公司,地址,备注
张三,13800138000,阿里巴巴科技有限公司,北京市朝阳区1号,技术总监
李四,13900139000,腾讯科技有限公司,深圳市南山区2号,产品经理
```

**去重规则**: 
- 按电话号码去重
- 优先保留姓名和电话均不为空的记录
- 如均满足条件则保留最新记录

## 🎨 设计亮点

- 🌈 现代渐变背景 (蓝-紫-粉色)
- 💎 玻璃态卡片效果 (backdrop-blur)
- ✨ 流畅的 Hover 和点击动画
- 📱 完全响应式设计 (支持 PC/平板/手机)
- 🎯 直观的用户交互体验
- 🔔 Toast 通知提示

## 🛑 停止服务

```bash
docker compose down
```

## 🔧 开发模式

如需修改代码并实时查看效果:

```bash
# 后端 (修改后需重启容器)
docker compose restart backend

# 前端 (修改后需重新构建)
docker compose up --build frontend
```

## 📊 数据备份

数据库文件位于 `./data/phonebook.db`，可直接复制备份。

## 🐛 常见问题

**Q: 端口被占用怎么办?**  
A: 修改 `docker-compose.yml` 中的端口映射，例如将 `3000:80` 改为 `3001:80`

**Q: 数据丢失了怎么办?**  
A: 删除 `data` 目录，重启容器会自动重新初始化数据库和演示数据

**Q: 如何重置管理员密码?**  
A: 删除 `data/phonebook.db`，重启容器会创建默认密码 `admin123`

## 📝 技术说明

- 所有日志通过 `docker compose logs` 查看
- SQLite 数据库存储在 Docker Volume 中持久化
- 前端通过 Nginx 反向代理访问后端 API
- 后端使用 Apache mod_rewrite 实现 RESTful 路由
- 完全容器化，无需本地安装 Node/PHP/Apache

## 📄 许可证

MIT License

---

**开发时间**: 2026-01-24  
**版本**: 1.0.0