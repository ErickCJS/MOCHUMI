<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class AssetController extends Controller
{
    private function admin(Request $request): bool { return $request->user()?->role === 'admin'; }
    public function index(Request $request): JsonResponse
    {
        $query = DB::table('bienes')->where('active', 1)->orderByDesc('id');
        if (!$this->admin($request)) {
            $office = $request->user()->office?->name ?? '';
            $query->where('office', $office);
        }
        return response()->json(['assets' => $query->get()]);
    }
    public function table(Request $request): JsonResponse
    {
        $base = DB::table('bienes')->where('active', 1);
        if (!$this->admin($request)) {
            $office = $request->user()->office?->name ?? '';
            $base->where('office', $office);
        }

        // recordsTotal respeta el ámbito del usuario, pero no los filtros
        // de búsqueda que DataTables aplica en cada página.
        $recordsTotal = (clone $base)->count();
        $query = clone $base;

        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                foreach (['code', 'internal_code', 'name', 'brand', 'model', 'office', 'responsible', 'organ', 'location', 'serial', 'processor', 'ram', 'state'] as $column) {
                    $builder->orWhere($column, 'like', '%'.$search.'%');
                }
                $builder->orWhereRaw("CASE situation WHEN 'U' THEN 'En uso' WHEN 'D' THEN 'Devuelto' ELSE 'En almacén' END LIKE ?", ['%'.$search.'%']);
            });
        }

        foreach (['office', 'brand', 'state'] as $filter) {
            $value = trim((string) $request->query($filter, ''));
            if ($value !== '') {
                $query->where($filter, $value);
            }
        }

        $situation = (string) $request->query('situation', '');
        if ($situation === '-') {
            $query->where(function ($builder): void {
                $builder->whereNull('situation')->orWhere('situation', '');
            });
        } elseif (in_array($situation, ['U', 'D'], true)) {
            $query->where('situation', $situation);
        }

        $recordsFiltered = (clone $query)->count();
        $orderColumns = [0 => 'id', 1 => 'code', 2 => 'name', 3 => 'office', 4 => 'state', 5 => 'situation', 6 => 'location'];
        $orderIndex = (int) $request->input('order.0.column', 0);
        $orderColumn = $orderColumns[$orderIndex] ?? 'id';
        $direction = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        $length = $length < 1 ? 10 : min($length, 100);

        $data = $query->orderBy($orderColumn, $direction)
            ->orderBy('id')
            ->offset($start)
            ->limit($length)
            ->get();

        return response()->json([
            'draw' => max(0, (int) $request->input('draw', 0)),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $assetId = (int) $request->query('id', 0);
        $query = DB::table('movimientos_bienes as m')->leftJoin('usuarios as u', 'u.id', '=', 'm.created_by')
            ->where('m.asset_id', $assetId)->select('m.*', 'u.full_name as recorded_by');
        if (!$this->admin($request)) {
            $office = $request->user()->office?->name ?? '';
            $query->join('bienes as a', 'a.id', '=', 'm.asset_id')->where('a.office', $office);
        }
        return response()->json(['movements' => $query->orderByDesc('m.movement_date')->orderByDesc('m.id')->get()]);
    }
    public function store(Request $request): JsonResponse
    {
        abort_unless($this->admin($request), 403, 'Acceso solo para administradores');
        $request->validate([
            'code' => ['required', 'string', 'max:80'], 'name' => ['required', 'string', 'max:200'],
            'state' => ['required', Rule::in(['Bueno', 'Regular', 'Malo'])],
        ], ['code.required' => 'Código patrimonial y denominación son obligatorios', 'name.required' => 'Código patrimonial y denominación son obligatorios']);
        $keys = ['code', 'internal_code', 'name', 'office', 'responsible', 'organ', 'location', 'address', 'brand', 'model', 'type', 'color', 'serial', 'dimensions', 'processor', 'ram', 'situation', 'state', 'obs'];
        $values = [];
        foreach ($keys as $key) $values[$key] = trim((string) $request->input($key, ''));
        $id = (int) $request->input('id', 0);
        try {
            if ($id) {
                $before = DB::table('bienes')->where('id', $id)->where('active', 1)->first();
                abort_if(!$before, 404, 'Bien no encontrado');
                DB::table('bienes')->where('id', $id)->update($values + ['updated_at' => now()]);
                $action = 'Edición';
            } else {
                $id = DB::table('bienes')->insertGetId($values + ['assigned_on' => null, 'active' => 1, 'created_at' => now(), 'updated_at' => now()]);
                $before = null;
                $action = 'Creación';
            }
        } catch (\Illuminate\Database\QueryException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062) return response()->json(['error' => 'Ese código patrimonial ya está registrado'], 409);
            throw $exception;
        }
        ActivityLogger::record($action, 'bien', $id, $before ? (array) $before : null, $values);
        return response()->json(['ok' => true]);
    }
    public function destroy(Request $request): JsonResponse
    {
        abort_unless($this->admin($request), 403, 'Acceso solo para administradores');
        $id = (int) $request->input('id', 0);
        $before = DB::table('bienes')->where('id', $id)->where('active', 1)->first();
        abort_if(!$before, 404, 'Bien no encontrado');
        DB::table('bienes')->where('id', $id)->update(['active' => 0, 'updated_at' => now()]);
        ActivityLogger::record('Eliminación lógica', 'bien', $id, (array) $before, null);
        return response()->json(['ok' => true]);
    }
}
