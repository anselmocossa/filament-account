<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_settings', function (Blueprint $table): void {
            $table->id();
            $this->userMorphs($table);
            $table->json('profile')->nullable();
            $table->json('preferences')->nullable();
            $table->json('notifications')->nullable();
            $table->text('app_authentication_secret')->nullable();
            $table->text('app_authentication_recovery_codes')->nullable();
            $table->boolean('has_email_authentication')->default(false);
            $table->boolean('has_sms_authentication')->default(false);
            $table->timestamp('password_changed_at')->nullable();
            $table->timestamp('deletion_requested_at')->nullable();
            $table->timestamps();

            $table->unique(['user_type', 'user_id']);
        });

        Schema::create('account_contacts', function (Blueprint $table): void {
            $table->id();
            $this->userMorphs($table);
            $table->string('type', 10);
            $table->string('value');
            $table->json('purposes')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->string('code')->nullable();
            $table->string('code_channel', 10)->nullable();
            $table->timestamp('code_sent_at')->nullable();
            $table->timestamp('code_expires_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();

            $table->index(['type', 'value']);
        });

        Schema::create('account_trusted_devices', function (Blueprint $table): void {
            $table->id();
            $this->userMorphs($table);
            $table->string('token', 64)->unique();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('trusted_until');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('account_devices', function (Blueprint $table): void {
            $table->id();
            $this->userMorphs($table);
            $table->string('session_id')->index();
            $table->foreignId('trusted_device_id')->nullable()->constrained('account_trusted_devices')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('location')->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('account_activities', function (Blueprint $table): void {
            $table->id();
            $this->userMorphs($table);
            $table->string('category', 20)->index();
            $table->string('event', 80);
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('location')->nullable();
            $table->foreignId('device_id')->nullable()->constrained('account_devices')->nullOnDelete();
            $table->boolean('is_suspicious')->default(false);
            $table->string('review', 10)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('account_api_keys', function (Blueprint $table): void {
            $table->id();
            $this->userMorphs($table);
            $table->unsignedBigInteger('token_id')->unique();
            $table->string('hint', 20)->nullable();
            $table->json('permissions')->nullable();
            $table->json('allowed_ips')->nullable();
            $table->string('last_used_ip', 45)->nullable();
            $table->timestamp('expiry_warned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('account_webhooks', function (Blueprint $table): void {
            $table->id();
            $this->userMorphs($table);
            $table->string('url', 2000);
            $table->string('description')->nullable();
            $table->json('events')->nullable();
            $table->text('secret');
            $table->boolean('is_active')->default(true);
            $table->string('paused_reason', 20)->nullable();
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamp('last_delivery_at')->nullable();
            $table->unsignedSmallInteger('last_status')->nullable();
            $table->timestamps();
        });

        Schema::create('account_webhook_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('webhook_id')->constrained('account_webhooks')->cascadeOnDelete();
            $table->ulid('uuid')->unique();
            $table->string('event', 80);
            $table->json('payload');
            $table->string('status', 10)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->text('response_body')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->boolean('is_test')->default(false);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['webhook_id', 'created_at']);
        });

        Schema::create('account_connected_accounts', function (Blueprint $table): void {
            $table->id();
            $this->userMorphs($table);
            $table->string('provider', 40);
            $table->string('provider_id');
            $table->string('email')->nullable();
            $table->string('name')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_id']);
        });
    }

    /**
     * The user columns follow the key of the users: integer ids, UUIDs or ULIDs.
     * `account.user_key_type` (int, uuid or ulid) forces one; otherwise the type
     * of `users.id` decides, and anything else keeps Laravel's default morphs.
     */
    private function userMorphs(Blueprint $table): void
    {
        $type = config('account.user_key_type') ?? $this->detectUserKeyType();

        match ($type) {
            'uuid' => $table->uuidMorphs('user'),
            'ulid' => $table->ulidMorphs('user'),
            'int' => $table->numericMorphs('user'),
            default => $table->morphs('user'),
        };
    }

    private function detectUserKeyType(): ?string
    {
        $model = config('account.user_model') ?? config('auth.providers.users.model');
        $table = is_string($model) && class_exists($model) ? (new $model)->getTable() : 'users';

        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'id')) {
            return null;
        }

        $column = collect(Schema::getColumns($table))->firstWhere('name', 'id');
        $name = strtolower((string) ($column['type_name'] ?? ''));
        $full = strtolower((string) ($column['type'] ?? ''));

        return match (true) {
            str_contains($full, '(26)') => 'ulid',
            $name === 'uuid', $name === 'uniqueidentifier', str_contains($name, 'char'), str_contains($name, 'text') => 'uuid',
            default => null,
        };
    }

    public function down(): void
    {
        Schema::dropIfExists('account_connected_accounts');
        Schema::dropIfExists('account_webhook_deliveries');
        Schema::dropIfExists('account_webhooks');
        Schema::dropIfExists('account_api_keys');
        Schema::dropIfExists('account_activities');
        Schema::dropIfExists('account_devices');
        Schema::dropIfExists('account_trusted_devices');
        Schema::dropIfExists('account_contacts');
        Schema::dropIfExists('account_settings');
    }
};
