<?php

namespace Filamentboot\Tests\Support;

use Filament\Http\Middleware\Authenticate;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filamentboot\Filament\Pages\Profile;
use Filamentboot\FilamentbootPlugin;
use Filamentboot\Http\Middleware\EnsureTwoFactorEnabled;

/**
 * 测试专用最小 Filament 管理面板 Provider
 *
 * 包内没有真实宿主 AdminPanelProvider，供需要真实 Panel 注册环境
 * （路由存在性断言、Livewire 页面测试）的测试复用：只挂载 FilamentbootPlugin，
 * 不附带宿主生产环境的登录页 / 品牌 / 中间件等定制。
 *
 * ⚠️ 十期批次 7：`->default()`——`Filament::getCurrentOrDefaultPanel()` 等内部
 * 调用在没有显式 `setCurrentPanel()` 的场景下（如 `Livewire::test(MenuTree::class)`
 * 直接渲染树页组件）依赖"当前存在一个默认面板"，不标 `->default()` 直接抛
 * `NoDefaultPanelSetException`。与 `packages/filamentboot-site/tests/Support/
 * TestAdminPanelProvider.php` 批次 6 遇到的同一个根因，做法一致。
 *
 * ⚠️ 十期批次 7：必须显式注册 `Dashboard::class`——与宿主生产环境
 * `app/Providers/Filament/AdminPanelProvider.php` 一致。`FilamentbootPlugin::
 * register()` 只 `pages([...业务页...])`（不含 Dashboard），若本类不补一份，
 * `/admin` 根路径就没有默认落地页，认证后访问 `/admin` 会被 Filament 重定向到
 * 插件页面列表里的第一项（如 marketplace），而不是返回 200，
 * `CompleteFlowTest` 这类断言"登录后访问 /admin 应 200"的用例会误判为跳转异常。
 *
 * ⚠️ 十期批次 7：必须显式 `->profile(Profile::class)`——与宿主生产环境
 * `app/Providers/Filament/AdminPanelProvider.php` 一致。`Panel::hasProfile()`
 * 在 `vendor/filament/filament/routes/web.php` 里门控"个人资料"路由是否注册，
 * 这段路由注册只在 Panel 构建时跑一次；不补这一行，`hasProfile()` 为 false，
 * `filament()->getProfileUrl()` 直接返回 `null`，测试里再拿这个 `null` 去
 * `$this->get()` 会在 Laravel 的 `url()` helper 里报
 * `trim(): Argument #1 ($string) must be of type string, Illuminate\Routing\UrlGenerator given`
 * 这种和真实缺陷完全不相关的 TypeError。
 *
 * ⚠️ 十期批次 7：必须显式 `->authMiddleware([Authenticate::class, EnsureTwoFactorEnabled::class])`——
 * 与宿主生产环境 `app/Providers/Filament/AdminPanelProvider.php` 一致。`Filament\Panel\Concerns\
 * HasMiddleware::$authMiddleware` 默认是空数组，不补这一行，`vendor/filament/filament/routes/web.php`
 * 里包 Page/Resource 路由外层那层 `Route::middleware($panel->getAuthMiddleware())` 就是空壳——
 * 未登录访客直接能 200 渲染任何页面（含 `Dashboard`），而不会被重定向到登录页；`force_2fa`
 * 相关中间件（`EnsureTwoFactorEnabled`，本包 `Filamentboot\Http\Middleware` 下的真实类，不是宿主
 * 专属逻辑）也根本不会被触发，`Force2faEnforcementTest`/`TwoFactorAuthenticationTest` 测的就不是
 * 真实生效的授权链路。之前"访客访问 /admin 会重定向到登录页"看似正常，只是因为 Filament 在没有
 * 页面占用裸根路径时会经 `RedirectToHomeController` 走一次访客判断；一旦注册了 `Dashboard::class`
 * 占住裸根路径，这层意外的"顺带保护"就消失，问题才会现出来——根因一直是这里缺 authMiddleware，
 * 不是 Dashboard 注册本身的问题。
 */
class TestAdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->authGuard('admin')
            ->login()
            ->pages([Dashboard::class])
            ->profile(Profile::class)
            ->plugin(FilamentbootPlugin::make())
            ->authMiddleware([
                Authenticate::class,
                EnsureTwoFactorEnabled::class,
            ]);
    }
}
