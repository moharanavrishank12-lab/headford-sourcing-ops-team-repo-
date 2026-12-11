<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// What Ops last told the website about a Factory Scout find: pending, live or reject.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_items', function (Blueprint $table) {
            $table->string('website_state', 20)->nullable()->after('website_url');
        });
    }

    public function down(): void
    {
        Schema::table('team_items', function (Blueprint $table) {
            $table->dropColumn('website_state');
        });
    }
};
