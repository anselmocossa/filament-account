<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The six-digit codes of "Sign in with a code". Only the hash of the code is
 * kept, as the e-mail it went to, never the code itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_login_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->index();
            $table->string('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_login_codes');
    }
};
