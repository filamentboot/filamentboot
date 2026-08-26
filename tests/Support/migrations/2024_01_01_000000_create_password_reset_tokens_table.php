<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `password_reset_tokens` 表（十期批次 7 测试基建）
 *
 * 与宿主 `database/migrations/0001_01_01_000000_create_users_table.php` 里
 * 同名表结构一致。宿主的 `config/auth.php` 里 `admin_users` 密码重置 broker
 * 复用这张表（按 email 区分记录，不建独立表），但这张表本身是宿主级迁移，
 * 不在 `packages/filamentboot/database/migrations` 里，包 Testbench 环境
 * 默认不会加载它——`AdminPasswordResetTest` 走 `Password::broker('admin_users')`
 * 需要这张表真实存在。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
    }
};
