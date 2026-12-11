<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Log};

/** Keluar dari mode "Super Admin sebagai owner klinik" (dimulai di AuthController::login). */
class ImpersonationController extends Controller
{
    public function stop(Request $r)
    {
        $user = $r->user();
        $data = $r->session()->get('impersonation');
        // Hanya sah bila akun yang sedang dipakai memang akun yang "dimasuki"
        abort_unless($user && $data && (int) $data['as'] === (int) $user->id, 403);

        $r->session()->forget('impersonation');
        $admin = User::withoutGlobalScopes()->where('role', 'superadmin')->whereNull('deleted_at')->find($data['by']);

        if (! $admin) {
            $r->session()->invalidate();

            return redirect()->route('platform.login');
        }

        // Login langsung (bukan logout): token "ingat saya" milik akun klinik tidak diubah
        Auth::login($admin);
        Log::notice('Super Admin kembali ke platform', ['by' => $admin->id, 'as' => $user->id]);

        return redirect()->route('platform.clinics.open', $user->clinic_id);
    }
}
