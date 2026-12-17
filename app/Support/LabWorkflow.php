<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\LabExam;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\LabResultDocument;
use App\Models\LabSample;
use App\Models\LabStatusChange;
use App\Models\Patient;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de negocio del laboratorio (única fuente de verdad, usada por todas las pantallas).
 *
 *   Registrado → Muestra recibida → En procesamiento → Pendiente de validación → Validado → Publicado
 *   · Cancelado: desde cualquier estado anterior a Publicado, con motivo.
 *   · Rechazo de muestra: los exámenes vuelven a Registrado.
 *   · Rechazo en validación / revocación / corrección: el informe vigente deja de estarlo y el examen
 *     vuelve a procesamiento o a validación; un resultado NUNCA se publica sin validación profesional.
 *
 * Cada cambio registra usuario, fecha y motivo (lab_status_changes + bitácora) y se ejecuta en una transacción.
 */
class LabWorkflow
{
    /** Transiciones permitidas: estado actual => estados destino. */
    public const TRANSITIONS = [
        'registered' => ['sample_received', 'cancelled'],
        'sample_received' => ['processing', 'registered', 'cancelled'],
        'processing' => ['pending_validation', 'registered', 'cancelled'],
        'pending_validation' => ['validated', 'processing', 'pending_validation', 'cancelled'],
        'validated' => ['published', 'processing', 'pending_validation', 'cancelled'],
        'published' => ['processing', 'pending_validation'],
        'cancelled' => [],
    ];

    private static function authorize(User $user, string $module, string $action): void
    {
        if (! $user->hasPermission($module, $action)) {
            abort(403, 'No tienes permiso para esta operación del laboratorio.');
        }
    }

