<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_type_id')->constrained()->restrictOnDelete();
            $table->string('reference_code', 20)->unique();
            $table->string('name', 150);
            $table->string('phone', 30);
            $table->string('email', 190);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('status', 20)->default('pending');
            $table->dateTime('checked_in_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status']);
            $table->index(['ticket_type_id', 'status']);
            $table->index('phone');
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
