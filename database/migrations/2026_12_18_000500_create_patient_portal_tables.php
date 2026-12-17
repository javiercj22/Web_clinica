<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5: portal privado de pacientes. Cuentas separadas del personal, activación por invitación
 * (identidad verificada en el centro + correo + datos de identidad), representación legal verificada,
 * recuperación de contraseña y notificaciones internas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->unique()->constrained()->restrictOnDelete();
            $t->string('email', 160)->unique();
            $t->string('password')->nullable();
            $t->timestamp('email_verified_at')->nullable();
            $t->timestamp('activated_at')->nullable();
            $t->string('activation_token_hash', 64)->nullable()->index();
            $t->timestamp('activation_expires_at')->nullable();
            $t->unsignedTinyInteger('activation_attempts')->default(0);
            $t->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('pending_email', 160)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('patient_password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        // Representación legal (padres, tutores): sólo cuenta si el centro la verificó con documentos.
        Schema::create('patient_guardians', function (Blueprint $t) {
            $t->id();
            $t->foreignId('guardian_patient_id')->constrained('patients')->restrictOnDelete();
            $t->foreignId('ward_patient_id')->constrained('patients')->restrictOnDelete();
            $t->string('relationship', 30);
            $t->string('evidence', 200);
            $t->timestamp('verified_at')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
            $t->unique(['guardian_patient_id', 'ward_patient_id']);
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        Schema::table('audit_logs', function (Blueprint $t) {
            $t->foreignId('patient_account_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });
        Schema::table('appointment_requests', function (Blueprint $t) {
            $t->timestamp('reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointment_requests', fn (Blueprint $t) => $t->dropColumn('reminded_at'));
        Schema::table('audit_logs', fn (Blueprint $t) => $t->dropConstrainedForeignId('patient_account_id'));
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('patient_guardians');
        Schema::dropIfExists('patient_password_reset_tokens');
        Schema::dropIfExists('patient_accounts');
    }
};
