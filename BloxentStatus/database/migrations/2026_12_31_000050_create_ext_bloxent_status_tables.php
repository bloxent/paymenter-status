<?php

use App\Models\NotificationTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The words first: a shop with other columns stops here, before a table is made.
        $body = "# {{ \$title }}\n\n{{ \$text }}\n\nThis is about: {{ \$services }}\n\n<div class=\"action\">\n<a class=\"button button-blue\" href=\"{{ route('bxstatus.page') }}\">\nSee how it goes on\n</a>\n</div>";
        NotificationTemplate::firstOrNew(['key' => 'bxstatus_concerned'])->forceFill(['subject' => '{{ $title }}', 'body' => $body, 'enabled' => true, 'mail_enabled' => 'choice_on', 'in_app_enabled' => 'choice_on', 'in_app_title' => '{{ $title }}', 'in_app_body' => '{{ $text }}', 'in_app_url' => '{{ route("bxstatus.page") }}', 'edit_preference_message' => 'Tell me about problems and planned work on my services'])->save();

        Schema::create('ext_bloxent_status_parts', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('about', 200)->nullable();
            $table->string('group', 80)->nullable();
            $table->string('kind', 10)->default('hand');
            $table->string('target', 500)->nullable();
            $table->string('word', 100)->nullable();
            $table->unsignedInteger('slow_ms')->nullable();
            $table->json('products')->nullable();
            $table->boolean('is_on')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->string('state', 10)->default('up');
            $table->unsignedInteger('fails')->default(0);
            $table->unsignedInteger('ms')->nullable();
            $table->string('said', 200)->nullable();
            $table->dateTime('checked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('ext_bloxent_status_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('part_id')->constrained('ext_bloxent_status_parts')->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('checks')->default(0);
            $table->unsignedInteger('up')->default(0);
            $table->unsignedBigInteger('ms')->default(0);
            $table->unique(['part_id', 'day']);
        });
        Schema::create('ext_bloxent_status_events', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 10)->default('problem');
            $table->string('title', 150)->nullable();
            $table->string('state', 10)->default('looking');
            $table->string('level', 10)->default('down');
            $table->string('closes', 10)->default('nothing');
            $table->boolean('is_auto')->default(false);
            $table->string('told', 10)->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();
            $table->index(['starts_at', 'ends_at']);
        });
        Schema::create('ext_bloxent_status_event_part', function (Blueprint $table): void {
            $table->foreignId('event_id')->constrained('ext_bloxent_status_events')->cascadeOnDelete();
            $table->foreignId('part_id')->constrained('ext_bloxent_status_parts')->cascadeOnDelete();
            $table->primary(['event_id', 'part_id']);
        });
        Schema::create('ext_bloxent_status_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('ext_bloxent_status_events')->cascadeOnDelete();
            $table->string('state', 10)->nullable();
            $table->text('text');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['updates', 'event_part', 'events', 'days', 'parts'] as $one) {
            Schema::dropIfExists("ext_bloxent_status_$one");
        }
        NotificationTemplate::where('key', 'bxstatus_concerned')->delete();
    }
};
