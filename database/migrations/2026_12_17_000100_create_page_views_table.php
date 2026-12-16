<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Visitas agregadas por día y página. Sin IP, sin cookies, sin identificadores: sólo un contador. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $t) {
            $t->id();
            $t->date('day');
            $t->string('path', 191);
            $t->unsignedInteger('views')->default(0);
            $t->unique(['day', 'path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
