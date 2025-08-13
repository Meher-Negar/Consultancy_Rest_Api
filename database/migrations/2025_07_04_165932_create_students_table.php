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
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->text('academic_result')->nullable();
            $table->text('english_level')->nullable();
            $table->text('comment')->nullable();
            $table->text('remarks')->nullable();
            $table->text('interest')->nullable();
            $table->text('lead_source')->nullable();
            $table->enum('status', ['pending', 'already_called', 'followup_call', 'pending_followup']);
            $table->enum('priority', ['high', 'medium', 'low']);
            $table->unsignedBigInteger('counsellor_id')->nullable();
            $table->timestamps();
            $table->foreign('counsellor_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
