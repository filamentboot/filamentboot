# Filamentboot

基于 Laravel 13 + Filament 5 的企业级后台基础包。`composer require` 一行命令，即可获得完整的认证、RBAC 权限、菜单管理、部门数据权限、操作日志等后台底座，在上面直接构建业务模块，无需重建基础设施。

![Filamentboot 后台首页](art/dashboard.png)

> 🏠 **官网**：https://www.xitongapp.com/ —— 功能矩阵 / Roadmap、下载与安装、社区
>
> 🌐 **在线体验**：https://demo.xitongapp.com  ·  演示账号 `demo@example.com` / `demo123`
> （演示环境每日凌晨 4:00 重置；高危操作已屏蔽）

<!-- 若 Packagist 未发布显示 404，Packagist 发布在 Phase 4 RELEASE-01 完成 -->
[![最新版本](https://img.shields.io/packagist/v/filamentboot/filamentboot)](https://packagist.org/packages/filamentboot/filamentboot)
[![总下载量](https://img.shields.io/packagist/dt/filamentboot/filamentboot)](https://packagist.org/packages/filamentboot/filamentboot)
[![PHP 版本](https://img.shields.io/packagist/php-v/filamentboot/filamentboot)](https://packagist.org/packages/filamentboot/filamentboot)
[![License](https://img.shields.io/packagist/l/filamentboot/filamentboot)](https://packagist.org/packages/filamentboot/filamentboot)
[![Tests](https://img.shields.io/github/actions/workflow/status/filamentboot/filamentboot/ci.yml?branch=main&label=Tests)](https://github.com/filamentboot/filamentboot/actions/workflows/ci.yml)
<!-- TODO: RELEASE-05 本期跳过，Codecov 代码覆盖率徽章待将来注册 Codecov 账号后接入，届时替换此注释为真实徽章 -->

---

## 快速开始

**新项目**（还没有任何 Filament 面板）推荐用一条命令走完全部安装步骤；如果项目里**已经有** `AdminPanelProvider` 或需要逐步接管每一处配置，跳到下面的[手动模式](#手动模式)。

### 第一步：安装

```bash
composer require filamentboot/filamentboot
```

### 第二步：一条命令起站

```bash
php artisan filamentboot:install
```

这条命令依次做完：生成 `app/Providers/Filament/AdminPanelProvider.php`（已含 `authGuard('admin')`、`FilamentbootPlugin::make()`）→ 向 `config/auth.php` 注入 `admin` guard 与 `admin_users` provider → 发布配置与多语言文件 → 复制 favicon / 品牌 Logo 到 `public/` → 执行数据库迁移 → 创建超级管理员账号。全程幂等，重复执行不会覆盖已存在的文件（除非加 `--force`）。

> **安全提示：** 默认账号为 `admin@example.com`，密码为 `password`，仅供初始化使用。
> **首次登录后请立即修改默认密码，请勿将默认账号用于生产环境。**

### 第三步：访问后台

启动开发服务器后，访问 `/admin`，使用以下账号登录：

- **邮箱：** `admin@example.com`
- **密码：** `password`

> **再次提示：** 首次登录后请立即前往个人资料页修改默认密码。

---

### 手动模式

适合项目里已有 `AdminPanelProvider`、或只想要某一项资源（配置/视图/多语言/品牌）的场景。**不含迁移 tag**：本包依赖 `loadMigrationsFrom()` 自动加载全部迁移，不提供 `vendor:publish` 迁移出口——发布一份到 `database/migrations/` 会被 `migrate` 同时扫描到两份，其中 `activity_log` 三件套是具名类，直接编译期报 `Cannot redeclare class`。需要自定义迁移就手写新迁移文件，不要整包复制。

```bash
# 发布配置文件
php artisan vendor:publish --tag=filamentboot-config

# 发布视图文件（如需自定义界面）
php artisan vendor:publish --tag=filamentboot-views

# 发布多语言文件（如需自定义翻译）
php artisan vendor:publish --tag=filamentboot-lang

# 发布 Stub 文件（如需自定义生成模板）
php artisan vendor:publish --tag=filamentboot-stubs

# 发布 favicon 与品牌 Logo 到 public/（filamentboot:install 已自动复制，此处用于强制重置）
php artisan vendor:publish --tag=filamentboot-brand

# 发布后台观感覆盖样式（仅在需要二次定制时用，发布后须自行接管加载或设 FILAMENTBOOT_THEME=false）
php artisan vendor:publish --tag=filamentboot-theme
```

```bash
# 执行数据库迁移
php artisan migrate

# 创建超级管理员账号
php artisan db:seed --class="Filamentboot\\Database\\Seeders\\SuperAdminSeeder"
```

在 `app/Providers/Filament/AdminPanelProvider.php` 中注册 Filamentboot 插件：

```php
use Filamentboot\FilamentbootPlugin;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->login()
            ->authGuard('admin')
            ->plugins([
                FilamentbootPlugin::make(),
            ]);
    }
}
```

更多详细安装配置，请参阅 [安装文档](https://github.com/filamentboot/filamentboot/blob/main/wiki/installation.md)。

---

### 生产环境优化

上线前在服务器上执行：

```bash
php artisan storage:link          # 媒体库走 public 磁盘，缺软链会导致头像等附件 404
php artisan optimize              # 已含 filament:optimize（组件缓存 + Blade 图标缓存）
```

若部署脚本里用的是分列的 `config:cache` / `route:cache` / `view:cache` 而非 `php artisan optimize`，
需额外补一条 `php artisan filament:optimize`。

> Filament 组件缓存会固化 Resource / Page 清单。**启用或停用插件后**需执行
> `php artisan filament:optimize-clear`（或 `php artisan optimize:clear`）重建，否则新插件界面不会出现。

---

## 功能清单

### 认证与安全

- 自定义登录页（支持账号名 / 邮箱双模式登录）
- 防枚举攻击与登录限流
- 双因素认证（TOTP / 2FA）
- 登录日志自动记录

### 管理员管理

- 管理员用户 CRUD（含软删除与恢复）
- 账号状态管理（启用 / 禁用）
- 部门归属分配
- 角色批量分配

### 角色与权限

- 基于 Spatie Permission 的 RBAC 体系（admin guard）
- Filament Shield 4.x 集成，自动注册权限点
- 超级管理员 `Gate::before` 绕过，无需逐一授权
- BasePolicy 统一权限命名规范

### 菜单管理

- 数据库驱动的树形菜单结构
- 菜单与权限绑定
- 拖拽排序
- 动态导航构建器，按角色过滤展示

### 部门组织

- 树形部门结构
- 循环引用检测
- DepartmentTree 服务层
- 部门排序管理

### 数据权限

- `HasDataScope` trait，Resource 按需接入两档记录级过滤：`personal`（仅本人/本人负责）、
  `department`（本部门及所有子部门，基于 `DepartmentTree` 服务层）
- 超级管理员在 trait 内直接放行，不受分档限制
- 不接入的 Resource 默认不做任何过滤（与旧行为一致），接入方式见
  [`HasDataScope`](src/Filament/Resources/Concerns/HasDataScope.php) 的类文档注释

### 操作日志

- Spatie ActivityLog + Observer 自动记录模型变更
- 日志清理命令（可配置保留天数）

### 系统配置

- 统一配置入口 `config/filamentboot.php`
- 支持 `SUPER_ADMIN_ROLE` / `LOG_RETENTION_DAYS` 环境变量覆盖

---

## 能力亮点

**采用最新技术栈，开箱即用：** 基于 Laravel 13 与 Filament 5，锁定主版本，兼容 PHP 8.3+，patch/minor 版本自由升级，长期可维护。

**中文原生支持：** 界面与翻译文件均提供中文版本，适合以中文用户为主的项目团队。

**企业级权限体系开箱即用：** RBAC + 部门数据权限 + 双轨日志（操作审计 + 登录日志）全部内置，无需另行集成；超级管理员角色自动绕过所有权限检查，降低初始配置门槛。

**以包形式发布，可扩展可覆盖：** 通过 `filamentboot:publish` 命令将 Model、Resource、Migration 等以 Stub 形式发布到用户项目，允许完全自定义，同时保持后续升级不冲突。

**双轨日志，可追溯：** 操作日志通过 Observer 自动记录所有模型变更，登录日志通过事件监听器自动记录成功/失败登录，均支持按需清理，满足合规要求。

---

## 扩展发布（filamentboot:publish）

安装完成后，可使用内置命令将 Model / Resource 等以可自定义形态发布到项目中：

```bash
# 发布单个 Model stub
php artisan filamentboot:publish --model=Product

# 发布单个 Resource stub
php artisan filamentboot:publish --resource=Product

# 发布全套内置资源（AdminUser/Department/Menu/LoginLog）
php artisan filamentboot:publish --all

# 覆盖已存在文件
php artisan filamentboot:publish --model=Product --force
```

---

## 更多文档

- [详细安装指南](https://github.com/filamentboot/filamentboot/blob/main/wiki/installation.md)
- [升级指南](UPGRADING.md)
- [变更记录](CHANGELOG.md)
- [贡献指南](https://github.com/filamentboot/filamentboot/blob/main/CONTRIBUTING.md)
- [问题反馈](https://github.com/filamentboot/filamentboot/issues)

---

## 插件生态

filamentboot 提供开箱即用的插件市场（后台"插件市场"Tab），支持一键安装 Composer 插件、
启用/禁用、自动执行 `post_install` 钩子（发布资源、迁移、种子）。

### 一方插件（官方出品）

| 插件 | Composer 安装命令 | 功能 |
|------|------------------|------|
| 阿里云 OSS 存储 | `composer require filamentboot/filamentboot-oss` | Flysystem OSS 磁盘驱动，后台凭证管理页 |
| 腾讯云 COS 存储 | `composer require filamentboot/filamentboot-cos` | Flysystem COS 磁盘驱动，后台凭证管理页 |
| 富文本编辑器 | `composer require filamentboot/filamentboot-rich-editor` | 基于 Filament 5 内置 Tiptap 的增强版富文本编辑器 Field |
| Markdown 编辑器 | `composer require filamentboot/filamentboot-markdown-editor` | Markdown 编辑器 Field，实时预览 |
| WangEditor 编辑器 | `composer require filamentboot/filamentboot-wang-editor` | 基于 WangEditor 5 的中文富文本编辑器 Field |
| 官网插件 | `composer require filamentboot/filamentboot-site` | 企业官网内容管理（页面、文章、联系信息） |

### 如何开发兼容插件

参阅 [wiki/plugin-development.md](https://github.com/filamentboot/filamentboot/blob/main/wiki/plugin-development.md)
了解从零创建 filamentboot 兼容插件的完整流程：接口实现、`composer.json` 规范字段、
`extra.filamentboot` 扩展约定、`post_install` 钩子声明，以及提交到官方市场的步骤。

### 如何使用与管理插件

参阅 [wiki/plugin-usage.md](https://github.com/filamentboot/filamentboot/blob/main/wiki/plugin-usage.md)
了解后台一键安装、手动安装、启用/禁用、插件配置、卸载及常见问题排查。

---

## 贡献者：本地跑测试

**独立克隆本仓库**（`https://github.com/filamentboot/filamentboot`）时，`composer test` 按声明的脚本走：

```bash
composer install
composer test          # vendor/bin/pest -c phpunit.xml.dist，需本机 MySQL 已建好 filamentboot_pkg_test_foundation 库
composer phpstan        # larastan，level 6
composer pint:test      # 代码风格检查（--test 只报告不改写）
```

**在 `filamentboot-web` monorepo 里开发**（本包与 `filamentboot-site` 的唯一开发地）时，包目录没有自己的 `vendor/`（通过宿主 path repository 符号链接共用宿主依赖），要从宿主根目录调用：

```bash
PAO_DISABLE=1 ./vendor/bin/pest -c phpunit.packages.xml \
  --test-directory=packages/filamentboot/tests \
  --testsuite=FoundationPackageUnit,FoundationPackageFeature

# 或直接：composer test:packages（宿主 composer.json 已注册，同时跑本包与 filamentboot-site）
```

两种方式都需要本机 MySQL 可连接（`DB_HOST`/`DB_PORT`/`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD` 环境变量覆盖默认值，见 `phpunit.xml.dist`）——`RefreshDatabase` 走事务，不需要单独建表结构，但库本身要先存在。

## 许可证

MIT License © [Filamentboot](https://github.com/filamentboot/filamentboot)
