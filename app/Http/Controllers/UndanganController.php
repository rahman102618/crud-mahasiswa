<?php

namespace App\Http\Controllers;

use App\Models\Rekening;
use App\Models\Tamu;
use App\Models\Template;
use App\Models\Ucapan;
use App\Models\Undangan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Halaman undangan untuk tamu + contoh tema di katalog. */
class UndanganController extends Controller
{
    public function tampil(Request $request, Undangan $undangan)
    {
        $this->pastikanTerbit($undangan);
        $kode = $request->query('tamu');
        $tamu = is_string($kode) && $kode !== ''
            ? $undangan->tamu()->with('rsvp')->where('kode_akses', $kode)->firstOrFail()
            : null;
        if ($tamu && !$tamu->dibuka_pada) {
            $tamu->forceFill(['dibuka_pada' => now()])->save();
        }

        return self::render($undangan, $tamu, 'publik');
    }

    public function contoh(Template $template)
    {
        abort_unless($template->status === 'aktif', 404);

        // Nama contoh beda-beda tiap template (acak tetap per slug).
        $pasangan = [
            ['Arka', 'Nadia'], ['Raka', 'Salsa'], ['Fajar', 'Intan'], ['Galih', 'Ayu'],
            ['Bayu', 'Rani'], ['Dimas', 'Putri'], ['Reza', 'Maya'], ['Yoga', 'Dewi'],
            ['Ilham', 'Fitri'], ['Andre', 'Laras'], ['Bagus', 'Sinta'], ['Rizki', 'Aulia'],
            ['Hendra', 'Wulan'], ['Eko', 'Ratna'], ['Fikri', 'Nabila'], ['Adit', 'Tiara'],
            ['Yusuf', 'Hanifah'], ['Rian', 'Mega'], ['Danu', 'Sekar'], ['Wahyu', 'Indah'],
            ['Arif', 'Lia'], ['Bima', 'Citra'], ['Taufik', 'Rina'], ['Galang', 'Nisa'],
            ['Panji', 'Diah'], ['Satria', 'Anisa'], ['Fauzi', 'Yuni'], ['Hafiz', 'Zahra'],
            ['Rendi', 'Vina'], ['Aldi', 'Melati'],
        ];
        [$pria, $wanita] = $template->slug === 'daf-dyy'
            ? ['Daf', 'Dyy']
            : $pasangan[$template->id_template % count($pasangan)];

        $undangan = new Undangan([
            'slug' => 'contoh',
            'judul_acara' => 'Resepsi Pernikahan',
            'nama_pria' => $pria,
            'nama_wanita' => $wanita,
            'ortu_pria' => 'Putra dari Bpk. Ahmad & Ibu Sari',
            'ortu_wanita' => 'Putri dari Bpk. Budi & Ibu Rina',
            'kutipan' => 'Dan di antara tanda-tanda kebesaran-Nya ialah Dia menciptakan pasangan untukmu agar kamu merasa tenteram. (QS. Ar-Rum: 21)',
            'tanggal_acara' => Carbon::now()->addDays(45)->startOfDay(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '13:00:00',
            'nama_tempat' => 'Graha UNESA',
            'alamat_tempat' => 'Jl. Lidah Wetan, Surabaya',
            'link_maps' => 'https://maps.google.com/?q=Graha+UNESA',
        ]);
        $undangan->setRelation('galeri', collect());
        $undangan->setRelation('acara', collect());
        $undangan->setRelation('ucapan', collect([
            new Ucapan(['nama_pengirim' => 'Rani', 'isi_ucapan' => 'Selamat menempuh hidup baru!', 'tanggal_kirim' => now()->subHours(3)]),
            new Ucapan(['nama_pengirim' => 'Bima', 'isi_ucapan' => 'Semoga samawa sampai tua.', 'tanggal_kirim' => now()->subDay()]),
        ]));
        $undangan->setRelation('rekening', collect([new Rekening(['nama_bank' => 'BCA', 'nomor_rekening' => '1234567890', 'atas_nama' => $pria])]));
        $tamu = new Tamu(['nama_tamu' => 'Tamu Undangan']);
        $tamu->setRelation('rsvp', null);

        return self::render($undangan, $tamu, 'contoh', $template);
    }

    public function rsvp(Request $request, Undangan $undangan, string $kode)
    {
        $this->pastikanTerbit($undangan);
        $tamu = $undangan->tamu()->where('kode_akses', $kode)->firstOrFail();
        $data = $request->validate([
            'status_kehadiran' => ['required', 'in:hadir,tidak_hadir,ragu'],
            'jumlah_orang' => ['required', 'integer', 'between:1,5'],
            'isi_ucapan' => ['nullable', 'string', 'max:350'],
        ]);
        DB::transaction(function () use ($undangan, $tamu, $data) {
            $tamu->rsvp()->updateOrCreate(['id_tamu' => $tamu->getKey()], [
                'status_kehadiran' => $data['status_kehadiran'],
                'jumlah_orang' => $data['status_kehadiran'] === 'hadir' ? $data['jumlah_orang'] : 0,
                'tanggal_konfirmasi' => now(),
            ]);
            if (!empty($data['isi_ucapan'])) {
                $undangan->ucapan()->updateOrCreate(['id_tamu' => $tamu->getKey()], [
                    'nama_pengirim' => $tamu->nama_tamu,
                    'isi_ucapan' => $data['isi_ucapan'],
                    'tanggal_kirim' => now(),
                ]);
            }
        });

        return redirect()->to(route('undangan.tampil', ['undangan' => $undangan, 'tamu' => $kode]) . '#rsvp')
            ->with('pesan_sukses', 'Terima kasih, konfirmasi tersimpan.');
    }

    public function amplop(Request $request, Undangan $undangan, string $kode)
    {
        $this->pastikanTerbit($undangan);
        $tamu = $undangan->tamu()->where('kode_akses', $kode)->firstOrFail();
        $data = $request->validate([
            'id_rekening' => ['required', 'integer'],
            'nominal' => ['required', 'integer', 'between:1000,100000000'],
            'pesan' => ['nullable', 'string', 'max:255'],
        ]);
        $rekening = $undangan->rekening()->findOrFail($data['id_rekening']);
        $rekening->amplop()->create([
            'id_tamu' => $tamu->getKey(),
            'nama_pengirim' => $tamu->nama_tamu,
            'nominal' => $data['nominal'],
            'pesan' => $data['pesan'] ?? null,
            'tanggal_kirim' => now(),
        ]);

        return redirect()->to(route('undangan.tampil', ['undangan' => $undangan, 'tamu' => $kode]) . '#hadiah')
            ->with('pesan_sukses', 'Konfirmasi hadiah terkirim. Terima kasih!');
    }

    public static function render(Undangan $undangan, ?Tamu $tamu, string $mode, ?Template $template = null)
    {
        if ($undangan->exists) {
            $undangan->loadMissing(['galeri', 'rekening', 'acara', 'pesanan.template', 'ucapan' => fn ($q) => $q->latest('tanggal_kirim')]);
        }
        $tema = ($template ?? $undangan->pesanan->template)->temaAktif();

        return view("tema.$tema.index", compact('undangan', 'tamu', 'mode', 'template'));
    }

    private function pastikanTerbit(Undangan $undangan): void
    {
        abort_unless($undangan->aktifPublik() && $undangan->pesanan->status === 'lunas', 404);
    }
}
