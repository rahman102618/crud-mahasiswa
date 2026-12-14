<div class="melayang">
    <section class="ai-panel" id="ai-panel" hidden aria-label="Asisten NESATECH">
        <header>
            <span class="ai-logo">@ikon('ai')</span>
            <div><strong>Asisten NESATECH</strong><small>Jawaban singkat seputar pesanan</small></div>
            <button type="button" class="ai-tutup" aria-label="Tutup asisten" data-ai-tutup>@ikon('x')</button>
        </header>
        <div class="ai-log" data-ai-log aria-live="polite">
            <p class="ai-bot">Halo! Mau tanya apa soal undangan digital?</p>
        </div>
        <div class="ai-cepat">
            <button type="button" data-ai-cepat>Berapa harganya?</button>
            <button type="button" data-ai-cepat>Cara klaim gratis UNESA?</button>
            <button type="button" data-ai-cepat>Cara bayar?</button>
        </div>
        <form class="ai-form" action="{{ route('asisten') }}" method="post" data-ai-form>
            @csrf
            <input name="pertanyaan" maxlength="350" placeholder="Tulis pertanyaan…" autocomplete="off" required aria-label="Pertanyaan">
            <button type="submit" aria-label="Kirim">@ikon('kirim')</button>
        </form>
    </section>
    <button type="button" class="fab fab-ai" aria-controls="ai-panel" aria-expanded="false" aria-label="Tanya asisten AI" data-ai-buka>@ikon('ai')</button>
    <a class="fab fab-wa" href="{{ \App\Models\Pengaturan::waLink() }}" target="_blank" rel="noopener" aria-label="Chat WhatsApp {{ \App\Models\Pengaturan::waTampil() }}">
        @ikon('wa')<span class="fab-teks">Chat admin</span>
    </a>
</div>
