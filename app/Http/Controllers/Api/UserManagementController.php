<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
class UserManagementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Acceso solo para administradores');
        $users = DB::table('usuarios as u')->leftJoin('oficinas as o', 'o.id', '=', 'u.office_id')
            ->orderBy('u.id')->get(['u.id', 'u.username', 'u.full_name', 'u.dni', 'u.email', 'u.office_id', 'u.role', 'u.active', 'u.created_at', 'o.name as office_name']);
        return response()->json(['users' => $users]);
    }
    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Acceso solo para administradores');
        $id = (int) $request->input('id', 0);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'regex:/^[a-z0-9._-]{3,60}$/', Rule::unique('usuarios', 'username')->ignore($id ?: null)],
            'dni' => ['nullable', 'regex:/^\d{8}$/'], 'email' => ['nullable', 'email', 'max:150'],
            'office_id' => ['nullable', 'integer', 'exists:oficinas,id'], 'role' => ['required', Rule::in(['admin', 'usuario'])],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8'],
        ], [
            'full_name.required' => 'Nombre y usuario válido son obligatorios',
            'username.regex' => 'Nombre y usuario válido son obligatorios',
            'username.unique' => 'Ese nombre de usuario ya está registrado',
            'dni.regex' => 'El DNI debe tener 8 dígitos', 'email.email' => 'Correo no válido',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres',
        ]);
        if ($id && $id === (int) $request->user()->id && $data['role'] !== 'admin') return response()->json(['error' => 'No puedes quitarte tu propio perfil de administrador'], 422);
        $values = [
            'username' => strtolower(trim($data['username'])), 'full_name' => trim($data['full_name']),
            'dni' => trim((string) ($data['dni'] ?? '')), 'email' => trim((string) ($data['email'] ?? '')),
            'office_id' => $data['office_id'] ?: null, 'role' => $data['role'],
        ];
        if ($id) {
            $before = DB::table('usuarios')->where('id', $id)->first();
            abort_if(!$before, 404, 'Usuario no encontrado');
            if (!empty($data['password'])) $values['password_hash'] = Hash::make($data['password']);
            DB::table('usuarios')->where('id', $id)->update($values);
            $action = 'Edición';
        } else {
            $values['password_hash'] = Hash::make($data['password']);
            $values['active'] = true;
            $values['created_at'] = now();
            $id = DB::table('usuarios')->insertGetId($values);
            $before = null;
            $action = 'Creación';
        }
        ActivityLogger::record($action, 'usuario', $id, $before ? (array) $before : null, $values);
        return response()->json(['ok' => true]);
    }
    public function toggle(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Acceso solo para administradores');
        $data = $request->validate(['id' => ['required', 'integer', 'exists:usuarios,id']]);
        $id = (int) $data['id'];
        if ($id === (int) $request->user()->id) return response()->json(['error' => 'No puedes desactivar tu propia cuenta'], 422);
        $before = DB::table('usuarios')->where('id', $id)->value('active');
        DB::table('usuarios')->where('id', $id)->update(['active' => DB::raw('IF(active=1,0,1)')]);
        ActivityLogger::record('Cambio de estado', 'usuario', $id, ['active' => $before]);
        return response()->json(['ok' => true]);
    }
}
