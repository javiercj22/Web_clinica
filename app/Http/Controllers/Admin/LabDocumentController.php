<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DocumentAccessLog;
use App\Models\LabOrder;
use App\Models\LabResultDocument;
use App\Support\ClinicalAccess;
use App\Support\DocumentStore;
use Illuminate\Http\Request;

/** Informes de laboratorio para el personal autorizado: comprobación de orden visible + acceso a resultados. */
class LabDocumentController extends Controller
{
    public function __invoke(Request $request, LabResultDocument $document, string $mode)
    {
        $user = $request->user();
        $order = $document->item->order;
        abort_unless(LabOrder::visibleTo($user)->whereKey($order->id)->exists(), 404);
        abort_unless(ClinicalAccess::canViewResults($user, $order->patient), 403);
        abort_if($mode === 'descargar' && ! $user->hasPermission('resultados', 'download'), 403);

        $action = $mode === 'descargar' ? 'download' : 'view';
        DocumentAccessLog::log($document, $action, $order->patient_id, $user->id);
        AuditLog::record($action === 'download' ? 'downloaded' : 'viewed', $order, $order->code.' · '.$document->item->exam->code.' v'.$document->version);

        return DocumentStore::response($document->path, 'application/pdf', $document->downloadName(), $action === 'view', $document->sha256);
    }
}
