<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2: entidad central de pacientes, relacionada con citas, atenciones, laboratorio y bitácora.
 * Los antecedentes médicos se guardan cifrados (cast "encrypted" del modelo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $t) {
            $t->id();
            $t->string('record_number', 20)->unique();            // N.º de historia clínica (HC-000001)
            $t->string('id_type', 12);                             // cedula | pasaporte | otro
            $t->string('id_number', 20);
            $t->string('first_name', 80);
            $t->string('last_name', 80);
            $t->string('search_name', 170)->index();               // apellidos + nombres normalizados (búsqueda y duplicados)
            $t->date('birth_date');
            $t->string('sex', 12);                                 // femenino | masculino | otro | no_indica
            $t->string('email', 160)->nullable()->index();
            $t->string('phone', 20)->nullable()->index();
            $t->string('address', 200)->nullable();
            $t->string('city', 80)->nullable();
            $t->string('emergency_name', 120)->nullable();
            $t->string('emergency_phone', 20)->nullable();
            $t->text('medical_background')->nullable();            // cifrado: alergias, antecedentes, medicación
            $t->text('admin_notes')->nullable();
            $t->string('status', 12)->default('active')->index(); // active | inactive
            $t->timestamp('identity_verified_at')->nullable();
            $t->foreignId('identity_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['id_type', 'id_number']);
        });

        Schema::table('appointment_requests', function (Blueprint $t) {
            $t->foreignId('patient_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        // Permite reunir en la ficha del paciente toda la actividad relacionada con él.
        Schema::table('audit_logs', function (Blueprint $t) {
            $t->foreignId('patient_id')->nullable()->after('subject_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', fn (Blueprint $t) => $t->dropConstrainedForeignId('patient_id'));
        Schema::table('appointment_requests', fn (Blueprint $t) => $t->dropConstrainedForeignId('patient_id'));
        Schema::dropIfExists('patients');
    }
};
