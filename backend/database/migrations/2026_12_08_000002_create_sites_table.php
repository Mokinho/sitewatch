<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('url', 255);
            $table->unsignedSmallInteger('check_interval_minutes')->default(5);
            $table->boolean('is_active')->default(true);
            $table->string('status', 10)->default('unknown');
            $table->unsignedSmallInteger('last_http_status')->nullable();
            $table->unsignedInteger('last_response_ms')->nullable();
            $table->timestamp('last_checked_at')->nullable()->index();
            $table->timestamp('ssl_expires_at')->nullable();
            $table->timestamp('ssl_checked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'url']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};
