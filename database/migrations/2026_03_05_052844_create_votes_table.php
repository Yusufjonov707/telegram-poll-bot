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
        Schema::create('votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contest_id')->constrained()->onDelete('cascade');
            $table->foreignId('participant_id')->constrained()->onDelete('cascade');
            $table->string('voter_telegram_id');
            $table->timestamps();

            $table->unique(['contest_id', 'voter_telegram_id']); // one vote per person per contest
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votes');
    }
};
