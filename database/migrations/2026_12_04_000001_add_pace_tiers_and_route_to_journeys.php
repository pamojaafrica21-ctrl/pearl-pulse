<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journeys', function (Blueprint $table) {
            $table->string('pace')->nullable()->default('Unhurried')->after('best_time');
            $table->string('vehicle')->nullable()->default('Private vehicle')->after('pace');
            $table->json('tiers')->nullable()->after('vehicle');
            $table->json('route_stops')->nullable()->after('tiers');
            $table->json('season_tags')->nullable()->after('route_stops');
        });

        Schema::table('journey_stay', function (Blueprint $table) {
            $table->string('tier')->default('both')->after('stay_id');
            $table->unsignedSmallInteger('nights')->nullable()->after('tier');
            $table->unsignedSmallInteger('sort_order')->default(0)->after('nights');
        });
    }

    public function down(): void
    {
        Schema::table('journey_stay', function (Blueprint $table) {
            $table->dropColumn(['tier', 'nights', 'sort_order']);
        });

        Schema::table('journeys', function (Blueprint $table) {
            $table->dropColumn(['pace', 'vehicle', 'tiers', 'route_stops', 'season_tags']);
        });
    }
};
