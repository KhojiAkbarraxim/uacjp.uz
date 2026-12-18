<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The client asked for a place to put each ambassador's Facebook, Instagram
     * and Telegram link so they can fill the contacts in from the admin panel.
     * Not a locale triplet: a profile URL reads the same in every language.
     */
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('facebook_url')->nullable()->after('bio_ja');
            $table->string('instagram_url')->nullable()->after('facebook_url');
            $table->string('telegram_url')->nullable()->after('instagram_url');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['facebook_url', 'instagram_url', 'telegram_url']);
        });
    }
};
