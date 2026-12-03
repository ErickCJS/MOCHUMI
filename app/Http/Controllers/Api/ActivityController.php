<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ActivityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Acceso solo para administradores');
        $events = DB::table('activity_log as l')->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->select('l.*', 'u.full_name as actor')->orderByDesc('l.id')->limit(500)->get();
        return response()->json(['events' => $events]);
    }
}
