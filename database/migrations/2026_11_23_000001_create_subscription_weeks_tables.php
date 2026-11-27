<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Weekly plans: each subscription is split into 7-day weeks from start_date.
 * A week either repeats the previous week ("repeat") or has its own days and
 * meals ("custom"). Day/meal rows exist only for custom weeks and for weeks
 * that were locked (frozen) by subscriptions:lock-weeks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_weeks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_subcrption_id')->constrained('user_subcrptions')->cascadeOnDelete();
            $t->unsignedSmallInteger('week_number');
            $t->date('start_date');
            $t->date('end_date');
            $t->enum('plan_mode', ['repeat', 'custom'])->default('repeat');
            $t->boolean('is_confirmed')->default(false);
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('locked_at')->nullable();
            $t->timestamps();
            $t->unique(['user_subcrption_id', 'week_number']);
        });

        Schema::create('subscription_week_days', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_week_id')->constrained('subscription_weeks')->cascadeOnDelete();
            $t->date('date');
            $t->string('day', 10);
            $t->boolean('is_delivery')->default(true);
            $t->timestamps();
            $t->unique(['subscription_week_id', 'date']);
        });

        Schema::create('subscription_week_meals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_week_day_id')->constrained('subscription_week_days')->cascadeOnDelete();
            $t->foreignId('meal_id')->constrained('meals');
            $t->enum('type', ['is meal', 'is snack']);
            $t->json('extra_ingredient_ids')->nullable();
            $t->timestamps();
        });

        // A customised week can deliver on a weekday the original template
        // doesn't have, so those delivery orders have no subscription_day row.
        DB::statement('ALTER TABLE delivery_orders MODIFY subscription_day_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_week_meals');
        Schema::dropIfExists('subscription_week_days');
        Schema::dropIfExists('subscription_weeks');

        DB::table('delivery_orders')->whereNull('subscription_day_id')->delete();
        DB::statement('ALTER TABLE delivery_orders MODIFY subscription_day_id BIGINT UNSIGNED NOT NULL');
    }
};
