<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ext_bloxent_status_parts', function (Blueprint $table): void {
            $table->string('record', 5)->nullable()->after('word');
            $table->unsignedSmallInteger('every')->default(1)->after('slow_ms');
            $table->unsignedSmallInteger('warn_days')->default(14)->after('every');
            $table->string('token', 40)->nullable()->unique();
            $table->dateTime('beat_at')->nullable();
            $table->dateTime('valid_to')->nullable();
            $table->dateTime('warned_for')->nullable();
        });
        Schema::create('ext_bloxent_status_hours', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('part_id')->constrained('ext_bloxent_status_parts')->cascadeOnDelete();
            $table->dateTime('hour');
            $table->unsignedInteger('checks')->default(0);
            $table->unsignedInteger('up')->default(0);
            $table->unsignedBigInteger('ms')->default(0);
            $table->unsignedInteger('top')->default(0);
            $table->unique(['part_id', 'hour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_bloxent_status_hours');
        Schema::table('ext_bloxent_status_parts', function (Blueprint $table): void {
            $table->dropUnique(['token']);
            $table->dropColumn(['record', 'every', 'warn_days', 'token', 'beat_at', 'valid_to', 'warned_for']);
        });
    }
};
