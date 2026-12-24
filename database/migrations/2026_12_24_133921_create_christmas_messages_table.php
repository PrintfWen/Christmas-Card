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
        Schema::create('christmas_messages', function (Blueprint $table) {
            $table->id();
            $table->string('visitor_name', 50)->nullable();
            $table->string('message', 280);
            $table->boolean('is_approved')->default(false);
            $table->timestamps();

            // Supports a future moderation queue: unapproved messages, oldest first.
            $table->index(['is_approved', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('christmas_messages');
    }
};
