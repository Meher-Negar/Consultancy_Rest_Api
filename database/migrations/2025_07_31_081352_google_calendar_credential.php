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
        Schema::create('google_calendar_credentials', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['service_account', 'oauth'])->default('service_account');
            $table->text('project_id');
            $table->text('private_key_id');
            $table->text('private_key');
            $table->string('client_email');
            $table->string('client_id');
            $table->string('auth_uri');
            $table->string('token_uri');
            $table->string('auth_provider_x509_cert_url');
            $table->string('client_x509_cert_url');
            $table->string('universe_domain');
            $table->string('calendar_id');
            $table->string('user_to_impersonate')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('google_calendar_credentials');
    }
};
