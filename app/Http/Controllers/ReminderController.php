<?php

namespace App\Http\Controllers;

use App\Models\{Booking, NotificationLog, ReminderLog, ReminderRule, Service};
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    public function index()
    {
        return view('admin.reminders.index', [
            'rules'      => ReminderRule::with('service')->orderByDesc('is_active')->orderByDesc('days_before')->orderBy('send_time')->get(),
            'logs'       => ReminderLog::with(['booking.user', 'booking.service', 'rule'])->latest()->limit(15)->get(),
            'sent7'      => ReminderLog::where('status', 'sent')->where('created_at', '>=', now()->subDays(7))->count(),
            'failed7'    => ReminderLog::where('status', 'failed')->where('created_at', '>=', now()->subDays(7))->count(),
            'waEnabled'  => (bool) config('services.fonnte.enabled'),

            // Notifikasi WhatsApp yang masih gagal (percobaan terakhir gagal) + tombol kirim ulang
            'failures'   => NotificationLog::outstandingFailures(),

            // === TAMBAHAN BARU: Booking yang sudah dikonfirmasi & akan datang ===
            'confirmedBookings' => Booking::with(['user', 'service', 'practitioner', 'notificationLogs'])
                ->where('status', 'confirmed')
                ->whereDate('booking_date', '>=', today())
                ->orderBy('booking_date')
                ->orderBy('booking_time')
                ->get(),
        ]);
    }

    public function create()
    {
        return view('admin.reminders.form', $this->formData(null));
    }

    public function store(Request $r)
    {
        $rule = ReminderRule::create($this->validated($r));
        return redirect()->route('admin.reminders.index')->with('ok', "Aturan \"{$rule->name}\" dibuat.");
    }

    public function edit(ReminderRule $rule)
    {
        return view('admin.reminders.form', $this->formData($rule));
    }

    public function update(Request $r, ReminderRule $rule)
    {
        $rule->update($this->validated($r));
        return redirect()->route('admin.reminders.index')->with('ok', "Aturan \"{$rule->name}\" diperbarui.");
    }

    public function toggle(ReminderRule $rule)
    {
        $rule->update(['is_active' => ! $rule->is_active]);
        return back()->with('ok', "Aturan \"{$rule->name}\" " . ($rule->is_active ? 'diaktifkan.' : 'dijeda.'));
    }

    public function destroy(ReminderRule $rule)
    {
        $rule->delete();
        return back()->with('ok', "Aturan \"{$rule->name}\" dihapus.");
    }

    private function formData(?ReminderRule $rule): array
    {
        return [
            'rule'         => $rule,
            'services'     => Service::orderBy('name')->get(['id', 'name']),
            'placeholders' => ReminderRule::PLACEHOLDERS,
            'defaultText'  => $this->defaultText(),
        ];
    }

    private function defaultText(): string
    {
        return "Halo {nama} 👋\n\nPengingat jadwal kunjungan Bunda di {klinik} {hari}:\n\n📅 Tanggal   : {tanggal}\n🕘 Jam       : {jam} WIB\n👩‍⚕️ Bidan     : {bidan}\n🩺 Konsultasi: {layanan}\n🔖 Kode      : {kode}\n\nMohon hadir 10 menit lebih awal. Jika berhalangan, ubah/batalkan jadwal lewat aplikasi.";
    }

    private function validated(Request $r): array
    {
        $d = $r->validate([
            'name'        => 'required|string|max:100',
            'days_before' => 'required|integer|between:0,30',
            'send_time'   => 'required|date_format:H:i',
            'service_id'  => ['nullable', \Illuminate\Validation\Rule::exists('services', 'id')->where('clinic_id', \App\Support\Tenant::id())],
            'is_active'   => 'nullable|boolean',
            'message'     => ['required', 'string', 'max:1000', function ($attr, $value, $fail) {
                preg_match_all('/\{([^{}]*)\}/', $value, $m);
                $bad = array_diff(array_unique($m[1]), array_keys(ReminderRule::PLACEHOLDERS));
                if ($bad) $fail('Placeholder tidak dikenal: {' . implode('}, {', $bad) . '}. Pakai tombol placeholder di bawah kotak pesan.');
            }],
        ], [
            'days_before.between' => 'H-berapa harus antara 0 (hari kunjungan) dan 30.',
            'send_time.date_format' => 'Format jam harus JJ:MM.',
        ]);
        $d['is_active'] = $r->boolean('is_active');

        return $d;
    }
}
