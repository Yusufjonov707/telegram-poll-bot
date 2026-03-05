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
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contest_id')->constrained()->onDelete('cascade');
            $table->string('telegram_user_id');
            $table->string('username')->nullable();
            $table->string('first_name')->nullable();
            $table->integer('vote_count')->default(0);
            $table->timestamps();

            $table->unique(['contest_id', 'telegram_user_id']); // can't join same contest twice
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
