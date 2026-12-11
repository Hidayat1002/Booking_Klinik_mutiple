<!doctype html>
<html lang="id">

<body style="margin:0;background:#fff7f8;font-family:Arial,sans-serif;color:#262626">
    <div style="max-width:520px;margin:0 auto;padding:24px">
        <h2 style="color:#d2517a;margin:0 0 12px">{{ config('clinic.name') }}</h2>
        <p style="font-size:14px">Halo {{ $b->user->name }},</p>

        @if($kind === 'reminder')
        <p style="font-size:14px">Pengingat: Anda punya jadwal kunjungan di klinik kami.</p>
        @elseif($kind === 'rescheduled')
        <p style="font-size:14px">Jadwal kunjungan Anda <b>diubah oleh klinik</b>. Ini jadwal terbaru Anda:</p>
        @if($b->previous_schedule)
        <p style="font-size:13px;color:#737373">Jadwal lama: <s>{{ $b->previous_schedule }}</s></p>
        @endif
        @elseif($kind === 'confirmed')
        <p style="font-size:14px">Kabar baik! Booking Anda sudah <b>dikonfirmasi</b>. Jadwal konsultasi Anda:</p>
        @else
        <p style="font-size:14px">Booking Anda berhasil kami terima. Status saat ini: <b>{{ $b->status_label }}</b>. Kami akan mengabari Anda setelah dikonfirmasi petugas.</p>
        @endif

        <table style="width:100%;background:#ffffff;border-radius:8px;font-size:14px;border-collapse:collapse">
            @foreach([
            ['Konsultasi', $b->service->name],
            ['Hari / tanggal', $b->booking_date->translatedFormat('l, j F Y')],
            ['Jam', $b->time_short . ' WIB'],
            ['Bidan', $b->practitioner->title . ' ' . $b->practitioner->name],
            ['Kode booking', $b->code],
            ] as [$k, $v])
            <tr>
                <td style="padding:8px 12px;color:#737373">{{ $k }}</td>
                <td style="padding:8px 12px;text-align:right"><b>{{ $v }}</b></td>
            </tr>
            @endforeach
        </table>

        @if($kind === 'rescheduled' && $b->note)
        <p style="font-size:14px;background:#fffbeb;padding:10px 12px;border-radius:8px"><b>Catatan dari klinik:</b><br>{{ $b->note }}</p>
        @endif

        <p style="font-size:12px;color:#737373">Perubahan atau pembatalan jadwal paling lambat H-1 melalui menu Jadwal Bunda.</p>
    </div>
</body>

</html>