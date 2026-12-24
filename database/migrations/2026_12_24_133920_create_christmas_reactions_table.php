<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('christmas_reactions', function (Blueprint $table) {
            $table->id();
            $table->string('reaction_type', 24);
            $table->uuid('visitor_token');
            $table->timestamps();

            // One of each reaction per anonymous visitor, enforced by the database.
            $table->unique(['reaction_type', 'visitor_token']);
            // Fast lookup of a visitor's reactions (the unique index starts with reaction_type).
            $table->index('visitor_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('christmas_reactions');
    }
};
