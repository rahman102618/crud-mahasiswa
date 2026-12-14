@extends('layouts.situs')
@section('judul', 'Kebijakan Privasi')
@section('isi')
<section class="wadah privasi-wadah">
    <a class="kembali" href="{{ route('beranda') }}">@ikon('kembali') Kembali</a>
    <article>
        <h1>Kebijakan Privasi</h1>
        <p>NESATECH merupakan proyek layanan undangan digital yang dikembangkan oleh tim penakluk. Kebijakan ini menjelaskan penggunaan data dalam layanan NESATECH, baik oleh pemilik undangan maupun tamu yang membuka undangan.</p>
        <h2>1. Data yang kami terima</h2>
        <ul>
            <li>Data akun: nama, email, nomor WhatsApp bila diisi, foto profil dan informasi masuk atau verifikasi akun.</li>
            <li>Data undangan: nama mempelai dan tamu, foto, musik, jadwal, lokasi acara, ucapan, konfirmasi kehadiran dan rekening amplop digital yang ditambahkan pemilik undangan.</li>
            <li>Data pesanan dan pembayaran: kode pesanan, tema, nilai, metode, status transaksi, serta bukti bayar bila memakai pembayaran manual.</li>
            <li>Data teknis: sesi, cookie, catatan akses dan informasi perangkat yang digunakan untuk menjaga fungsi dan keamanan layanan.</li>
        </ul>
        <h2>2. Tujuan penggunaan data</h2>
        <p>Data digunakan untuk membuat dan memverifikasi akun, menyediakan editor dan tautan undangan, menyimpan RSVP dan ucapan, memproses pesanan dan pembayaran, membantu pelanggan, memeriksa kelayakan klaim mahasiswa, serta menangani gangguan dan penyalahgunaan layanan.</p>
        <h2>3. Undangan dan data tamu</h2>
        <p>Konten yang diterbitkan dapat diakses melalui tautan undangan. Tautan personal dapat diteruskan kepada orang lain. Pemilik undangan bertanggung jawab memastikan bahwa foto, nama, rekening dan data pihak lain yang dimasukkan memiliki izin yang diperlukan. Nama tamu, RSVP dan ucapan dapat dilihat sesuai fungsi undangan dan portal pemilik. Ulasan yang ditampilkan pada katalog atau beranda dapat memuat nama, foto profil, rating, komentar dan tanggal ulasan.</p>
        <h2>4. Pembayaran dan layanan pihak ketiga</h2>
        <p>Apabila pembayaran otomatis tersedia dan dipilih, nama, email serta rincian transaksi yang diperlukan dikirim ke Midtrans. Pengisian data instrumen pembayaran dilakukan melalui layanan pembayaran tersebut. Pengolahan data oleh Midtrans mengikuti <a href="https://midtrans.com/privacy-notice" target="_blank" rel="noopener">Pemberitahuan Privasi Midtrans</a>. Untuk pembayaran manual, bukti pembayaran diproses oleh admin NESATECH. Pada lingkungan simulasi, jangan melakukan transfer uang sungguhan.</p>
        <p>Apabila digunakan, layanan Google membantu masuk atau pengiriman email; tautan WhatsApp membuka layanan WhatsApp, dan tautan peta membuka layanan penyedia peta. Fitur asisten, bila terhubung ke Gemini, dapat mengirim pertanyaan pengguna ke Google untuk menghasilkan jawaban. Jangan memasukkan kata sandi, OTP, data kartu atau informasi rahasia ke asisten. Layanan pihak ketiga memiliki kebijakan masing-masing.</p>
        <h2>5. Cookie dan keamanan</h2>
        <p>Cookie sesi dan perlindungan formulir digunakan untuk menjaga akses akun dan mencegah penyalahgunaan. Kata sandi disimpan dalam bentuk hash, akses ke data dibatasi berdasarkan hak pengguna, dan beberapa data sensitif disimpan dengan perlindungan tambahan. Tidak ada sistem yang dapat menjamin keamanan mutlak. Pengguna perlu menjaga kerahasiaan kata sandi, kode verifikasi dan tautan akses.</p>
        <h2>6. Masa simpan data</h2>
        <p>Undangan aktif selama satu tahun sejak publikasi sesuai ketentuan layanan. Berakhirnya masa aktif tidak otomatis menghapus seluruh data. Data akun, pesanan, undangan, log dan cadangan dapat tetap tersimpan untuk pengelolaan layanan, penyelesaian transaksi, keamanan atau kewajiban yang berlaku. Permintaan penghapusan dapat diajukan melalui kontak di bawah.</p>
        <h2>7. Pengelolaan dan hak pengguna</h2>
        <p>Pengguna dapat memperbarui profil, foto, dan data undangan melalui akun. Permintaan akses, koreksi, penghapusan, pembatasan pemrosesan, atau penarikan persetujuan apabila relevan dapat disampaikan kepada tim NESATECH. Tim akan meninjau permintaan, memeriksa identitas pemohon apabila diperlukan, serta menjelaskan dampaknya terhadap layanan dan data transaksi yang masih diperlukan. Tamu dapat menghubungi pemilik undangan atau tim NESATECH terkait data mereka.</p>
        <h2>8. Kontak dan perubahan kebijakan</h2>
        <p>Untuk pertanyaan atau permintaan terkait privasi, hubungi <a href="{{ \App\Models\Pengaturan::waLink('Halo NESATECH, saya ingin bertanya mengenai privasi data.') }}" target="_blank" rel="noopener">admin NESATECH</a>. Kebijakan ini dapat diperbarui seiring perubahan layanan; versi terbaru tersedia pada halaman ini.</p>
    </article>
</section>
@endsection
