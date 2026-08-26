<?php

use Filamentboot\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * 新搬迁的 Pest 风格测试共用 TestCase + RefreshDatabase
 *
 * 存量 32 个 PHPUnit class 风格文件各自声明自己的 TestCase/getPackageProviders，
 * 不受这份全局 uses() 影响（`uses()->in()` 只对 Pest 风格测试生效）。
 */
uses(
    TestCase::class,
    RefreshDatabase::class,
)->in('Feature', 'Unit');
