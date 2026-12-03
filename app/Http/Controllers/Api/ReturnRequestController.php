<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReturnRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = DB::table('solicitudes_devolucion as r')
            ->join('bienes as a', 'a.id', '=', 'r.asset_id')
            ->join('usuarios as u', 'u.id', '=', 'r.requested_by')
            ->select('r.*', 'a.code', 'a.name as asset_name', 'a.office', 'u.full_name as requester')
            ->orderByDesc('r.requested_at');

        if ($request->user()->role !== 'admin') {
            $query->where('r.requested_by', $request->user()->id);
        }

        return response()->json(['requests' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->user()->role === 'admin') {
            return response()->json(['error' => 'El administrador puede registrar una devolución directa'], 422);
        }

        $data = $request->validate([
            'asset_id' => ['required', 'integer'],
            'request_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $id = DB::transaction(function () use ($request, $data): int {
            $office = $request->user()->office?->name ?? '';

            // El bloqueo del bien evita que dos solicitudes simultáneas superen
            // la comprobación de solicitud pendiente.
            $asset = DB::table('bienes')
                ->where('id', $data['asset_id'])
                ->where('active', 1)
                ->where('office', $office)
                ->where('situation', 'U')
                ->lockForUpdate()
                ->first();

            if (!$asset) {
                abort(404, 'No se encontró una asignación activa en tu oficina');
            }

            $pending = DB::table('solicitudes_devolucion')
                ->where('asset_id', $asset->id)
                ->where('request_state', 'Pendiente')
                ->exists();

            if ($pending) {
                abort(409, 'Ya existe una solicitud pendiente para este bien');
            }

            $id = DB::table('solicitudes_devolucion')->insertGetId([
                'asset_id' => $asset->id,
                'requested_by' => $request->user()->id,
                'request_notes' => trim((string) ($data['request_notes'] ?? '')),
                'request_state' => 'Pendiente',
                'resolution_notes' => '',
                'requested_at' => now(),
            ]);

            ActivityLogger::record(
                'Solicitud de devolución',
                'bien',
                (int) $asset->id,
                null,
                ['request_notes' => $data['request_notes'] ?? '', 'request_id' => $id]
            );

            return (int) $id;
        });

        return response()->json(['ok' => true, 'id' => $id], 201);
    }

    public function close(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Acceso solo para administradores');

        $data = $request->validate([
            'id' => ['required', 'integer'],
            'decision' => ['required', Rule::in(['Aprobada', 'Rechazada'])],
            'return_state' => ['nullable', Rule::in(['Bueno', 'Regular', 'Malo'])],
            'received_by' => ['nullable', 'string', 'max:180'],
            'resolution_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $data): void {
            $return = DB::table('solicitudes_devolucion')
                ->where('id', $data['id'])
                ->where('request_state', 'Pendiente')
                ->lockForUpdate()
                ->first();

            if (!$return) {
                abort(409, 'La solicitud ya fue atendida');
            }

            if ($data['decision'] === 'Aprobada') {
                $state = $data['return_state'] ?? '';
                $received = trim((string) ($data['received_by'] ?? ''));

                if (!in_array($state, ['Bueno', 'Regular', 'Malo'], true) || !$received) {
                    abort(422, 'Indica estado de conservación y persona que recibe');
                }

                $asset = DB::table('bienes')
                    ->where('id', $return->asset_id)
                    ->lockForUpdate()
                    ->first();

                abort_if(!$asset, 404, 'El bien asociado a la solicitud ya no existe');

                if ($asset->situation !== 'U') {
                    abort(409, 'El bien ya no tiene una asignación activa. Actualiza la solicitud antes de aprobarla.');
                }

                $after = ['situation' => 'D', 'state' => $state];
                $notes = trim($return->request_notes.' '.($data['resolution_notes'] ?? ''));

                DB::table('movimientos_bienes')->insert([
                    'asset_id' => $asset->id,
                    'movement_type' => 'Devolución',
                    'recipient' => $asset->responsible,
                    'office' => $asset->office,
                    'location' => $asset->location,
                    'address' => $asset->address,
                    'movement_date' => today()->toDateString(),
                    'notes' => $notes,
                    'return_state' => $state,
                    'received_by' => $received,
                    'before_data' => json_encode((array) $asset, JSON_UNESCAPED_UNICODE),
                    'after_data' => json_encode($after, JSON_UNESCAPED_UNICODE),
                    'created_by' => $request->user()->id,
                    'created_at' => now(),
                ]);

                DB::table('bienes')->where('id', $asset->id)->update([
                    'responsible' => '',
                    'office' => '',
                    'organ' => '',
                    'location' => '',
                    'address' => '',
                    'assigned_on' => null,
                    'situation' => 'D',
                    'state' => $state,
                    'updated_at' => now(),
                ]);

                ActivityLogger::record('Devolución', 'bien', (int) $asset->id, (array) $asset, $after);
            }

            DB::table('solicitudes_devolucion')->where('id', $return->id)->update([
                'request_state' => $data['decision'],
                'closed_by' => $request->user()->id,
                'closed_at' => now(),
                'return_state' => $data['return_state'] ?? '',
                'received_by' => trim((string) ($data['received_by'] ?? '')),
                'resolution_notes' => trim((string) ($data['resolution_notes'] ?? '')),
            ]);

            ActivityLogger::record('Solicitud '.$data['decision'], 'solicitud_devolucion', (int) $return->id, null, $data);
        });

        return response()->json(['ok' => true]);
    }
}
