<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Where a Factory Scout find now waits on the website (Admin > Factories), so it is never sent twice.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_items', function (Blueprint $table) {
            $table->string('website_url', 300)->nullable()->after('decided_at');
        });
    }

    public function down(): void
    {
        Schema::table('team_items', function (Blueprint $table) {
            $table->dropColumn('website_url');
        });
    }
};
