<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DocumentAccessLog;
use App\Models\LabOrderItem;
use App\Models\PatientDocument;
use App\Support\DocumentStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Descarga y visualización desde el portal. En CADA solicitud se comprueba en el servidor que el documento
 * pertenece a un paciente al que la cuenta tiene acceso (titular o representado verificado) y, para los
 * resultados, que el examen está PUBLICADO con un informe vigente. Si no, 404 (no se revela que existe).
 */
class DocumentController extends Controller
{
    public function result(Request $request, LabOrderItem $item, string $mode)
    {
        $account = Auth::guard('patient')->user();
        $patientId = $item->order->patient_id;
        $doc = $item->currentDocument;
        abort_unless(in_array($patientId, $account->accessiblePatientIds(), true) && $item->status === 'published' && $item->validated_at && $item->published_at && $doc, 404);

        $action = $mode === 'descargar' ? 'download' : 'view';
        DocumentAccessLog::log($doc, $action, $patientId, null, $account->id);
        AuditLog::recordPortal($action === 'download' ? 'downloaded' : 'viewed', $item->order, $item->order->code.' · '.$item->exam->code.' v'.$doc->version.' (portal)', $account->id, $patientId);

        return DocumentStore::response($doc->path, 'application/pdf', $doc->downloadName(), $action === 'view', $doc->sha256);
    }

    public function document(Request $request, PatientDocument $document, string $mode)
    {
        $account = Auth::guard('patient')->user();
        abort_unless(in_array($document->patient_id, $account->accessiblePatientIds(), true) && $document->visible_to_patient, 404);

        $action = $mode === 'descargar' ? 'download' : 'view';
        DocumentAccessLog::log($document, $action, $document->patient_id, null, $account->id);
        AuditLog::recordPortal($action === 'download' ? 'downloaded' : 'viewed', $document, 'Documento #'.$document->id.' (portal)', $account->id, $document->patient_id);

        return DocumentStore::response($document->path, $document->mime, $document->original_name, $action === 'view', $document->sha256);
    }
}
