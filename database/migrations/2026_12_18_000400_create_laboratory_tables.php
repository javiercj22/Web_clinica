<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4: laboratorio. Trazabilidad paciente → orden → examen → muestra → informe (con versiones).
 * Primera versión: informes PDF elaborados por el laboratorio. Extensión prevista: una tabla
 * lab_result_values (parámetro, valor, unidad, método, referencia aprobada) ligada a lab_order_items.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_exams', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 160);
            $t->string('category', 60)->index();
            $t->text('description')->nullable();
            $t->string('sample_type', 60);
            $t->text('preparation')->nullable();
            $t->unsignedSmallInteger('turnaround_hours')->default(24);
            $t->decimal('price', 8, 2)->nullable();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
        });

        Schema::create('lab_orders', function (Blueprint $t) {
            $t->id();
            $t->string('code', 24)->unique();
            $t->foreignId('patient_id')->constrained()->restrictOnDelete();
            $t->foreignId('requested_by_professional_id')->nullable()->constrained('professionals')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('medical_encounter_id')->nullable()->constrained()->nullOnDelete();
            $t->string('priority', 10)->default('normal');               // normal | urgent
            $t->text('notes')->nullable();                               // cifrado
            $t->dateTime('requested_at')->index();
            $t->dateTime('due_at')->nullable();
            $t->string('status', 16)->default('registered')->index();    // registered | in_progress | completed | cancelled
            $t->timestamps();
            $t->index(['patient_id', 'requested_at']);
        });

        Schema::create('lab_samples', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->foreignId('lab_order_id')->constrained()->restrictOnDelete();
            $t->string('sample_type', 60);
            $t->dateTime('received_at');
            $t->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 12)->default('received')->index();      // received | rejected
            $t->string('rejection_reason', 300)->nullable();
            $t->string('notes', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('lab_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lab_order_id')->constrained()->restrictOnDelete();
            $t->foreignId('lab_exam_id')->constrained()->restrictOnDelete();
            $t->foreignId('lab_sample_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20)->default('registered')->index();
            $t->dateTime('due_at')->nullable();
            $t->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('validated_at')->nullable();
            $t->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('published_at')->nullable()->index();
            $t->string('cancel_reason', 300)->nullable();
            $t->timestamps();
            $t->unique(['lab_order_id', 'lab_exam_id']);
        });

        Schema::create('lab_result_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lab_order_item_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('version');
            $t->string('status', 12)->default('active')->index();       // active | superseded | revoked
            $t->string('path', 255);
            $t->string('original_name', 200);
            $t->string('mime', 60);
            $t->unsignedInteger('size');
            $t->string('sha256', 64);
            $t->date('issued_at');
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('correction_reason', 500)->nullable();
            $t->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('revoked_at')->nullable();
            $t->string('revoke_reason', 500)->nullable();
            $t->timestamps();
            $t->unique(['lab_order_item_id', 'version']);
        });

        Schema::create('lab_status_changes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lab_order_item_id')->constrained()->restrictOnDelete();
            $t->string('from_status', 20)->nullable();
            $t->string('to_status', 20);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reason', 500)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['lab_status_changes', 'lab_result_documents', 'lab_order_items', 'lab_samples', 'lab_orders', 'lab_exams'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