    private static function move(LabOrderItem $item, string $to, User $user, ?string $reason = null, array $extra = []): void
    {
        $from = $item->status;
        if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw ValidationException::withMessages(['status' => "No se puede pasar de «{$item->label()}» a «".(LabOrderItem::STATUSES[$to][0] ?? $to).'».']);
        }
        $item->update(['status' => $to] + $extra);
        LabStatusChange::create(['lab_order_item_id' => $item->id, 'from_status' => $from, 'to_status' => $to, 'user_id' => $user->id, 'reason' => $reason]);
        AuditLog::record('lab:'.($to === 'processing' && in_array($from, ['validated', 'published'], true) ? 'revoked' : $to), $item->order, $item->order->code.' · '.$item->exam->code.($reason ? ' · '.$reason : ''), $user->id);
    }

    /** @param  array<int, int>  $examIds */
    public static function createOrder(User $user, Patient $patient, array $examIds, ?int $professionalId, ?int $encounterId, string $priority, ?string $notes): LabOrder
    {
        self::authorize($user, 'ordenes', 'create');
        abort_if($patient->status !== 'active', 422, 'El paciente está inactivo.');
        $exams = LabExam::where('is_active', true)->whereIn('id', $examIds)->get();
        if ($exams->isEmpty() || $exams->count() !== count(array_unique($examIds))) {
            throw ValidationException::withMessages(['exams' => 'Selecciona exámenes activos del catálogo.']);
        }
        // El médico sólo solicita a su nombre y para pacientes con relación asistencial (o desde su atención).
        if ($user->role === 'medico') {
            $professionalId = $user->professional_id;
            $fromOwnEncounter = $encounterId && \App\Models\MedicalEncounter::whereKey($encounterId)->where('patient_id', $patient->id)->where('professional_id', $professionalId)->exists();
            abort_unless($fromOwnEncounter || ClinicalAccess::hasCareRelationship($user, $patient), 403, 'Sin relación asistencial con este paciente.');
        } elseif ($encounterId) {
            abort(403);
        }

        return DB::transaction(function () use ($user, $patient, $exams, $professionalId, $encounterId, $priority, $notes) {
            $now = CarbonImmutable::now();
            $factor = $priority === 'urgent' ? 0.5 : 1;
            $order = LabOrder::create([
                'patient_id' => $patient->id, 'requested_by_professional_id' => $professionalId, 'created_by' => $user->id,
                'medical_encounter_id' => $encounterId, 'priority' => $priority, 'notes' => $notes ?: null,
                'requested_at' => $now, 'due_at' => $now->addHours((int) ceil($exams->max('turnaround_hours') * $factor)), 'status' => 'registered',
            ]);
            foreach ($exams as $exam) {
                $item = $order->items()->create(['lab_exam_id' => $exam->id, 'status' => 'registered', 'due_at' => $now->addHours((int) ceil($exam->turnaround_hours * $factor))]);
                LabStatusChange::create(['lab_order_item_id' => $item->id, 'from_status' => null, 'to_status' => 'registered', 'user_id' => $user->id]);
            }
            AuditLog::record('lab:registered', $order, $order->code.' · '.$exams->count().' examen(es)', $user->id);

            return $order;
        });
    }

    /** Registra la recepción de una muestra para uno o varios exámenes de la orden. */
    public static function receiveSample(User $user, LabOrder $order, array $itemIds, string $sampleType, ?string $notes = null): LabSample
    {
        self::authorize($user, 'muestras', 'create');

        return DB::transaction(function () use ($user, $order, $itemIds, $sampleType, $notes) {
            $items = $order->items()->whereIn('id', $itemIds)->lockForUpdate()->get();
            if ($items->isEmpty() || $items->contains(fn ($i) => $i->status !== 'registered')) {
                throw ValidationException::withMessages(['items' => 'Selecciona exámenes en estado «Registrado».']);
            }
            $sample = LabSample::create(['lab_order_id' => $order->id, 'sample_type' => $sampleType, 'received_at' => now(), 'received_by' => $user->id, 'status' => 'received', 'notes' => $notes ?: null]);
            foreach ($items as $item) {
                self::move($item, 'sample_received', $user, 'Muestra '.$sample->code, ['lab_sample_id' => $sample->id]);
            }
            $order->recomputeStatus();

            return $sample;
        });
    }

    public static function rejectSample(User $user, LabSample $sample, string $reason): void
    {
        self::authorize($user, 'muestras', 'update');
        self::requireReason($reason);
        DB::transaction(function () use ($user, $sample, $reason) {
            abort_if($sample->status === 'rejected', 422);
            $sample->update(['status' => 'rejected', 'rejection_reason' => $reason]);
            foreach ($sample->items()->whereIn('status', ['sample_received', 'processing'])->get() as $item) {
                self::move($item, 'registered', $user, 'Muestra rechazada: '.$reason, ['lab_sample_id' => null]);
            }
            AuditLog::record('sample_rejected', $sample->order, $sample->code.' · '.$reason, $user->id);
            $sample->order->recomputeStatus();
        });
    }

    public static function startProcessing(User $user, LabOrderItem $item): void
    {
        self::authorize($user, 'resultados', 'update');
        DB::transaction(function () use ($user, $item) {
            abort_if($item->status !== 'sample_received', 422);
            self::move($item, 'processing', $user);
            $item->order->recomputeStatus();
        });
    }

    /**
     * Carga del informe PDF. Primera carga: desde procesamiento. Una nueva carga sobre un informe vigente
     * crea otra versión (la anterior queda sustituida) y, si ya estaba validado o publicado, exige motivo.
     * En todos los casos el examen vuelve a «Pendiente de validación».
     */
    public static function uploadResult(User $user, LabOrderItem $item, UploadedFile $file, string $issuedAt, ?string $correctionReason = null): LabResultDocument
    {
        self::authorize($user, 'resultados', 'create');
        if (! in_array($item->status, ['processing', 'pending_validation', 'validated', 'published'], true)) {
            throw ValidationException::withMessages(['file' => 'El examen debe estar en procesamiento para cargar su informe.']);
        }
        $isCorrection = in_array($item->status, ['validated', 'published'], true);
        if ($isCorrection) {
            self::requireReason($correctionReason, 'correctionReason');
        }
        $stored = DocumentStore::store($file, 'lab-results/'.$item->order->patient_id, DocumentStore::PDF);

        return DB::transaction(function () use ($user, $item, $stored, $issuedAt, $correctionReason, $isCorrection) {
            $item = LabOrderItem::lockForUpdate()->findOrFail($item->id);
            $item->documents()->where('status', 'active')->update(['status' => 'superseded']);
            $doc = LabResultDocument::create($stored + [
                'lab_order_item_id' => $item->id, 'version' => (int) $item->documents()->max('version') + 1, 'status' => 'active',
                'issued_at' => $issuedAt, 'uploaded_by' => $user->id, 'correction_reason' => $correctionReason ?: null,
            ]);
            AuditLog::record('document_uploaded', $item->order, $item->order->code.' · '.$item->exam->code.' v'.$doc->version, $user->id);
            self::move($item, 'pending_validation', $user, $isCorrection ? 'Corrección: '.$correctionReason : 'Informe v'.$doc->version,
                ['validated_by' => null, 'validated_at' => null, 'published_by' => null, 'published_at' => null]);
            $item->order->recomputeStatus();

            return $doc;
        });
    }

    /**
     * Validación profesional del informe vigente. Quien lo cargó no puede validarlo (si así se configura).
     * $documentId es la versión que el validador revisó: si entretanto se cargó otra, no se valida.
     */
    public static function validate(User $user, LabOrderItem $item, ?int $documentId = null): void
    {
        self::authorize($user, 'resultados', 'validate');
        DB::transaction(function () use ($user, $item, $documentId) {
            $item = LabOrderItem::lockForUpdate()->findOrFail($item->id);
            $doc = $item->currentDocument()->first();
            abort_if($item->status !== 'pending_validation' || ! $doc, 422, 'No hay un informe pendiente de validación.');
            if ($documentId !== null && $doc->id !== $documentId) {
                throw ValidationException::withMessages(['status' => 'Se cargó una versión nueva del informe mientras lo revisabas. Revísala antes de validar.']);
            }
            if (config('security.lab.distinct_validator', true) && $doc->uploaded_by === $user->id) {
                throw ValidationException::withMessages(['status' => 'Quien cargó el informe no puede validarlo: debe hacerlo otro profesional autorizado.']);
            }
            self::move($item, 'validated', $user, 'Informe v'.$doc->version, ['validated_by' => $user->id, 'validated_at' => now()]);
            $item->order->recomputeStatus();
        });
    }

    /** Devuelve el informe al laboratorio (no se valida): el informe vigente queda revocado con el motivo. */
    public static function rejectValidation(User $user, LabOrderItem $item, string $reason): void
    {
        self::authorize($user, 'resultados', 'validate');
        self::requireReason($reason);
        DB::transaction(function () use ($user, $item, $reason) {
            abort_if($item->status !== 'pending_validation', 422);
            $item->documents()->where('status', 'active')->update(['status' => 'revoked', 'revoked_by' => $user->id, 'revoked_at' => now(), 'revoke_reason' => 'Rechazado en validación: '.$reason]);
            self::move($item, 'processing', $user, 'Rechazado en validación: '.$reason);
            $item->order->recomputeStatus();
        });
    }

    /** Publicación: sólo resultados validados con un informe vigente. Avisa al paciente sin datos clínicos. */
    public static function publish(User $user, LabOrderItem $item): void
    {
        self::authorize($user, 'resultados', 'publish');
        DB::transaction(function () use ($user, $item) {
            $item = LabOrderItem::lockForUpdate()->findOrFail($item->id);
            abort_if($item->status !== 'validated' || ! $item->validated_by || ! $item->currentDocument()->exists(), 422, 'Sólo se publican resultados validados.');
            self::move($item, 'published', $user, null, ['published_by' => $user->id, 'published_at' => now()]);
            $item->order->recomputeStatus();
        });
        Notifier::resultPublished($item->fresh(['order.patient', 'exam']));
    }

    /** Revoca un resultado validado o publicado: deja de estar disponible y vuelve a procesamiento. */
    public static function revoke(User $user, LabOrderItem $item, string $reason): void
    {
        self::authorize($user, 'resultados', 'publish');
        self::requireReason($reason);
        DB::transaction(function () use ($user, $item, $reason) {
            abort_unless(in_array($item->status, ['validated', 'published'], true), 422);
            $item->documents()->where('status', 'active')->update(['status' => 'revoked', 'revoked_by' => $user->id, 'revoked_at' => now(), 'revoke_reason' => $reason]);
            self::move($item, 'processing', $user, 'Revocado: '.$reason, ['validated_by' => null, 'validated_at' => null, 'published_by' => null, 'published_at' => null]);
            $item->order->recomputeStatus();
        });
    }

    public static function cancel(User $user, LabOrderItem $item, string $reason): void
    {
        self::authorize($user, 'ordenes', 'update');
        self::requireReason($reason);
        DB::transaction(function () use ($user, $item, $reason) {
            self::move($item, 'cancelled', $user, $reason, ['cancel_reason' => $reason]);
            $item->order->recomputeStatus();
        });
    }

    private static function requireReason(?string $reason, string $field = 'reason'): void
    {
        if (mb_strlen(trim((string) $reason)) < 5) {
            throw ValidationException::withMessages([$field => 'Indica el motivo (mínimo 5 caracteres).']);
        }
    }
}
