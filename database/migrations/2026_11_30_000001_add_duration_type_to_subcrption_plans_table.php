<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plans can now last a number of WEEKS (as before) or a number of delivery
 * DAYS (e.g. a 1-day or 2-day trial). Day plans can be bought only once per
 * customer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subcrption_plans', function (Blueprint $table) {
            $table->string('duration_type', 10)->default('weeks')->after('max_days');
            $table->unsignedSmallInteger('no_of_days')->nullable()->after('no_of_weeks');
        });
    }

    public function down(): void
    {
        Schema::table('subcrption_plans', function (Blueprint $table) {
            $table->dropColumn(['duration_type', 'no_of_days']);
        });
    }
};
