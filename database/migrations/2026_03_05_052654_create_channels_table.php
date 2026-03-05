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
        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            $table->string('channel_id')->unique();       // Telegram channel ID (e.g. -1001234567890)
            $table->string('channel_username')->nullable(); // @channelusername
            $table->string('title');                       // Channel display name
            $table->string('owner_telegram_id');           // Who added the bot
            $table->string('owner_username')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channels');
    }
};
