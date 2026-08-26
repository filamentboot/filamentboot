<?php

namespace Filamentboot\Tests;

use AlizHarb\ActivityLog\ActivityLogServiceProvider as FilamentActivityLogServiceProvider;
use BezhanSalleh\FilamentShield\FilamentShieldServiceProvider;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\QueryBuilder\QueryBuilderServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Filamentboot\FilamentbootServiceProvider;
use Filamentboot\Models\AdminUser;
use Filamentboot\Settings\GeneralSettings;
use Filamentboot\Settings\LogSettings;
use Filamentboot\Settings\SecuritySettings;
use Filamentboot\Settings\UploadSettings;
use Filamentboot\Tests\Support\StabilizeLivewireDataStoreProvider;
use Filamentboot\Tests\Support\TestAdminPanelProvider;
use Illuminate\Foundation\Application;
use Laravel\Sanctum\SanctumServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;
use SolutionForest\FilamentTree\FilamentTreeServiceProvider;
use Spatie\Activitylog\ActivitylogServiceProvider;
use Spatie\LaravelSettings\LaravelSettingsServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;
use Spatie\Permission\PermissionServiceProvider;
use Stephenjude\FilamentTwoFactorAuthentication\TwoFactorAuthenticationServiceProvider;

/**
 * 后台底座包测试基类（十期批次 7）
 *
 * 与 packages/filamentboot-site/tests/TestCase.php 同一套约定（两个包的 tests
 * 不能互相引用，各自持一份，见 CLAUDE.md 十期批次记录）：
 *
 * - 数据库固定 MySQL，理由与连接参数默认值同 site 包那份，不再重复。
 * - Testbench skeleton 无真实 vendor 目录，自动发现失效，因此显式注册本包
 *   实际用到的 Filament 全部子包 + Permission / Activitylog / LaravelSettings /
 *   MediaLibrary（Media/* 测试要用）/ Sanctum / FilamentTree（Menu 树形页面
 *   要用，Department 不用）/ FilamentShield / 2FA / ActivityLog 三个面板插件。
 *   本包不依赖 site 包，因此没有 SiteServiceProvider / SiteSettings / Vite
 *   fixture manifest 这几项（foundation 自身视图不带 @vite）。
 * - 存量 32 个文件里各自手写的 getPackageProviders() 保持不动（批次 7 只把
 *   新搬迁文件切到这份共享基类，不为统一风格重写已经绿的测试）。
 */
abstract class TestCase extends BaseTestCase
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            PermissionServiceProvider::class,
            ActivitylogServiceProvider::class,
            LaravelSettingsServiceProvider::class,
            MediaLibraryServiceProvider::class,
            SanctumServiceProvider::class,
            // 面板插件（FilamentShield / 2FA / ActivityLog）必须排在 FilamentServiceProvider
            // 之前：FilamentServiceProvider::packageBooted() 会 app(PanelRegistry::class)
            // 强制把已注册（register() 阶段完成）但尚未 boot 的 Panel 提前构建，这一步会
            // 触发 FilamentShieldPlugin::getPluginDefaults() 里 __('filament-shield::...') 的
            // 翻译查找——如果 FilamentShieldServiceProvider::boot() 还没跑到（还没
            // loadTranslationsFrom 注册 'filament-shield' 翻译命名空间），Illuminate\Translation\
            // Translator::load() 会把这个空结果永久缓存（isLoaded() 短路，之后不会重新读盘），
            // __() 从此只能拿到原始键名字符串，被当图标名传给 BladeIcons 直接抛 SvgNotFound。
            // 三个面板插件各自的 ServiceProvider 也都在注册阶段读自己的 config，缺一个都会在
            // Panel 引导时报 config 未合并。
            FilamentShieldServiceProvider::class,
            TwoFactorAuthenticationServiceProvider::class,
            // 必须排在 FilamentbootServiceProvider 之前：AlizHarb\ActivityLog\ActivityLogServiceProvider::
            // packageBooted() 会无条件 Gate::policy(Activity::class, AlizHarb 自带的 ActivityPolicy::class)。
            // 生产环境按 composer 包名字母序发现 Provider，alizharb/... 排在 filamentboot/... 之前，
            // 所以生产里 FilamentbootServiceProvider::registerPolicies() 后注册、后生效，
            // Filamentboot\Policies\ActivityLogPolicy 才是最终生效的 Policy。这里必须复现同一顺序，
            // 否则 ActivityLogAccessTest 测的是 AlizHarb 自带、行为完全不同的 ActivityPolicy。
            FilamentActivityLogServiceProvider::class,
            FilamentbootServiceProvider::class,
            FilamentServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            SupportServiceProvider::class,
            SchemasServiceProvider::class,
            FormsServiceProvider::class,
            TablesServiceProvider::class,
            ActionsServiceProvider::class,
            NotificationsServiceProvider::class,
            InfolistsServiceProvider::class,
            WidgetsServiceProvider::class,
            QueryBuilderServiceProvider::class,
            FilamentTreeServiceProvider::class,
            LivewireServiceProvider::class,
            // 必须排在 LivewireServiceProvider 之后（见该类注释）
            StabilizeLivewireDataStoreProvider::class,
            TestAdminPanelProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        // admin guard（与生产配置一致），使 Auth::guard('admin') / actingAs(..., 'admin') 可用
        $app['config']->set('auth.guards.admin', [
            'driver'   => 'session',
            'provider' => 'admin_users',
        ]);
        $app['config']->set('auth.providers.admin_users', [
            'driver' => 'eloquent',
            'model'  => AdminUser::class,
        ]);

        // 管理员密码重置 broker（与生产 config/auth.php 保持一致），
        // 使 Password::broker('admin_users') 可用。复用 password_reset_tokens 表
        // （见 Support/migrations，宿主该表来自 database/migrations/0001_..._create_users_table.php，
        // 是宿主级迁移，包 Testbench 环境不会自动加载）。
        $app['config']->set('auth.passwords.admin_users', [
            'provider' => 'admin_users',
            'table'    => 'password_reset_tokens',
            'expire'   => 60,
            'throttle' => 60,
        ]);

        // Media 测试需要一个真实可写磁盘（media-library 默认读 disk_name=public）
        $app['config']->set('filesystems.disks.public', [
            'driver'     => 'local',
            'root'       => storage_path('app/public'),
            'url'        => 'http://localhost/storage',
            'visibility' => 'public',
            'throw'      => false,
        ]);

        // 数据库固定 MySQL，与生产同引擎；库名与 site 包（filamentboot_pkg_test）、
        // 宿主 filamentboot_web_test 分开，避免三边 RefreshDatabase 互相冲突
        $app['config']->set('database.default', 'mysql');
        $app['config']->set('database.connections.mysql', [
            'driver'    => 'mysql',
            'host'      => env('DB_HOST', '127.0.0.1'),
            'port'      => env('DB_PORT', '3380'),
            'database'  => env('DB_DATABASE', 'filamentboot_pkg_test_foundation'),
            'username'  => env('DB_USERNAME', 'root'),
            'password'  => env('DB_PASSWORD', '123456'),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ]);

        // spatie/laravel-settings：注册本包设置类，与生产 config/settings.php 保持一致
        $app['config']->set('settings.settings', [
            GeneralSettings::class,
            UploadSettings::class,
            SecuritySettings::class,
            LogSettings::class,
        ]);
    }

    /**
     * 补充宿主级迁移（本包自身迁移不含这些表，但部分测试需要它们真实存在）
     */
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Support/migrations');
    }
}
