<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class OfficeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Acceso solo para administradores');
        return response()->json(['offices' => DB::table('oficinas')->orderBy('name')->get()]);
    }
    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Acceso solo para administradores');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'], 'organ' => ['nullable', 'string', 'max:180'],
            'location' => ['nullable', 'string', 'max:180'], 'address' => ['nullable', 'string', 'max:180'],
            'manager' => ['nullable', 'string', 'max:180'], 'dni' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'], 'phone' => ['nullable', 'string', 'max:30'],
        ], ['name.required' => 'El nombre de oficina es obligatorio', 'email.email' => 'El correo de la oficina no es válido']);
        $keys = ['name', 'organ', 'location', 'address', 'manager', 'dni', 'email', 'phone'];
        $values = [];
        foreach ($keys as $key) $values[$key] = trim((string) ($data[$key] ?? ''));
        $id = (int) $request->input('id', 0);
        try {
            if ($id) {
                $before = DB::table('oficinas')->where('id', $id)->first();
                abort_if(!$before, 404, 'Oficina no encontrada');
                DB::table('oficinas')->where('id', $id)->update($values);
            } else {
                $before = null;
                $id = DB::table('oficinas')->insertGetId($values + ['active' => 1, 'created_at' => now()]);
            }
        } catch (\Illuminate\Database\QueryException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062) return response()->json(['error' => 'Ya existe una oficina con ese nombre'], 409);
            throw $exception;
        }
        ActivityLogger::record($before ? 'Edición' : 'Creación', 'oficina', $id, $before ? (array) $before : null, $values);
        return response()->json(['ok' => true]);
    }
    public function toggle(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Acceso solo para administradores');
        $data = $request->validate(['id' => ['required', 'integer', 'exists:oficinas,id']]);
        DB::table('oficinas')->where('id', $data['id'])->update(['active' => DB::raw('IF(active=1,0,1)')]);
        ActivityLogger::record('Cambio de estado', 'oficina', (int) $data['id']);
        return response()->json(['ok' => true]);
    }
}
