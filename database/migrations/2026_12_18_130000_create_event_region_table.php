<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The calendar entries behind /activities get the same regional tie the
     * articles have, so a region page can show what is coming up there as well
     * as what has already been written about.
     */
    public function up(): void
    {
        Schema::create('event_region', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('region_id')->constrained('regions')->cascadeOnDelete();
            $table->unique(['event_id', 'region_id']);
            $table->index('region_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_region');
    }
};
