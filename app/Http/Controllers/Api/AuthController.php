<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Office;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
class AuthController extends Controller
{
    private function userPayload(User $user): array
    {
        $user->loadMissing('office');
        return [
            'id' => (int) $user->id, 'name' => $user->full_name, 'username' => $user->username,
            'role' => $user->role, 'office_id' => $user->office_id ? (int) $user->office_id : null,
            'office' => $user->office?->name ?? '', 'dni' => $user->dni, 'email' => $user->email,
        ];
    }
    public function me(): JsonResponse
    {
        return response()->json(['user' => Auth::user() ? $this->userPayload(Auth::user()) : null, 'csrf' => csrf_token()]);
    }
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['username' => ['required', 'string', 'max:60'], 'password' => ['required', 'string']]);
        $user = User::query()->where('username', trim($data['username']))->where('active', true)->first();
        if (!$user || !Hash::check($data['password'], $user->password_hash)) return response()->json(['error' => 'Usuario o contraseña incorrectos'], 401);
        Auth::login($user);
        $request->session()->regenerate();
        return response()->json(['user' => $this->userPayload($user), 'csrf' => csrf_token()]);
    }
    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->json(['ok' => true]);
    }
    public function publicOffices(): JsonResponse
    {
        return response()->json(['offices' => Office::query()->where('active', true)->orderBy('name')->get(['id', 'name'])]);
    }
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'],
            'dni' => ['required', 'regex:/^\d{8}$/'], 'email' => ['required', 'email', 'max:150'],
            'username' => ['required', 'regex:/^[a-z0-9._-]{3,60}$/', 'unique:usuarios,username'],
            'password' => ['required', 'string', 'min:8'], 'office_id' => ['required', 'integer', 'exists:oficinas,id'],
        ], ['username.unique' => 'Ese nombre de usuario ya está registrado', 'dni.regex' => 'El DNI debe tener 8 dígitos', 'password.min' => 'La contraseña debe tener al menos 8 caracteres']);
        User::create([
            'username' => strtolower(trim($data['username'])), 'full_name' => trim($data['first_name'].' '.$data['last_name']),
            'dni' => $data['dni'], 'email' => $data['email'], 'office_id' => $data['office_id'],
            'password_hash' => Hash::make($data['password']), 'role' => 'usuario', 'active' => false,
        ]);
        return response()->json(['ok' => true], 201);
    }
    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate(['old_password' => ['required', 'string'], 'new_password' => ['required', 'string', 'min:8']]);
        $user = $request->user();
        if (!Hash::check($data['old_password'], $user->password_hash)) return response()->json(['error' => 'La contraseña actual no coincide'], 422);
        $user->password_hash = Hash::make($data['new_password']);
        $user->save();
        return response()->json(['ok' => true]);
    }
}
