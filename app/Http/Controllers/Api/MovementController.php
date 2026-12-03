<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MovementController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Acceso solo para administradores');

        $data = $request->validate([
            'asset_id' => ['required', 'integer'],
            'movement_type' => ['required', Rule::in(['Asignación', 'Devolución'])],
            'movement_date' => ['nullable', 'date'],
            'return_state' => ['nullable', Rule::in(['Bueno', 'Regular', 'Malo'])],
        ]);

        $type = $data['movement_type'];
        $recipient = trim((string) $request->input('recipient', ''));
        $office = trim((string) $request->input('office', ''));
        $organ = trim((string) $request->input('organ', ''));
        $location = trim((string) $request->input('location', ''));
        $address = trim((string) $request->input('address', ''));
        $returnState = (string) ($data['return_state'] ?? '');
        $receivedBy = trim((string) $request->input('received_by', ''));

        if ($type === 'Asignación' && (!$recipient || !$office)) {
            return response()->json(['error' => 'Completa responsable y órgano o unidad orgánica'], 422);
        }

        if ($type === 'Devolución' && !$receivedBy) {
            return response()->json(['error' => 'Indica quién recibe el bien'], 422);
        }

        if ($type === 'Devolución' && !in_array($returnState, ['Bueno', 'Regular', 'Malo'], true)) {
            return response()->json(['error' => 'Indica el estado del bien devuelto'], 422);
        }

        DB::transaction(function () use (
            $request, $data, $type, $recipient, $office, $organ, $location,
            $address, $returnState, $receivedBy
        ): void {
            // Serializa las operaciones sobre el mismo bien para evitar dos
            // asignaciones/devoluciones simultáneas con estados contradictorios.
            $asset = DB::table('bienes')
                ->where('id', $data['asset_id'])
                ->where('active', 1)
                ->lockForUpdate()
                ->first();

            abort_if(!$asset, 404, 'Bien no encontrado');

            if ($type === 'Asignación' && $asset->situation === 'U') {
                abort(409, 'El bien ya se encuentra asignado. Registra primero su devolución.');
            }

            if ($type === 'Devolución' && $asset->situation !== 'U') {
                abort(409, 'El bien no tiene una asignación activa para devolver.');
            }

            $movementDate = $data['movement_date'] ?? today()->toDateString();
            $after = $type === 'Asignación'
                ? [
                    'responsible' => $recipient, 'office' => $office, 'organ' => $organ,
                    'location' => $location, 'address' => $address, 'situation' => 'U',
                ]
                : [
                    'responsible' => '', 'office' => '', 'organ' => '', 'location' => '',
                    'address' => '', 'situation' => 'D', 'state' => $returnState,
                ];

            DB::table('movimientos_bienes')->insert([
                'asset_id' => $asset->id,
                'movement_type' => $type,
                'recipient' => $recipient,
                'office' => $office,
                'organ' => $organ,
                'location' => $location,
                'address' => $address,
                'movement_date' => $movementDate,
                'notes' => trim((string) $request->input('notes', '')),
                'return_state' => $returnState,
                'received_by' => $receivedBy,
                'before_data' => json_encode((array) $asset, JSON_UNESCAPED_UNICODE),
                'after_data' => json_encode($after, JSON_UNESCAPED_UNICODE),
                'created_by' => $request->user()->id,
                'created_at' => now(),
            ]);

            if ($type === 'Asignación') {
                DB::table('bienes')->where('id', $asset->id)->update([
                    'responsible' => $recipient,
                    'office' => $office,
                    'organ' => $organ,
                    'location' => $location,
                    'address' => $address,
                    'assigned_on' => $movementDate,
                    'situation' => 'U',
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('bienes')->where('id', $asset->id)->update([
                    'responsible' => '',
                    'office' => '',
                    'organ' => '',
                    'location' => '',
                    'address' => '',
                    'assigned_on' => null,
                    'situation' => 'D',
                    'state' => $returnState,
                    'updated_at' => now(),
                ]);
            }

            ActivityLogger::record($type, 'bien', (int) $asset->id, (array) $asset, $after);
        });

        return response()->json(['ok' => true]);
    }
}
