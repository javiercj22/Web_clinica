<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DocumentAccessLog;
use App\Models\PatientDocument;
use App\Support\ClinicalAccess;
use App\Support\DocumentStore;
use Illuminate\Http\Request;

/** Visualización y descarga de documentos clínicos del paciente por el personal autorizado (nunca por URL directa). */
class DocumentController extends Controller
{
    public function patientDocument(Request $request, PatientDocument $document, string $mode)
    {
        $user = $request->user();
        abort_unless(ClinicalAccess::canViewClinical($user, $document->patient), 403);
        abort_if($mode === 'descargar' && ! $user->hasPermission('historial', 'view'), 403);

        $action = $mode === 'descargar' ? 'download' : 'view';
        DocumentAccessLog::log($document, $action, $document->patient_id, $user->id);
        AuditLog::record($action === 'download' ? 'downloaded' : 'viewed', $document, 'Documento #'.$document->id);

        return DocumentStore::response($document->path, $document->mime, $document->original_name, $action === 'view', $document->sha256);
    }
}
