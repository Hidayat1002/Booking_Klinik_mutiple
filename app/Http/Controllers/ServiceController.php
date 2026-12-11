<?php

namespace App\Http\Controllers;

use App\Models\{Booking, Service};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Data Layanan: dikelola petugas & admin. Layanan nonaktif tidak muncul di pilihan pasien. */
class ServiceController extends Controller
{
    public function index(Request $r)
    {
        $tab = $r->query('tab') === 'trashed' ? 'trashed' : 'active';
        $q = Service::query()->withCount('bookings');
        if ($tab === 'trashed') $q->onlyTrashed();
        if ($r->filled('q')) $q->where('name', 'like', '%' . $r->q . '%');

        return view('admin.services.index', [
            'services'     => $q->orderByDesc('is_active')->orderBy('name')->get(),
            'tab'          => $tab,
            'trashedCount' => Service::onlyTrashed()->count(),
        ]);
    }

    public function create()
    {
        return view('admin.services.form', ['service' => null]);
    }

    public function store(Request $r)
    {
        $s = Service::create($this->validated($r));

        return redirect()->route('admin.services.index')->with('ok', "“{$s->name}” ditambahkan.");
    }

    public function edit(Service $service)
    {
        return view('admin.services.form', ['service' => $service]);
    }

    public function update(Request $r, Service $service)
    {
        $service->update($this->validated($r, $service));

        return redirect()->route('admin.services.index')->with('ok', "“{$service->name}” diperbarui.");
    }

    /** Aktif/nonaktif cepat dari daftar. Booking yang sudah ada tidak terpengaruh. */
    public function toggle(Service $service)
    {
        $service->update(['is_active' => ! $service->is_active]);

        return back()->with('ok', "“{$service->name}” " . ($service->is_active ? 'diaktifkan.' : 'dinonaktifkan (tidak muncul untuk pasien).'));
    }

    public function destroy(Service $service)
    {
        $active = Booking::where('service_id', $service->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('booking_date', '>=', today())->count();

        if ($active > 0) {
            return back()->withErrors(['service' => "“{$service->name}” masih punya {$active} booking aktif. Nonaktifkan saja, atau selesaikan booking itu dulu."]);
        }

        $service->delete(); // soft delete: riwayat booking lama tetap menampilkan nama layanan

        return back()->with('ok', "“{$service->name}” dihapus. Bisa dipulihkan dari tab Dihapus.");
    }

    public function restore(int $id)
    {
        $service = Service::onlyTrashed()->findOrFail($id);
        $service->restore();

        return redirect()->route('admin.services.index')->with('ok', "“{$service->name}” dipulihkan.");
    }

    private function validated(Request $r, ?Service $service = null): array
    {
        $r->merge(['price' => preg_replace('/\D/', '', (string) $r->input('price', ''))]); // "75.000" -> 75000

        $d = $r->validate([
            'name'             => ['required', 'string', 'max:100', Rule::unique('services', 'name')->where('clinic_id', \App\Support\Tenant::id())->whereNull('deleted_at')->ignore($service?->id)],
            'description'      => 'nullable|string|max:255',
            'price'            => 'required|integer|min:0|max:100000000',
            'duration_minutes' => 'required|integer|between:5,480',
            'is_active'        => 'nullable|boolean',
        ], [
            'name.unique'            => 'Nama layanan sudah ada.',
            'price.required'         => 'Harga wajib diisi (isi 0 jika gratis).',
            'duration_minutes.between' => 'Durasi harus antara 5 dan 480 menit.',
        ]);
        $d['is_active'] = $r->boolean('is_active');

        return $d;
    }
}
