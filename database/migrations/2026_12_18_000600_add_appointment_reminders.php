<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_requests', function (Blueprint $table) {
            $table->string('reminded_slot', 64)->nullable();
            $table->index(['preferred_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('appointment_requests', function (Blueprint $table) {
            $table->dropIndex(['preferred_date', 'status']);
            $table->dropColumn('reminded_slot');
        });
    }
};
