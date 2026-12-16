<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Servicios por especialidad y agenda real: horarios semanales por profesional y bloqueos (vacaciones, feriados). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('specialty_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('description', 500)->nullable();
            $t->unsignedSmallInteger('duration_minutes')->default(30);
            $t->decimal('price', 8, 2)->nullable();    // null = sin precio publicado
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('professional_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('professional_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('weekday');          // 1 = lunes … 7 = domingo (ISO)
            $t->string('starts_at', 5);                  // HH:MM
            $t->string('ends_at', 5);
            $t->unsignedSmallInteger('slot_minutes')->default(30);
            $t->timestamps();
            $t->index(['professional_id', 'weekday']);
        });

        Schema::create('schedule_blocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('professional_id')->nullable()->constrained()->cascadeOnDelete(); // null = todo el centro
            $t->date('starts_on');
            $t->date('ends_on');
            $t->string('reason', 120)->nullable();
            $t->timestamps();
            $t->index(['starts_on', 'ends_on']);
        });

        Schema::table('appointment_requests', function (Blueprint $t) {
            $t->foreignId('service_id')->nullable()->after('specialty_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointment_requests', fn (Blueprint $t) => $t->dropConstrainedForeignId('service_id'));
        Schema::dropIfExists('schedule_blocks');
        Schema::dropIfExists('professional_schedules');
        Schema::dropIfExists('services');
    }
};
