<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->string('lead_type', 16)->default('it')->after('id');
            $table->string('audience', 120)->nullable()->after('service');
            $table->string('format', 16)->nullable()->after('audience');
            $table->index('lead_type');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropIndex(['lead_type']);
            $table->dropColumn(['lead_type', 'audience', 'format']);
        });
    }
};
