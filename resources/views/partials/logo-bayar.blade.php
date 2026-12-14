@if(is_file(public_path('img/pembayaran/' . $logo . '.svg')))
    <img class="logo-metode" src="{{ asset('img/pembayaran/' . $logo . '.svg') }}" alt="" width="82" height="32" data-logo-bayar>
@else
    <span class="logo-teks logo-{{ $logo }}" aria-hidden="true">{{ ['qris'=>'QRIS','bca'=>'BCA','bni'=>'BNI','bri'=>'BRI','mandiri'=>'mandiri','permata'=>'PermataBank','gopay'=>'gopay'][$logo] ?? '' }}</span>
@endif
