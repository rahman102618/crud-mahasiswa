@if(session('pesan_sukses') || session('pesan_error') || $errors->any())
    <div class="notif {{ session('pesan_error') || $errors->any() ? 'notif-galat' : '' }}" role="status" data-notif>
        <span class="notif-ikon">@ikon(session('pesan_error') || $errors->any() ? 'x' : 'cek')</span>
        <div>
            @if(session('pesan_sukses'))<p>{{ session('pesan_sukses') }}</p>@endif
            @if(session('pesan_error'))<p>{{ session('pesan_error') }}</p>@endif
            @foreach($errors->all() as $galat)<p>{{ $galat }}</p>@endforeach
        </div>
        <button type="button" class="notif-tutup" aria-label="Tutup" data-tutup>@ikon('x')</button>
    </div>
@endif
