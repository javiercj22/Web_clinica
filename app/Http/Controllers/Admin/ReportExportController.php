<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use App\Support\ActivityReport;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportExportController
{
    public function __invoke(Request $request, string $format)
    {
        abort_unless($request->user()->hasPermission('reportes', 'download'), 403);
        $data = ActivityReport::build($request);
        $name = $data['type'].'-'.$data['from'].'-'.$data['to'].'.'.$format;
        $total = $data['rows']->sum(3);
        abort_if($total === 0, 422, 'No hay datos para exportar.');
        AuditLog::record('report_exported', null, $name);
        if ($format === 'pdf') {
            $pdf = new Dompdf;
            $pdf->loadHtml(view('admin.report-pdf', $data + compact('total'))->render(), 'UTF-8');
            $pdf->render();

            return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$name.'"', 'Cache-Control' => 'private, no-store']);
        }

        return response()->streamDownload(function () use ($data, $total) {
            $book = new Spreadsheet;
            $sheet = $book->getActiveSheet();
            $sheet->mergeCells('A1:D1')->mergeCells('A2:D2');
            $sheet->freezePane('A4');
            $sheet->getStyle('A1:D3')->getFont()->setBold(true)->getColor()->setRGB('007C91');
            foreach (['A' => 15, 'B' => 55, 'C' => 28, 'D' => 15] as $col => $width) {
                $sheet->getColumnDimension($col)->setWidth($width);
            }
            $sheet->getStyle('B')->getAlignment()->setWrapText(true);
            $rows = [[$data['title']], [$data['summary']], $data['headers'], ...$data['rows']->all(), ['Total', '', '', $total]];
            foreach ($rows as $i => $row) {
                foreach ($row as $j => $value) {
                    $sheet->setCellValueExplicit([$j + 1, $i + 1], $value, is_int($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                }
            }
            (new Xlsx($book))->save('php://output');
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store']);
    }
}
