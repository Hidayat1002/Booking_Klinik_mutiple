{{-- Daftar kartu booking dengan "entri per halaman" + pencarian (di browser).
     Pakai: @include('admin._table', ['items' => $koleksi, 'empty' => 'Teks kosong', 'showDate' => true|false]) --}}
@php $showDate = $showDate ?? true; $perPage = $perPage ?? 10; @endphp
<div data-dt>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-sm text-mute">
        <label class="flex items-center gap-2">
            <select data-dt-size class="input !w-auto">
                @foreach([10, 25, 50, 100] as $n)<option value="{{ $n }}" @selected($n === $perPage)>{{ $n }}</option>@endforeach
            </select>
            entri per halaman
        </label>
        <input type="search" data-dt-search placeholder="Saring di daftar ini…" class="input !w-64" aria-label="Cari">
    </div>
    <div class="space-y-3">
        @forelse($items as $b) @include('admin._row') @empty
        <p data-dt-empty class="card text-center text-sm text-mute">{{ $empty ?? 'Tidak ada data.' }}</p>
        @endforelse
        <p data-dt-nomatch class="card hidden text-center text-sm text-mute">Tidak ada data yang cocok dengan pencarian.</p>
    </div>
    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-[13.5px] text-mute">
        <span data-dt-info></span>
        <div class="flex gap-2">
            <button type="button" data-dt-prev class="b-plain !h-9 !text-[13px] disabled:opacity-40">‹ Sebelumnya</button>
            <button type="button" data-dt-next class="b-plain !h-9 !text-[13px] disabled:opacity-40">Berikutnya ›</button>
        </div>
    </div>
</div>
@once
<script>
document.addEventListener('DOMContentLoaded', function () {
document.querySelectorAll('[data-dt]').forEach(function (box) {
    var rows = Array.from(box.querySelectorAll('[data-dt-row]'));
    var nomatch = box.querySelector('[data-dt-nomatch]'), size = box.querySelector('[data-dt-size]'), q = box.querySelector('[data-dt-search]');
    var info = box.querySelector('[data-dt-info]'), prev = box.querySelector('[data-dt-prev]'), next = box.querySelector('[data-dt-next]');
    var page = 0;
    function draw() {
        var term = q.value.trim().toLowerCase(), n = parseInt(size.value, 10);
        var hit = rows.filter(function (r) { return !term || r.textContent.toLowerCase().indexOf(term) > -1; });
        var pages = Math.max(1, Math.ceil(hit.length / n)); page = Math.min(page, pages - 1);
        rows.forEach(function (r) { r.classList.add('hidden'); });
        hit.slice(page * n, page * n + n).forEach(function (r) { r.classList.remove('hidden'); });
        if (nomatch) nomatch.classList.toggle('hidden', !(rows.length && !hit.length));
        info.textContent = hit.length ? 'Menampilkan ' + (page * n + 1) + '–' + Math.min(hit.length, page * n + n) + ' dari ' + hit.length + ' data' : (rows.length ? '0 data' : '');
        prev.disabled = page === 0; next.disabled = page >= pages - 1;
    }
    size.addEventListener('change', function () { page = 0; draw(); });
    q.addEventListener('input', function () { page = 0; draw(); });
    prev.addEventListener('click', function () { page--; draw(); });
    next.addEventListener('click', function () { page++; draw(); });
    draw();
});
});
</script>
@endonce
