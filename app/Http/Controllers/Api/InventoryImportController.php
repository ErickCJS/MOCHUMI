<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;
class InventoryImportController extends Controller
{
    public function preview(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Acceso solo para administradores');
        $request->validate(['workbook' => ['required', 'file', 'mimes:xlsx,xls', 'max:12288']]);
        $file = $request->file('workbook');
        if (!$file || !in_array(strtolower($file->getClientOriginalExtension()), ['xlsx', 'xls'], true)) {
            return response()->json(['error' => 'Carga el archivo en formato .xlsx o .xls'], 422);
        }
        try {
            $book = IOFactory::load($file->getRealPath());
            $sheet = $book->getActiveSheet();
            $office = trim((string) $sheet->getCell('D9')->getFormattedValue());
            $organ = trim((string) $sheet->getCell('D8')->getFormattedValue());
            $responsible = trim((string) $sheet->getCell('D7')->getFormattedValue());
            $address = trim((string) $sheet->getCell('D10')->getFormattedValue());
            if (!$office) $office = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $last = $sheet->getHighestDataRow();
            $preview = [];
            $known = array_fill_keys(DB::table('bienes')->pluck('code')->all(), true);
            $within = [];
            $invalid = 0;
            $duplicates = 0;
            for ($row = 13; $row <= $last; $row++) {
                $item = trim((string) $sheet->getCell('A'.$row)->getFormattedValue());
                if (!ctype_digit($item)) continue;
                $name = trim((string) $sheet->getCell('D'.$row)->getFormattedValue());
                if (!$name) { $invalid++; continue; }
                $rawCode = trim((string) $sheet->getCell('B'.$row)->getFormattedValue());
                $code = $rawCode;
                // Los códigos patrimoniales pueden contener letras, guiones y
                // otros identificadores institucionales; solo se genera uno
                // cuando la celda viene realmente vacía.
                if ($code === '') {
                    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT', $office) ?: $office;
                    $safe = strtoupper(substr((string) preg_replace('/[^A-Za-z0-9]+/', '-', $ascii), 0, 28));
                    $code = 'SIN-CODIGO-'.$safe.'-'.$row;
                }
                $duplicate = isset($known[$code]) || isset($within[$code]);
                $within[$code] = true;
                if ($duplicate) $duplicates++;
                $preview[] = [
                    'row' => $row, 'code' => $code, 'original_code' => $rawCode,
                    'internal_code' => trim((string) $sheet->getCell('C'.$row)->getFormattedValue()),
                    'name' => $name, 'brand' => trim((string) $sheet->getCell('E'.$row)->getFormattedValue()),
                    'model' => trim((string) $sheet->getCell('F'.$row)->getFormattedValue()),
                    'type' => trim((string) $sheet->getCell('G'.$row)->getFormattedValue()),
                    'color' => trim((string) $sheet->getCell('H'.$row)->getFormattedValue()),
                    'serial' => trim((string) $sheet->getCell('I'.$row)->getFormattedValue()),
                    'dimensions' => trim((string) $sheet->getCell('J'.$row)->getFormattedValue()),
                    'processor' => trim((string) $sheet->getCell('K'.$row)->getFormattedValue()),
                    'ram' => trim((string) $sheet->getCell('L'.$row)->getFormattedValue()),
                    'situation' => trim((string) $sheet->getCell('M'.$row)->getFormattedValue()),
                    'state' => trim((string) $sheet->getCell('N'.$row)->getFormattedValue()),
                    'obs' => trim((string) $sheet->getCell('O'.$row)->getFormattedValue()),
                    'duplicate' => $duplicate,
                ];
            }
            $token = bin2hex(random_bytes(24));
            $request->session()->put('xlsx_preview.'.$token, [
                'office' => $office, 'organ' => $organ, 'responsible' => $responsible,
                'address' => $address, 'rows' => $preview, 'source' => $file->getClientOriginalName(),
            ]);
            return response()->json([
                'token' => $token, 'office' => $office, 'total' => count($preview),
                'duplicates' => $duplicates, 'invalid' => $invalid, 'preview' => array_slice($preview, 0, 50),
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return response()->json(['error' => 'No se pudo leer la ficha. Verifica que sea un archivo Excel .xlsx válido.'], 422);
        }
    }
    public function confirm(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Acceso solo para administradores');
        $data = $request->validate(['token' => ['required', 'string', 'size:48']]);
        $batch = $request->session()->get('xlsx_preview.'.$data['token']);
        if (!$batch) return response()->json(['error' => 'La vista previa expiró; vuelve a cargar el archivo'], 422);
        $imported = 0;
        $rejected = 0;
        DB::transaction(function () use ($request, $batch, &$imported, &$rejected): void {
            DB::table('oficinas')->updateOrInsert(['name' => $batch['office']], [
                'organ' => $batch['organ'], 'location' => $batch['office'], 'address' => $batch['address'], 'manager' => $batch['responsible'],
            ]);
            $officeId = DB::table('oficinas')->where('name', $batch['office'])->value('id');
            if ($batch['responsible']) DB::table('responsables')->insertOrIgnore([
                'full_name' => $batch['responsible'], 'office_id' => $officeId, 'dni' => '', 'email' => '', 'phone' => '', 'active' => 1, 'created_at' => now(),
            ]);
            foreach ($batch['rows'] as $row) {
                if ($row['duplicate']) { $rejected++; continue; }
                $rawState = strtoupper($row['state']);
                $state = in_array($rawState, ['BUENO', 'B', 'NUEVO', 'N'], true) ? 'Bueno' : (in_array($rawState, ['MALO', 'M', 'RAEE', 'CHATARRA'], true) ? 'Malo' : 'Regular');
                $inserted = DB::table('bienes')->insertOrIgnore([
                    'code' => $row['code'], 'internal_code' => $row['internal_code'], 'name' => $row['name'],
                    'office' => $batch['office'], 'responsible' => $batch['responsible'], 'organ' => $batch['organ'],
                    'location' => $batch['office'], 'address' => $batch['address'], 'brand' => $row['brand'],
                    'model' => $row['model'], 'type' => $row['type'], 'color' => $row['color'], 'serial' => $row['serial'],
                    'dimensions' => $row['dimensions'], 'processor' => $row['processor'], 'ram' => $row['ram'],
                    'situation' => $row['situation'], 'state' => $state, 'obs' => $row['obs'], 'assigned_on' => null,
                    'active' => 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $inserted ? $imported++ : $rejected++;
            }
            ActivityLogger::record('Importación Excel', 'inventario', null, null, [
                'source' => $batch['source'], 'imported' => $imported, 'rejected' => $rejected,
            ]);
        });
        $request->session()->forget('xlsx_preview.'.$data['token']);
        return response()->json(['ok' => true, 'imported' => $imported, 'rejected' => $rejected]);
    }
}
