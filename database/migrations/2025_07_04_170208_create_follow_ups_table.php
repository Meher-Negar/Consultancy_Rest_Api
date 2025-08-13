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
        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('counsellor_id');
            $table->dateTime('next_date'); // required, not nullable
            $table->text('message'); // required, not nullable
            $table->enum('status', ['pending', 'done', 'cancelled'])->default('pending');
            $table->enum('priority', ['high', 'mid', 'low'])->default('low'); // high / mid / low
            $table->string('calendar_event_id')->nullable();
            $table->string('calendar_event_link')->nullable();
            $table->timestamps();

            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('counsellor_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('follow_ups');
    }
};
