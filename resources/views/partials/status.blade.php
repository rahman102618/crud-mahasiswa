@php $label = ['pending' => 'Menunggu bayar', 'lunas' => 'Lunas', 'dibatalkan' => 'Dibatalkan', 'menunggu' => 'Diperiksa', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak', 'terbit' => 'Terbit', 'draft' => 'Draft']; @endphp
<span class="status status-{{ $s }}">{{ $label[$s] ?? ucfirst($s) }}</span>
