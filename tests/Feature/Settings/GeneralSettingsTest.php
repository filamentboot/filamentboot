<?php

use Filamentboot\Settings\GeneralSettings;

/**
 * 十期批次 7 发现、已在后续任务修复：GeneralSettings 声明的 6 个属性里，
 * 此前只有 logo_url / contact_email 有对应的初始化迁移在包自己的
 * database/migrations/
 * （2026_06_11_000002_add_logo_url_contact_email_to_general_settings.php）；
 * site_name / admin_title / icp_number / copyright 的默认值一度只在宿主
 * database/settings/2026_06_03_000001_create_initial_settings.php 里 seed
 * 过——那个目录是宿主 config/settings.php 的 migrations_paths 专属注册路径，
 * 包 Testbench 环境不会加载，单独 composer require 装出来的下游项目也不会
 * 拿到。已用 `database/migrations/2026_08_14_000001_
 * add_missing_settings_defaults.php` 补齐（连带补上 UploadSettings/
 * SecuritySettings/LogSettings 全部字段，那三个类之前是完全没有包内迁移，
 * 不止 GeneralSettings 这 4 项），测试环境靠这条真实迁移自动跑通，此前
 * 专为绕过这个缺口新增的 `Support/migrations/2024_01_01_000001_
 * create_initial_settings.php` fixture 已删除（验证过删掉后相关用例仍然
 * 全部通过，确认真实迁移单独已经足够，不再需要测试专用的重复实现）。
 */
it('通用配置可以读写站点名称', function () {
    $settings             = app(GeneralSettings::class);
    $settings->site_name  = '测试站点';
    $settings->save();

    // 重新从容器解析，确认持久化
    app()->forgetInstance(GeneralSettings::class);
    $fresh = app(GeneralSettings::class);

    expect($fresh->site_name)->toBe('测试站点');
});

it('通用配置可以保存并读取 logo_url', function () {
    $settings            = app(GeneralSettings::class);
    $settings->logo_url  = 'https://example.com/logo.png';
    $settings->save();

    // 重新从容器解析，确认持久化往返一致
    app()->forgetInstance(GeneralSettings::class);
    $fresh = app(GeneralSettings::class);

    expect($fresh->logo_url)->toBe('https://example.com/logo.png');
});

it('通用配置可以保存并读取 contact_email', function () {
    $settings                  = app(GeneralSettings::class);
    $settings->contact_email   = 'contact@example.com';
    $settings->save();

    // 重新从容器解析，确认持久化往返一致
    app()->forgetInstance(GeneralSettings::class);
    $fresh = app(GeneralSettings::class);

    expect($fresh->contact_email)->toBe('contact@example.com');
});
