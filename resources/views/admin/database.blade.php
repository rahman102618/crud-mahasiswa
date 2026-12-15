@extends('layouts.admin')
@section('judul', 'Database')
@section('isi')
<style>
.db-kepala{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:18px}
.db-live{display:inline-flex;align-items:center;gap:8px;padding:7px 13px;border-radius:999px;background:#e7f3e4;color:#1d5c2e;font-weight:700;font-size:.84rem;border:1px solid #c8dcc3}
.db-live i{width:9px;height:9px;border-radius:50%;background:#2e9e4f;animation:dbdenyut 1.4s infinite}
.db-live.jeda{background:#f3ecd9;color:#7a5600;border-color:#e5d9ae}.db-live.jeda i{background:#c79a1b;animation:none}
@keyframes dbdenyut{0%,100%{opacity:1}50%{opacity:.25}}
.db-grid{display:grid;grid-template-columns:250px 1fr;gap:18px;align-items:start}
.db-kartu{background:#fff;border:1px solid var(--garis);border-radius:14px;overflow:hidden}
.db-kartu h2{font-size:.95rem;padding:15px 16px 11px}
.db-tabel-list{max-height:72vh;overflow:auto;padding:0 8px 10px}
.db-tabel-item{display:flex;align-items:center;gap:9px;width:100%;padding:9px 10px;border:0;border-radius:9px;background:none;cursor:pointer;text-align:left;font:inherit}
.db-tabel-item:hover{background:#f4f6f1}
.db-tabel-item.aktif{background:#1d5c2e;color:#fff}
.db-tabel-item .nm{font-family:var(--mono);font-size:.84rem;font-weight:600;flex:1;word-break:break-all}
.db-tabel-item .jml{font-family:var(--mono);font-size:.74rem;padding:2px 8px;border-radius:999px;background:#eef2ea;color:#41604a}
.db-tabel-item.aktif .jml{background:rgba(255,255,255,.2);color:#fff}
.db-bar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:14px 16px;border-bottom:1px solid var(--garis)}
.db-bar h2{padding:0;font-family:var(--mono)}
.db-cari{margin-left:auto;display:flex;align-items:center;gap:8px;border:1px solid var(--garis);border-radius:9px;padding:0 11px;height:37px;background:#fbfbf8}
.db-cari input{border:0;background:none;outline:0;font:inherit;font-size:.88rem;width:190px}
.db-struktur{display:flex;flex-wrap:wrap;gap:7px;padding:13px 16px;border-bottom:1px solid var(--garis);background:#fbfbf8}
.db-kolom{font-family:var(--mono);font-size:.74rem;padding:5px 9px;border-radius:8px;background:#fff;border:1px solid var(--garis)}
.db-kolom b{color:#1d5c2e}.db-kolom .pk{background:#1d5c2e;color:#fff;border-radius:4px;padding:1px 5px;font-size:.64rem}
.db-kolom .fk{background:#e7f3e4;color:#1d5c2e;border-radius:4px;padding:1px 5px;font-size:.64rem}
.db-kolom .tp{color:var(--abu)}
.db-scroll{overflow:auto;max-height:58vh}
.db-data{border-collapse:collapse;width:100%;font-size:.84rem}
.db-data th{position:sticky;top:0;background:#f4f6f1;text-align:left;padding:10px 12px;font-family:var(--mono);font-size:.74rem;white-space:nowrap;border-bottom:1px solid var(--garis)}
.db-data td{padding:9px 12px;border-bottom:1px solid #eef0e9;white-space:nowrap;max-width:300px;overflow:hidden;text-overflow:ellipsis}
.db-data tr:hover td{background:#fbfdf9}
.db-kosong{color:#b7beb2}.db-samar{color:#a8b3a4;letter-spacing:2px}
.db-kaki{display:flex;align-items:center;gap:10px;padding:13px 16px;flex-wrap:wrap}
.db-kaki .info{color:var(--abu);font-size:.84rem;margin-right:auto}
.db-hal{display:flex;gap:6px}.db-hal button{min-width:34px;height:34px;padding:0 10px;border-radius:8px;border:1px solid var(--garis);background:#fff;cursor:pointer;font:inherit;font-weight:600}
.db-hal button.aktif{background:#1d5c2e;color:#fff;border-color:#1d5c2e}
.db-hal button:disabled{opacity:.4;cursor:default}
@media(max-width:900px){.db-grid{grid-template-columns:1fr}.db-tabel-list{max-height:230px}.db-cari{margin-left:0;width:100%}.db-cari input{flex:1;width:auto}}
</style>

<div class="db-kepala">
    <div>
        <h1>Database</h1>
        <p class="redup">Isi database SQLite secara real-time, hanya baca. Kolom sensitif disamarkan.</p>
    </div>
    <div style="display:flex;gap:9px;align-items:center;flex-wrap:wrap">
        <span class="db-live" id="dbLive"><i></i><span id="dbLiveTeks">Live · memuat…</span></span>
        <button class="tbl tbl-garis" type="button" id="dbJeda">Jeda</button>
        <button class="tbl" type="button" id="dbSegarkan">Segarkan sekarang</button>
    </div>
</div>

<div class="db-grid">
    <section class="db-kartu">
        <h2>Tabel <span class="redup" id="dbTotalTabel"></span></h2>
        <div class="db-tabel-list" id="dbDaftar"></div>
    </section>

    <section class="db-kartu">
        <div class="db-bar">
            <h2 id="dbNama">—</h2>
            <span class="redup" id="dbRingkas"></span>
            <label class="db-cari">@ikon('cari')<input id="dbCari" type="search" placeholder="Cari di tabel ini…" autocomplete="off"></label>
        </div>
        <div class="db-struktur" id="dbStruktur"></div>
        <div class="db-scroll"><table class="db-data"><thead id="dbKepala"></thead><tbody id="dbIsi"></tbody></table></div>
        <div class="db-kaki">
            <span class="info" id="dbInfo"></span>
            <nav class="db-hal" id="dbHalaman" aria-label="Halaman data"></nav>
        </div>
    </section>
</div>

@push('skrip')
<script>
const keadaan = { tabel: null, halaman: 1, cari: '', jeda: false, timer: null };
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

async function muat() {
    const q = new URLSearchParams({ halaman: keadaan.halaman, cari: keadaan.cari });
    if (keadaan.tabel) q.set('tabel', keadaan.tabel);
    try {
        const r = await fetch('{{ route('admin.database.data') }}?' + q, { headers: { 'Accept': 'application/json' } });
        if (!r.ok) throw new Error(r.status);
        render(await r.json());
    } catch (e) {
        $('dbLiveTeks').textContent = 'Gagal memuat, mencoba lagi…';
    }
}

function render(d) {
    keadaan.tabel = d.pilih?.nama ?? keadaan.tabel;
    $('dbLiveTeks').textContent = (keadaan.jeda ? 'Jeda · terakhir ' : 'Live · diperbarui ') + d.waktu;
    $('dbTotalTabel').textContent = '(' + d.tabel.length + ')';
    $('dbDaftar').innerHTML = d.tabel.map(t =>
        `<button type="button" class="db-tabel-item ${t.nama === keadaan.tabel ? 'aktif' : ''}" data-tabel="${esc(t.nama)}">
            <span class="nm">${esc(t.nama)}</span><span class="jml">${t.baris} baris</span></button>`).join('');
    document.querySelectorAll('[data-tabel]').forEach(b => b.onclick = () => {
        keadaan.tabel = b.dataset.tabel; keadaan.halaman = 1; muat();
    });

    const p = d.pilih; if (!p) return;
    $('dbNama').textContent = p.nama;
    $('dbRingkas').textContent = p.kolom.length + ' kolom · ' + p.total + ' baris' + (keadaan.cari ? ' cocok' : '');
    $('dbStruktur').innerHTML = p.kolom.map(k =>
        `<span class="db-kolom"><b>${esc(k.nama)}</b> <span class="tp">${esc(k.tipe)}</span>
         ${k.pk ? '<span class="pk">PK</span>' : ''}${k.fk ? `<span class="fk">FK → ${esc(k.fk)}</span>` : ''}</span>`).join('');
    $('dbKepala').innerHTML = '<tr>' + p.kolom.map(k => `<th>${esc(k.nama)}</th>`).join('') + '</tr>';
    $('dbIsi').innerHTML = p.data.length ? p.data.map(row => '<tr>' + p.kolom.map(k => {
        const v = row[k.nama];
        if (v === null) return '<td class="db-kosong">—</td>';
        if (v === '••••••••') return '<td class="db-samar" title="Disamarkan demi keamanan">••••••••</td>';
        return `<td title="${esc(v)}">${esc(v)}</td>`;
    }).join('') + '</tr>').join('')
        : `<tr><td colspan="${p.kolom.length}" style="text-align:center;padding:28px" class="redup">Tidak ada data.</td></tr>`;
    $('dbInfo').textContent = 'Halaman ' + p.halaman + ' dari ' + p.total_halaman;
    let hal = `<button type="button" data-hal="${p.halaman - 1}" ${p.halaman <= 1 ? 'disabled' : ''}>‹</button>`;
    for (let i = 1; i <= p.total_halaman; i++) {
        if (p.total_halaman > 9 && i > 2 && i < p.total_halaman - 1 && Math.abs(i - p.halaman) > 1) {
            if (i === 3) hal += '<button type="button" disabled>…</button>';
            continue;
        }
        hal += `<button type="button" data-hal="${i}" class="${i === p.halaman ? 'aktif' : ''}">${i}</button>`;
    }
    hal += `<button type="button" data-hal="${p.halaman + 1}" ${p.halaman >= p.total_halaman ? 'disabled' : ''}>›</button>`;
    $('dbHalaman').innerHTML = hal;
    document.querySelectorAll('[data-hal]').forEach(b => b.onclick = () => { keadaan.halaman = +b.dataset.hal; muat(); });
}

function jadwal() {
    clearInterval(keadaan.timer);
    if (!keadaan.jeda) keadaan.timer = setInterval(muat, 5000);
}
$('dbJeda').onclick = () => {
    keadaan.jeda = !keadaan.jeda;
    $('dbJeda').textContent = keadaan.jeda ? 'Lanjutkan' : 'Jeda';
    $('dbLive').classList.toggle('jeda', keadaan.jeda);
    jadwal(); if (!keadaan.jeda) muat();
};
$('dbSegarkan').onclick = muat;
let tundaCari;
$('dbCari').addEventListener('input', e => {
    clearTimeout(tundaCari);
    tundaCari = setTimeout(() => { keadaan.cari = e.target.value.trim(); keadaan.halaman = 1; muat(); }, 350);
});
muat(); jadwal();
</script>
@endpush
@endsection
