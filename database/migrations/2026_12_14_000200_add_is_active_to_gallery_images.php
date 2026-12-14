<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_images', function (Blueprint $t) {
            $t->boolean('is_active')->default(true)->after('image');
        });
    }

    public function down(): void
    {
        Schema::table('gallery_images', fn (Blueprint $t) => $t->dropColumn('is_active'));
    }
};
