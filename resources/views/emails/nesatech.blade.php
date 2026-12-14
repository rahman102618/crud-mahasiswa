<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f4f6f4;font-family:Arial,Helvetica,sans-serif;color:#1d2b1f">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f4;padding:32px 16px">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8e2">
<tr><td style="background:#14532d;padding:24px 32px;text-align:center">
<img src="https://suun.my.id/img/logo.png" alt="NESATECH" width="56" height="56" style="display:block;margin:0 auto 8px;border-radius:12px">
<div style="color:#ffffff;font-size:20px;font-weight:bold;letter-spacing:2px">NESATECH</div>
<div style="color:#bbf7d0;font-size:12px;margin-top:2px">Undangan Digital</div>
</td></tr>
<tr><td style="padding:32px">
<p style="margin:0 0 16px;font-size:16px">Halo, {{ $nama ?? 'Kak' }}</p>
@if(!empty($kode))
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">Berikut kode verifikasi akun NESATECH kamu:</p>
<p style="margin:0 0 16px;text-align:center"><span style="display:inline-block;background:#f0fdf4;border:1px dashed #16a34a;border-radius:12px;padding:14px 28px;font-size:32px;font-weight:bold;letter-spacing:8px;color:#14532d">{{ $kode }}</span></p>
<p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#4b5563">Kode berlaku selama <strong>5 menit</strong>. Jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengaku dari NESATECH.</p>
@else
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">Kami menerima permintaan untuk mengatur ulang kata sandi akun NESATECH kamu. Klik tombol berikut untuk membuat kata sandi baru:</p>
<p style="margin:0 0 20px;text-align:center"><a href="{{ $url }}" style="display:inline-block;background:#16a34a;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;padding:14px 32px;border-radius:999px">Ubah Kata Sandi</a></p>
<p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#4b5563">Tautan berlaku selama <strong>60 menit</strong> dan hanya dapat digunakan sekali. Abaikan email ini apabila kamu tidak meminta perubahan kata sandi.</p>
@endif
<p style="margin:24px 0 0;font-size:14px;color:#4b5563">Salam hangat,<br><strong style="color:#14532d">Tim NESATECH</strong></p>
</td></tr>
<tr><td style="background:#f9faf9;padding:16px 32px;text-align:center;font-size:12px;color:#9ca3af">
Email otomatis dari <a href="https://suun.my.id" style="color:#16a34a;text-decoration:none">suun.my.id</a> — mohon tidak membalas email ini.
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
