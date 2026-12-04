<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_type_id')->constrained()->restrictOnDelete();
            $table->string('title', 200);
            $table->string('title_2nd', 200)->nullable();
            $table->string('slug', 200)->unique();
            $table->text('summary')->nullable();
            $table->text('summary_2nd')->nullable();
            $table->longText('description')->nullable();
            $table->longText('description_2nd')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('venue_name', 200)->nullable();
            $table->string('venue_name_2nd', 200)->nullable();
            $table->string('venue_address', 300)->nullable();
            $table->string('venue_address_2nd', 300)->nullable();
            $table->string('venue_map_url', 500)->nullable();
            $table->unsignedInteger('capacity');
            $table->string('image')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index('event_type_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
