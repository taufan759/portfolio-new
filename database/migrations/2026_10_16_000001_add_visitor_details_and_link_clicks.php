<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Richer visitor figures, still without storing an IP address or setting a cookie:
 * where visitors come from, device / browser / system, country (when the host passes it),
 * a robot check (did the page script run, did a person touch the page) and which links get clicked.
 * Rows from before this change keep NULL in the robot-check columns, meaning "not measured".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_views', function (Blueprint $table) {
            $table->string('source', 40)->nullable()->after('referrer')->index();
            $table->string('country', 60)->nullable()->after('source')->index();
            $table->string('device', 20)->nullable()->after('country');
            $table->string('browser', 30)->nullable()->after('device');
            $table->string('os', 30)->nullable()->after('browser');
            $table->boolean('js_ok')->nullable()->after('os');
            $table->boolean('interacted')->nullable()->after('js_ok');
            $table->boolean('has_lang')->nullable()->after('interacted');
            $table->string('agent', 255)->nullable()->after('has_lang');
        });

        Schema::create('link_clicks', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20)->index();       // share, outbound, contact, download
            $table->string('label', 150);
            $table->string('target', 400)->nullable();
            $table->string('path', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_clicks');
        Schema::table('page_views', function (Blueprint $table) {
            $table->dropColumn(['source', 'country', 'device', 'browser', 'os', 'js_ok', 'interacted', 'has_lang', 'agent']);
        });
    }
};
