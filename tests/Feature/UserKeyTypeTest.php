<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

function accountMigration(): object
{
    return require __DIR__.'/../../database/migrations/2026_12_03_000001_create_account_tables.php';
}

function userIdType(): string
{
    return strtolower((string) collect(Schema::getColumns('account_settings'))->firstWhere('name', 'user_id')['type_name']);
}

it('keeps integer user columns for integer users', function () {
    expect(userIdType())->toContain('int');
});

it('stores UUID users when the users table has UUID keys', function () {
    accountMigration()->down();
    Schema::drop('users');
    Schema::create('users', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->string('name');
    });

    accountMigration()->up();

    expect(userIdType())->not->toContain('int');
});

it('follows the user_key_type option', function () {
    config()->set('account.user_key_type', 'ulid');
    accountMigration()->down();
    accountMigration()->up();

    expect(userIdType())->not->toContain('int');
});
