<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('speaker_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 200);
            $table->string('title_2nd', 200)->nullable();
            $table->text('description')->nullable();
            $table->text('description_2nd')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('room', 100)->nullable();
            $table->string('room_2nd', 100)->nullable();
            $table->timestamps();

            $table->index(['event_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_sessions');
    }
};
