<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which region an article belongs to had nowhere to live, so a region page
     * could not show what had actually happened there.
     *
     * Many-to-many rather than a column: a meeting the Kansai and Nagoya
     * chapters held together belongs on both region pages, and that is already
     * one of the published articles.
     */
    public function up(): void
    {
        Schema::create('news_region', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_id')->constrained('news')->cascadeOnDelete();
            $table->foreignId('region_id')->constrained('regions')->cascadeOnDelete();
            $table->unique(['news_id', 'region_id']);
            $table->index('region_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_region');
    }
};
