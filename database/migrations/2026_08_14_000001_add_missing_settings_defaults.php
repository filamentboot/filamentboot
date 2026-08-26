<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * 补齐四个 Settings 分组此前完全缺失的默认值
 *
 * 十期测试基建（批次 7）发现：`GeneralSettings` 的 site_name/admin_title/
 * icp_number/copyright 四项，以及 `UploadSettings`/`SecuritySettings`/
 * `LogSettings` 全部字段，此前只在宿主
 * database/settings/2026_06_03_000001_create_initial_settings.php 里 seed
 * 过，包自身 database/migrations/ 一条都没有——单独 composer require
 * filamentboot/filamentboot 装出来的下游项目，这几个 Settings 类首次
 * save() 会因缺失属性直接抛 MissingSettings。
 *
 * 用 exists() 逐项守卫而非直接 add()：宿主自己的迁移已经在本仓库当前
 * 数据库里跑过一次、这些键已经存在，SettingsMigrator::add() 对已存在的
 * 键无幂等保护、会直接抛 SettingAlreadyExists——加了守卫后本迁移在本仓库
 * 重跑是空操作（键都已存在，逐项跳过），只有在没有宿主那份迁移的干净
 * 下游项目里才会真正补上这些默认值。
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $defaults = [
            'general.site_name'                     => 'Filamentboot',
            'general.admin_title'                   => '系统管理后台',
            'general.icp_number'                    => '',
            'general.copyright'                     => '',
            'upload.max_file_size'                  => 10240,
            'upload.allowed_mimes'                  => 'jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,zip',
            'upload.default_disk'                   => 'public',
            'security.login_throttle_max_attempts'  => 5,
            'security.login_throttle_decay_minutes' => 15,
            'security.force_2fa'                    => false,
            'log.activity_log_retention_days'       => 90,
            'log.login_log_retention_days'          => 180,
        ];

        foreach ($defaults as $property => $value) {
            if (! $this->migrator->exists($property)) {
                $this->migrator->add($property, $value);
            }
        }
    }
};
