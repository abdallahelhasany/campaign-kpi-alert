<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alert_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('metric', 24);
            $table->string('window', 16);
            $table->decimal('threshold', 14, 4);
            $table->string('severity', 16)->default('warning');
            $table->unsignedSmallInteger('cooldown_days')->default(3);
            $table->boolean('enabled')->default(true);
            $table->date('breached_since')->nullable();
            $table->date('last_alerted_on')->nullable();
            $table->date('last_evaluated_on')->nullable();
            $table->decimal('last_value', 14, 4)->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'metric', 'window']);
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alert_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 16);
            $table->string('severity', 16);
            $table->string('metric', 24);
            $table->string('window', 16);
            $table->decimal('value', 14, 4)->nullable();
            $table->decimal('threshold', 14, 4);
            $table->date('window_start');
            $table->date('window_end');
            $table->date('fired_on');
            $table->string('message', 400);
            $table->json('context');
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->index(['fired_on', 'id']);
            $table->index(['campaign_id', 'fired_on']);
            $table->index('type');
            $table->index('severity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('alert_rules');
    }
};
