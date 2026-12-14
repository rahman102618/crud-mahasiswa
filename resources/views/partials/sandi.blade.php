{{-- $name, $label, $auto, $min (opsional), $meter (opsional) --}}
<label class="bidang">
    <span>{{ $label }}</span>
    <span class="bidang-sandi">
        <input type="password" name="{{ $name }}" autocomplete="{{ $auto ?? 'current-password' }}" maxlength="72" @isset($min) minlength="{{ $min }}" @endisset {{ ($wajib ?? true) ? 'required' : '' }} @isset($meter) data-meter @endisset>
        <button type="button" class="intip" aria-label="Tampilkan sandi" data-intip>@ikon('mata')</button>
    </span>
    @isset($meter)<span class="meter" aria-hidden="true"><i></i></span>@endisset
</label>
