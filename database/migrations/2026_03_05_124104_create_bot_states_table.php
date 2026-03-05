<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_states', function (Blueprint $table) {
            $table->id();
            $table->string('telegram_user_id')->unique();
            // Current step: null | 'awaiting_title' | 'awaiting_description'
            $table->string('state')->nullable();
            // Temp data while user is filling in contest details
            $table->json('data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_states');
    }
};