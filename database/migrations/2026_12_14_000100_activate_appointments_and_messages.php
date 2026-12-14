<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa 6: solicitudes de cita y mensajes de contacto con persistencia real.
 * Minimización de datos: no se guardan notas clínicas ni comentarios libres en la cita.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_requests', function (Blueprint $t) {
            $t->string('reference', 12)->nullable()->unique()->after('id');
            $t->timestamp('consent_at')->nullable()->after('patient_email');
            $t->timestamp('handled_at')->nullable();
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->index(['professional_id', 'preferred_date', 'preferred_time', 'status'], 'appt_slot_idx');
        });

        Schema::create('appointment_status_changes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('appointment_request_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('from_status', 20)->nullable();
            $t->string('to_status', 20);
            $t->string('detail', 160)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('contact_messages', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('email', 160);
            $t->string('subject', 120);
            $t->text('message');
            $t->string('status', 20)->default('new'); // new, read, archived
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('appointment_status_changes');
        Schema::table('appointment_requests', function (Blueprint $t) {
            $t->dropIndex('appt_slot_idx');
            $t->dropConstrainedForeignId('handled_by');
            $t->dropUnique(['reference']);
            $t->dropColumn(['reference', 'consent_at', 'handled_at']);
        });
    }
};
