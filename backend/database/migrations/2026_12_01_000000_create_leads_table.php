<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('contact', 255);
            $table->string('service', 120)->nullable();
            $table->text('message');
            $table->char('ip_hash', 64);
            $table->string('user_agent', 255)->nullable();
            $table->string('source', 255)->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
