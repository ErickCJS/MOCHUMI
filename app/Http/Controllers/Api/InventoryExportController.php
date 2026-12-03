<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class InventoryExportController extends Controller
{
    private function rows(Request $request): array
    {
        $query = DB::table('bienes')->where('active', 1);
        if ($request->user()->role !== 'admin') $query->where('office', $request->user()->office?->name ?? '');
        foreach (['office', 'responsible', 'state'] as $key) {
            if ($request->filled($key)) $query->where($key, $request->query($key));
        }
        if ($request->filled('situation')) {
            $request->query('situation') === '-'
                ? $query->where(function ($q) { $q->whereNull('situation')->orWhere('situation', ''); })
                : $query->where('situation', $request->query('situation'));
        }
        return $query->orderBy('office')->orderBy('responsible')->orderBy('code')->get()->map(fn ($r) => (array) $r)->all();
    }

    private function distinct(array $rows, string $field): array
    {
        return array_values(array_filter(array_unique(array_map(fn ($row) => trim((string) ($row[$field] ?? '')), $rows))));
    }

    private function oneOrSeveral(array $values, string $fallback): string
    {
        return count($values) === 1 ? $values[0] : (count($values) > 1 ? 'Varios' : $fallback);
    }

    public function excel(Request $request)
    {
        $rows = $this->rows($request);
        $official = $request->query('official') === '1';
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle($official ? 'Ficha patrimonial' : 'Inventario completo');
        $sheet->setShowGridlines(false);

        if ($official) {
            $fields = [
                'ITEM' => '#', 'CÓDIGO PATRIMONIAL' => 'code', 'CÓDIGO INTERNO' => 'internal_code',
                'DENOMINACIÓN' => 'name', 'MARCA' => 'brand', 'MODELO' => 'model', 'TIPO' => 'type',
                'COLOR' => 'color', 'SERIE' => 'serial', 'DIMENSIONES' => 'dimensions',
                'TIPO DE PROCESADOR' => 'processor', 'MEMORIA RAM' => 'ram',
                'ESTADO DE CONSERVACIÓN' => 'state', 'OBSERVACIÓN (*)' => 'obs',
            ];
            $sheet->mergeCells('A1:N1');
            $sheet->setCellValue('A1', 'MUNICIPALIDAD DISTRITAL DE MOCHUMÍ');
            $sheet->mergeCells('A2:N2');
            $sheet->setCellValue('A2', 'FICHA DE ASIGNACIÓN EN USO Y DEVOLUCIÓN DE BIENES MUEBLES PATRIMONIALES');
            $sheet->mergeCells('A3:N3');
            $sheet->setCellValue('A3', 'Registros: '.count($rows).' · Fecha: '.now()->format('d/m/Y'));
            $sheet->getStyle('A1:N1')->applyFromArray(['font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '174D3C']], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
            $sheet->getStyle('A2:N2')->applyFromArray(['font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '174D3C']], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true]]);
            $sheet->getStyle('A3:N3')->applyFromArray(['font' => ['italic' => true, 'size' => 9], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT]]);
            $headingRow = 5;
        } else {
            $fields = [
                'CÓDIGO PATRIMONIAL' => 'code', 'CÓDIGO INTERNO' => 'internal_code', 'DENOMINACIÓN' => 'name',
                'OFICINA' => 'office', 'ÓRGANO O UNIDAD' => 'organ', 'RESPONSABLE' => 'responsible',
                'UBICACIÓN FÍSICA' => 'location', 'DIRECCIÓN' => 'address', 'MARCA' => 'brand', 'MODELO' => 'model',
                'TIPO' => 'type', 'COLOR' => 'color', 'SERIE' => 'serial', 'DIMENSIONES' => 'dimensions',
                'PROCESADOR' => 'processor', 'MEMORIA RAM' => 'ram', 'SITUACIÓN' => 'situation',
                'ESTADO DE CONSERVACIÓN' => 'state', 'OBSERVACIÓN' => 'obs', 'FECHA DE ASIGNACIÓN' => 'assigned_on',
            ];
            $sheet->mergeCells('A1:T1');
            $sheet->setCellValue('A1', 'INVENTARIO GENERAL DE BIENES PATRIMONIALES · MUNICIPALIDAD DISTRITAL DE MOCHUMÍ');
            $sheet->mergeCells('A2:T2');
            $sheet->setCellValue('A2', 'Fecha de generación: '.now()->format('d/m/Y H:i').' · Registros: '.count($rows));
            $sheet->getStyle('A1:T1')->applyFromArray(['font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '174D3C']], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
            $sheet->getStyle('A2:T2')->applyFromArray(['font' => ['italic' => true, 'size' => 9]]);
            $headingRow = 4;
        }

        $column = 1;
        foreach ($fields as $heading => $field) {
            $letter = Coordinate::stringFromColumnIndex($column++);
            $sheet->setCellValue($letter.$headingRow, $heading);
            $sheet->getColumnDimension($letter)->setAutoSize(true);
        }
        $lastColumn = Coordinate::stringFromColumnIndex(count($fields));
        $sheet->getStyle("A{$headingRow}:{$lastColumn}{$headingRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 9],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '174D3C']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'AAB4AC']]],
        ]);

        foreach ($rows as $index => $row) {
            $excelRow = $headingRow + $index + 1;
            $column = 1;
            foreach ($fields as $field) {
                $value = $field === '#' ? $index + 1 : ($field === 'situation' ? match ($row[$field] ?? '') { 'U' => 'En uso', 'D' => 'Devuelto', default => 'En almacén' } : ($row[$field] ?? ''));
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($column++).$excelRow, (string) $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }

        $endRow = $headingRow + count($rows);
        $sheet->getStyle("A{$headingRow}:{$lastColumn}{$endRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        if ($rows) {
            $sheet->getStyle("A".($headingRow + 1).":{$lastColumn}{$endRow}")->getAlignment()->setWrapText(true);
            $sheet->setAutoFilter("A{$headingRow}:{$lastColumn}{$endRow}");
        }
        $sheet->freezePane('A'.($headingRow + 1));

        $filename = $official ? 'ficha_patrimonial_mochumi.xlsx' : 'inventario_mochumi.xlsx';
        return response()->streamDownload(function () use ($book): void {
            (new Xlsx($book))->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function pdf(Request $request)
    {
        $rows = $this->rows($request);
        if (count($rows) > 100) {
            return response()->view('exports.too-many', ['count' => count($rows)], 422);
        }

        $official = $request->query('official') === '1';
        $fields = $official
            ? ['ITEM' => '#', 'CÓDIGO PATRIMONIAL' => 'code', 'CÓDIGO INTERNO' => 'internal_code', 'DENOMINACIÓN' => 'name', 'MARCA' => 'brand', 'MODELO' => 'model', 'TIPO' => 'type', 'COLOR' => 'color', 'SERIE' => 'serial', 'DIMENSIONES' => 'dimensions', 'TIPO DE PROCESADOR' => 'processor', 'MEMORIA RAM' => 'ram', 'ESTADO DE CONSERVACIÓN' => 'state', 'OBSERVACIÓN (*)' => 'obs']
            : ['CÓDIGO PATRIMONIAL' => 'code', 'CÓDIGO INTERNO' => 'internal_code', 'DENOMINACIÓN' => 'name', 'OFICINA' => 'office', 'ÓRGANO O UNIDAD' => 'organ', 'RESPONSABLE' => 'responsible', 'UBICACIÓN' => 'location', 'DIRECCIÓN' => 'address', 'MARCA' => 'brand', 'MODELO' => 'model', 'TIPO' => 'type', 'COLOR' => 'color', 'SERIE' => 'serial', 'DIMENSIONES' => 'dimensions', 'PROCESADOR' => 'processor', 'MEMORIA RAM' => 'ram', 'SITUACIÓN' => 'situation', 'ESTADO' => 'state', 'OBSERVACIÓN' => 'obs', 'FECHA ASIGNACIÓN' => 'assigned_on'];

        $unique = fn (string $field) => $this->distinct($rows, $field);
        $office = e($request->query('office', $this->oneOrSeveral($unique('office'), 'Todas las oficinas')));
        $responsible = e($request->query('responsible', $this->oneOrSeveral($unique('responsible'), 'Todos')));
        $organ = e($this->oneOrSeveral($unique('organ'), '—'));
        $location = e($this->oneOrSeveral($unique('location'), '—'));
        $address = e($this->oneOrSeveral($unique('address'), '—'));
        $title = $official ? 'FICHA DE ASIGNACIÓN EN USO Y DEVOLUCIÓN DE BIENES MUEBLES PATRIMONIALES' : 'INVENTARIO GENERAL DE BIENES PATRIMONIALES';
        $logoPath = public_path('images/escudo_mochumi_referencia.jpg');
        $logo = is_file($logoPath) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logoPath)) : '';

        $html = '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>
            @page{size:A4 landscape;margin:8mm}*{box-sizing:border-box}body{font-family:DejaVu Sans,sans-serif;color:#17231c;font-size:7px;margin:0}
            .header{width:100%;border-collapse:collapse;margin-bottom:7px}.header td{border:0;padding:0;vertical-align:middle}.crest{width:18mm;height:18mm;object-fit:contain}.brand{padding-left:7px!important}.title{font-size:11px;line-height:1.25;font-weight:bold;color:#174d3c}.date{text-align:right;vertical-align:bottom!important;font-size:8px}
            .ident{width:100%;border-collapse:collapse;margin:2px 0 7px}.ident td{border:0;padding:2px 4px 2px 0;vertical-align:top;font-size:7px;line-height:1.3}.ident .label{width:115px;white-space:nowrap;font-weight:bold}.ident .value{font-weight:bold}
            table.items{width:100%;border-collapse:collapse;table-layout:fixed}table.items th,table.items td{border:.6px solid #657167;padding:3px 2px;vertical-align:middle;word-wrap:break-word}table.items thead{display:table-header-group}table.items tr{page-break-inside:avoid}table.items th{font-size:6px;line-height:1.1;text-align:center;background:#e8eee8}table.items td{font-size:6px;line-height:1.15}table.items tbody tr:nth-child(even){background:#f7f9f7}.summary{font-size:7px;margin:5px 0}
        </style></head><body>';
        $html .= '<table class="header"><tr><td style="width:20mm">'.($logo ? '<img class="crest" src="'.$logo.'">' : '').'</td><td class="brand"><div class="title">'.e($title).'</div></td><td class="date">FECHA: '.now()->format('d/m/Y').'</td></tr></table>';
        if ($official) {
            $html .= '<table class="ident"><tr><td class="label">ENTIDAD:</td><td class="value">MUNICIPALIDAD DISTRITAL DE MOCHUMÍ</td></tr><tr><td class="label">NOMBRES Y APELLIDOS:</td><td class="value">'.$responsible.'</td></tr><tr><td class="label">ÓRGANO O UNIDAD ORGÁNICA:</td><td class="value">'.$organ.'</td></tr><tr><td class="label">UBICACIÓN FÍSICA:</td><td class="value">'.$location.'</td></tr><tr><td class="label">DIRECCIÓN (*):</td><td class="value">'.$address.'</td></tr></table>';
        } else {
            $html .= '<div class="summary"><b>REPORTE DE INVENTARIO</b> · Oficina: '.$office.' · Responsable: '.$responsible.' · Registros: '.count($rows).'</div>';
        }
        $html .= '<table class="items"><thead><tr>'.implode('', array_map(fn ($label) => '<th>'.e($label).'</th>', array_keys($fields))).'</tr></thead><tbody>';
        if (!$rows) $html .= '<tr><td colspan="'.count($fields).'">No se encontraron bienes para los filtros seleccionados.</td></tr>';
        foreach ($rows as $index => $row) {
            $html .= '<tr>';
            foreach ($fields as $field) {
                $value = $field === '#' ? $index + 1 : ($field === 'situation' ? match ($row[$field] ?? '') { 'U' => 'En uso', 'D' => 'Devuelto', default => 'En almacén' } : ($row[$field] ?? ''));
                $html .= '<td>'.e((string) $value).'</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></body></html>';

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', $official ? 'portrait' : 'landscape');
        $pdf->render();
        $inline = $request->query('inline') === '1';
        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.($official ? 'ficha_patrimonial' : 'inventario_mochumi').'.pdf"',
        ]);
    }
}
