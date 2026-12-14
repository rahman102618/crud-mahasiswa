<?php

namespace Tests\Feature;

use App\Models\LogLogin;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Template;
use App\Support\Kripto;
use App\Notifications\KodeVerifikasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AlurNesatechTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        Notification::fake();
        $this->get('/'); // mulai sesi + token CSRF
    }

    /** Kirim seperti browser: sandi dienkripsi AES-GCM + header signature HMAC. */
    private function aman(string $method, string $uri, array $data = [], ?string $nonce = null, bool $enkripsi = true, bool $fetch = true)
    {
        $kunci = Kripto::kunciSesi(app('session')->token());
        foreach (['password', 'password_confirmation', 'password_lama'] as $f) {
            if ($enkripsi && isset($data[$f]) && $data[$f] !== '') {
                $data[$f] = 'enc:' . base64_encode(Kripto::aesEnkripsi($data[$f], $kunci));
            }
        }
        $waktu = (string) time();
        $nonce ??= bin2hex(random_bytes(16));
        $target = parse_url(url($uri));
        $path = $target['path'] . (isset($target['query']) ? '?' . $target['query'] : '');
        $data['_token'] = app('session')->token();

        return $this->post($uri, $method === 'POST' ? $data : $data + ['_method' => $method], [
            'Sign' => Kripto::signature($kunci, $waktu, $method, $path, $nonce),
            'X-Nesa-Waktu' => $waktu,
            'X-Nesa-Nonce' => $nonce,
            'X-Nesa-Signature' => Kripto::signature($kunci, $waktu, $method, $path, $nonce),
        ] + ($fetch ? ['X-Nesa-Fetch' => '1'] : []));
    }

    private function amanBiasa(string $method, string $uri, array $data = [])
    {
        return $this->aman($method, $uri, $data, fetch: false);
    }

    public function test_reset_sandi_tautan_terenkripsi_sekali_pakai(): void
    {
        $user = $this->akun('reset@example.test');
        $this->aman('POST', '/lupa-sandi', ['email' => $user->email])
            ->assertOk()->assertJson(['redirect' => route('sandi.terkirim')]);
        $this->get('/lupa-sandi/terkirim')->assertOk()->assertSee($user->email)->assertDontSee('Jika email terdaftar');
        $notifikasi = Notification::sent($user, \Illuminate\Auth\Notifications\ResetPassword::class)->first();
        $this->assertNotNull($notifikasi);
        $url = $notifikasi->toMail($user)->actionUrl;
        $this->assertStringNotContainsString($user->email, $url);
        $path = parse_url($url, PHP_URL_PATH);
        $kode = basename($path);
        $this->get($path)->assertOk()->assertDontSee('name="email"', false)->assertHeader('Referrer-Policy', 'no-referrer');
        $this->aman('POST', '/reset-sandi', [
            'kode_reset' => $kode, 'password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123',
        ])->assertOk()->assertJson(['redirect' => route('login')]);
        $this->assertTrue(Hash::check('SandiBaru123', $user->fresh()->password));
        $this->get($path)->assertStatus(410);
    }

    public function test_reset_sandi_email_tidak_terdaftar(): void
    {
        $this->aman('POST', '/lupa-sandi', ['email' => 'tidak-terdaftar@example.test'])
            ->assertOk()->assertJson(['redirect' => route('sandi.gagal')]);
        Notification::assertNothingSent();
        $this->get('/lupa-sandi/gagal')->assertOk()->assertSee('Email belum terdaftar di NESATECH.');
        $this->get('/lupa-sandi/terkirim')->assertRedirect(route('sandi.lupa'));
        $this->get('/reset-sandi/kode-tidak-valid')->assertStatus(410);
    }

    public function test_customer_batalkan_pesanan_belum_dibayar(): void
    {
        $user = $this->akun('batal@example.test');
        $tema = Template::aktif()->firstOrFail();
        $this->actingAs($user);
        $this->aman('POST', route('pesanan.buat', $tema, false))->assertOk();
        $p = $user->pesanan()->firstOrFail();
        $this->get('/akun')->assertOk()->assertSee('Batalkan pesanan');
        $this->actingAs($this->akun('lain@example.test'));
        $this->aman('POST', route('pesanan.batal', $p, false))->assertNotFound();
        $this->actingAs($user);
        $this->aman('POST', route('pesanan.batal', $p, false))->assertOk()->assertJson(['redirect'=>route('akun.index')]);
        $this->assertSame('dibatalkan', $p->fresh()->status);
        $this->aman('POST', route('pesanan.buat', $tema, false))->assertOk();
        $baru = $user->pesanan()->where('status', 'pending')->firstOrFail();
        $baru->pembayaran()->create(['metode'=>'transfer_bank','jumlah'=>$baru->total_harga,'tanggal_bayar'=>now(),'status'=>'menunggu']);
        $this->aman('POST', route('pesanan.batal', $baru, false))->assertOk();
        $this->assertSame('pending', $baru->fresh()->status);
        $baru->update(['status'=>'lunas']);
        $this->aman('POST', route('pesanan.batal', $baru, false))->assertOk();
        $this->assertSame('lunas', $baru->fresh()->status);
    }

    public function test_semua_mutasi_memerlukan_sign(): void
    {
        $user = $this->akun('signed@example.test');
        $this->actingAs($user);
        $this->get('/akun')->assertOk();
        $this->post('/keluar')->assertForbidden();
        $this->post('/akun/foto-profil', ['foto'=>UploadedFile::fake()->image('foto.png')])->assertForbidden();
        $this->post('/verifikasi-email/kirim')->assertForbidden();
        $this->assertAuthenticatedAs($user);
        $this->aman('POST', '/keluar')->assertOk()->assertJson(['redirect'=>route('beranda')]);
        $this->assertGuest();
        $this->postJson('/midtrans/notifikasi', [])->assertStatus(400);
    }

    private function akun(string $email, string $role = 'customer', bool $verif = true): Pengguna
    {
        $u = Pengguna::create(['nama' => 'Uji', 'email' => $email, 'password' => 'sandiuji123', 'role' => $role]);
        if ($verif) {
            $u->markEmailAsVerified();
        }

        return $u;
    }

    public function test_halaman_publik_dan_tema_segera_hadir(): void
    {
        $this->get('/')->assertOk()->assertSee('NESATECH')->assertSee('Segera Hadir')->assertSee('Rp94.500')->assertSee('wa.me/6281554181821', false);
        $this->get('/tema')->assertOk();
        $this->get('/tema/selaras')->assertOk()->assertSee('Buka undangan');
        $this->get('/tema/langit')->assertNotFound();
        $this->get('/admin')->assertRedirect('/masuk');
    }

    public function test_lapisan_keamanan_menolak_permintaan_tidak_sah(): void
    {
        $data = ['nama' => 'Bot', 'email' => 'bot@x.test', 'password' => 'abc12345', 'password_confirmation' => 'abc12345', '_token' => app('session')->token()];
        $this->post('/daftar', $data)->assertForbidden();                                   // tanpa signature
        $this->aman('POST', '/daftar', $data, null, false)->assertForbidden();             // sandi tidak terenkripsi
        $this->aman('POST', '/daftar', $data + ['nesa_hp' => 'spam'])->assertForbidden(); // honeypot
        $nonce = bin2hex(random_bytes(16));
        $this->aman('POST', '/masuk', ['email' => 'x@x.test', 'password' => 'salah1234'], $nonce)->assertOk();
        $this->aman('POST', '/masuk', ['email' => 'x@x.test', 'password' => 'salah1234'], $nonce)->assertForbidden(); // replay
        $this->assertSame(0, Pengguna::where('email', 'bot@x.test')->count());
        $this->assertTrue(LogLogin::where('berhasil', false)->exists());
    }

    public function test_daftar_unesa_verifikasi_lalu_klaim_gratis(): void
    {
        $this->aman('POST', '/daftar', [
            'nama' => 'Mahasiswa', 'email' => 'Mhs@MHS.unesa.ac.id', 'no_hp' => '081234567890',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertOk()->assertJson(['redirect' => route('otp.form')]);

        $user = Pengguna::where('email', 'mhs@mhs.unesa.ac.id')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertStringStartsWith('$2y$', $user->password);
        $this->assertStringStartsWith('v1:', DB::table('pengguna')->where('id_pengguna', $user->getKey())->value('no_hp'));
        $this->assertSame('081234567890', $user->fresh()->no_hp);
        Notification::assertSentTo($user, KodeVerifikasi::class);

        // belum verifikasi -> ditolak
        $this->aman('POST', '/klaim-gratis')->assertOk()->assertJson(['redirect'=>route('otp.form')]);
        $this->assertSame(0, $user->pesanan()->count());

        $kode = Notification::sent($user, KodeVerifikasi::class)->first()->kode;
        $this->amanBiasa('POST', route('otp.verifikasi'), ['kode'=>$kode])->assertRedirect();
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNull($user->fresh()->otp_hash);
        $this->actingAs($user->fresh());
        $this->aman('POST', '/klaim-gratis', ['id_template'=>Template::where('slug','selaras')->firstOrFail()->getKey()])->assertOk();
        $pesanan = $user->pesanan()->firstOrFail();
        $this->assertSame(['klaim_unesa', 'lunas', 0], [$pesanan->sumber, $pesanan->status, $pesanan->total_harga]);
        $this->assertSame(1, $user->klaim()->count());

        $this->aman('POST', '/klaim-gratis')->assertJson(['redirect' => route('editor', $pesanan)]);
        $this->assertSame(1, $user->pesanan()->count());
    }

    public function test_portal_tersedia_sebelum_undangan_diisi(): void
    {
        $user = $this->akun('portal@mhs.unesa.ac.id');
        $this->actingAs($user);
        $tema = Template::where('slug','selaras')->firstOrFail();
        $this->aman('POST', '/klaim-gratis', ['id_template'=>$tema->getKey()])->assertOk();
        $pesanan = $user->pesanan()->firstOrFail();
        $this->assertNull($pesanan->undangan);
        $this->get('/akun')->assertOk()->assertSee('Portal Customer');
        $this->get(route('editor.portal',$pesanan))->assertOk()->assertSee('Isi undangan terlebih dahulu.');
        $this->assertNull($pesanan->fresh()->undangan);
        $this->get('/admin')->assertForbidden()->assertSee('Ganti akun');
        $this->withSession(['password_hash_web'=>null])->actingAs($this->akun('lain@example.test'));
        $this->get(route('editor.portal',$pesanan))->assertNotFound();
    }

    public function test_email_bukan_unesa_tidak_bisa_klaim(): void
    {
        $this->actingAs($this->akun('biasa@gmail.com', verif: true));
        $this->aman('POST', '/klaim-gratis');
        $this->assertSame(0, Pesanan::count());
    }

    public function test_pesan_bayar_verifikasi_undangan_rsvp(): void
    {
        $tema = Template::where('slug', 'selaras')->firstOrFail();
        $customer = $this->akun('pelanggan@example.test');
        $this->actingAs($customer);

        $this->aman('POST', route('pesanan.buat', $tema, false))->assertOk();
        $pesanan = $customer->pesanan()->firstOrFail();
        $this->assertSame([150000, 37, 94500], [$pesanan->harga_normal, $pesanan->diskon_persen, $pesanan->total_harga]);
        $this->get(route('editor', $pesanan))->assertForbidden();

        $this->amanBiasa('POST', route('pembayaran.store', $pesanan), ['metode' => 'transfer_bank', 'bukti' => UploadedFile::fake()->image('b.png')])
            ->assertSessionHasNoErrors();
        $bayar = $pesanan->pembayaran()->firstOrFail();

        $this->get('/admin')->assertForbidden();
        $admin = $this->akun('admin@example.test', 'admin');
        $this->withSession(['password_hash_web' => null])->actingAs($admin);
        foreach (['/admin', '/admin/pesanan', '/admin/pembayaran', '/admin/tema', '/admin/undangan', '/admin/review',
            '/admin/pengguna', '/admin/klaim', '/admin/keamanan', '/admin/laporan', '/admin/pengaturan'] as $u) {
            $this->get($u)->assertOk();
        }
        $this->amanBiasa('PATCH', route('admin.pembayaran.verifikasi', $bayar), ['status' => 'diterima'])->assertRedirect();
        $this->assertSame('lunas', $pesanan->refresh()->status);

        $this->withSession(['password_hash_web' => null])->actingAs($customer);
        $this->amanBiasa('PUT', route('editor.simpan', $pesanan), [
            'nama_pria' => 'Juan', 'nama_wanita' => 'Dina', 'judul_acara' => 'Resepsi', 'tanggal_acara' => '2027-02-14',
            'jam_mulai' => '10:00', 'nama_tempat' => 'Graha', 'alamat_tempat' => 'Surabaya', 'terbit' => '1',
        ])->assertSessionHasNoErrors();
        $this->amanBiasa('POST', route('editor.tamu', $pesanan), ['nama_tamu' => 'Pak Budi'])->assertSessionHasNoErrors();
        $this->amanBiasa('POST', route('editor.rekening', $pesanan), ['nama_bank' => 'BRI', 'nomor_rekening' => '0012345678', 'atas_nama' => 'Juan']);
        $undangan = $pesanan->undangan()->firstOrFail();
        $this->assertNotNull($undangan->aktif_sampai);
        $this->get(route('undangan.tampil', $undangan))->assertOk();
        $this->amanBiasa('POST', route('akun.avatar.simpan'), ['foto'=>UploadedFile::fake()->image('profil.png')])->assertSessionHasNoErrors();
        $this->get(route('akun.avatar'))->assertOk();
        $this->amanBiasa('POST', route('editor.media',[$pesanan,'foto_sampul']), ['file'=>UploadedFile::fake()->image('cover.png')])->assertSessionHasNoErrors();
        $this->get(route('undangan.media',[$undangan,'foto_sampul']))->assertOk();
        $tamu = $undangan->tamu()->firstOrFail();
        $this->get(route('editor.portal',$pesanan))->assertOk()->assertSee('Bagikan Undangan');
        $this->amanBiasa('POST', route('editor.portal.tambah',$pesanan), ['nama'=>"Ibu Sari\nIbu Sari\nPak Joko"])->assertSessionHasNoErrors();
        $this->assertSame(3,$undangan->tamu()->count());
        $this->amanBiasa('PUT', route('editor.portal.status',[$pesanan,$tamu]), ['terkirim'=>1])->assertSessionHasNoErrors();
        $this->assertNotNull($tamu->fresh()->terkirim_pada);
        $this->amanBiasa('PUT', route('editor.portal.pesan',$pesanan), ['pesan'=>'Pesan {linkundangan}'])->assertSessionHasNoErrors();
        $this->assertSame('Pesan {linkundangan}',$undangan->fresh()->pesan_tamu);
        $this->amanBiasa('POST', route('editor.acara',$pesanan), ['nama_acara'=>'Akad','tanggal'=>'2027-02-14','jam_mulai'=>'08:00','lokasi'=>'Graha','alamat'=>'Surabaya'])->assertSessionHasNoErrors();
        $this->assertSame(1,$undangan->acara()->count());
        $this->assertStringStartsWith('v1:', DB::table('rekening')->value('nomor_rekening'));

        $this->get(route('undangan.tampil', ['undangan' => $undangan, 'tamu' => $tamu->kode_akses]))->assertOk()->assertSee('Pak Budi')->assertSee('0012345678');
        $this->assertNotNull($tamu->fresh()->dibuka_pada);
        $this->aman('POST', route('undangan.rsvp', ['undangan' => $undangan, 'kode' => $tamu->kode_akses], false), [
            'status_kehadiran' => 'hadir', 'jumlah_orang' => 2, 'isi_ucapan' => 'Selamat!',
        ])->assertOk();
        $this->assertSame('hadir', $tamu->rsvp()->value('status_kehadiran'));
        $this->assertSame(1, $undangan->ucapan()->count());
        $undangan->forceFill(['aktif_sampai'=>now()->subDay()])->save();
        $this->get(route('undangan.tampil',$undangan))->assertNotFound();
    }

    public function test_ganti_sandi_butuh_sandi_lama(): void
    {
        $u = $this->akun('ganti@example.test');
        $this->actingAs($u);
        $this->aman('PUT', '/akun/sandi', ['password_lama' => 'salah9999', 'password' => 'baru12345', 'password_confirmation' => 'baru12345']);
        $this->assertTrue(Hash::check('sandiuji123', $u->fresh()->password));
        $this->aman('PUT', '/akun/sandi', ['password_lama' => 'sandiuji123', 'password' => 'baru12345', 'password_confirmation' => 'baru12345']);
        $this->assertTrue(Hash::check('baru12345', $u->fresh()->password));
    }

    public function test_asisten_menjawab_tanpa_api_key(): void
    {
        $this->aman('POST', '/asisten', ['pertanyaan' => 'berapa harga?'])->assertOk()->assertJsonPath('jawaban', fn ($j) => Str::contains($j, 'Rp94.500'));
    }
}
