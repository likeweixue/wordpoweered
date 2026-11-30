# 更新日志

本项目所有值得关注的变更都会记录在此文件中。

格式基于 [Keep a Changelog](https://keepachangelog.com/zh-CN/1.1.0/)，
版本号遵循 [语义化版本](https://semver.org/lang/zh-CN/)。

## [1.0.0] - 2026-11-30

### 新增（Added）

**前台**
- 默认主题：顶部菜单栏 → 轮播图 → 文章列表 → 页脚
- 文章阅读、分类归档、标签归档、独立页面
- 全文搜索
- 评论系统（支持审核）
- 菜单支持多级下拉

**后台（Cloudflare 风格 UI）**
- 仪表盘：文章数、用户数、评论数、总浏览量等统计
- 内容管理：文章、分类、标签、页面、评论、附件
- 外观管理：主题、菜单
- 系统管理：系统设置、用户管理、数据库备份
- 左侧菜单四大分组：仪表盘 / 内容 / 外观 / 系统

**编辑器**
- 富文本编辑器（所见即所得，带工具栏）
- Markdown 编辑器（标题、代码块、表格、列表、引用等）
- 双编辑器一键切换

**权限体系**
- 四级角色：管理员（admin）、编辑（editor）、作者（author）、普通用户（subscriber）
- 后台导航按角色自动过滤

**基础设施**
- PHP 8.0+ / MySQL 8.0+ 技术栈，零依赖、无 Composer
- PDO 预处理防 SQL 注入、HTML 转义防 XSS、CSRF 令牌、密码哈希加密
- 内置轻量 Markdown 解析器（无第三方库）
- 主题系统（theme.json 注册，放入 themes/ 即可扩展）
- 安装向导（自动建库建表、写配置）
- Docker / Docker Compose 一键部署

**文档**
- README.md 项目说明
- CHANGELOG.md 变更日志
- nginx.conf.example 部署示例
