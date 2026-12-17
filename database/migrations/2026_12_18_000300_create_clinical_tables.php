<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3: atenciones médicas (con revisiones trazables), documentos clínicos y registro de accesos.
 * El contenido clínico se guarda cifrado por el modelo; aquí sólo se usan columnas de texto.
 * Los registros clínicos no se eliminan en cascada (restrictOnDelete).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_encounters', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->foreignId('patient_id')->constrained()->restrictOnDelete();
            $t->foreignId('professional_id')->constrained()->restrictOnDelete();
            $t->foreignId('specialty_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('appointment_id')->nullable()->constrained('appointment_requests')->nullOnDelete();
            $t->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $t->dateTime('attended_at')->index();
            $t->string('status', 10)->default('draft')->index();       // draft | closed
            $t->text('reason')->nullable();                             // cifrados ↓
            $t->text('relevant_history')->nullable();
            $t->text('vitals')->nullable();
            $t->text('observations')->nullable();
            $t->text('diagnosis')->nullable();
            $t->text('treatment')->nullable();
            $t->text('indications')->nullable();
            $t->text('follow_up_notes')->nullable();
            $t->date('follow_up_date')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamp('closed_at')->nullable();
            $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['professional_id', 'attended_at']);
            $t->index(['patient_id', 'attended_at']);
        });

        Schema::create('encounter_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('medical_encounter_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('version');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reason', 500);
            $t->text('snapshot');                                       // cifrado: valores anteriores
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('patient_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->constrained()->restrictOnDelete();
            $t->foreignId('medical_encounter_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title', 160);
            $t->string('category', 20);
            $t->string('path', 255);                                    // disco privado
            $t->string('original_name', 200);
            $t->string('mime', 100);
            $t->unsignedInteger('size');
            $t->string('sha256', 64);
            $t->boolean('visible_to_patient')->default(false);
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // Accesos y descargas de documentos clínicos (personal o pacientes desde el portal).
        Schema::create('document_access_logs', function (Blueprint $t) {
            $t->id();
            $t->string('document_type', 40);
            $t->unsignedBigInteger('document_id');
            $t->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('patient_account_id')->nullable()->index();
            $t->string('action', 12);                                   // view | download
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['document_type', 'document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_access_logs');
        Schema::dropIfExists('patient_documents');
        Schema::dropIfExists('encounter_revisions');
        Schema::dropIfExists('medical_encounters');
    }
};
