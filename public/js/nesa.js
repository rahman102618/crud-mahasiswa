/* NESATECH — keamanan form (AES-256-GCM + signature HMAC-SHA256) dan interaksi situs. */
(() => {
    'use strict';

    // ── Keamanan ──────────────────────────────────────────────────────────
    const meta = (n) => document.querySelector(`meta[name="${n}"]`)?.content || '';
    const teks = new TextEncoder();
    const hex = (buf) => Array.from(new Uint8Array(buf), (b) => b.toString(16).padStart(2, '0')).join('');
    const b64 = (u8) => { let s = ''; u8.forEach((b) => { s += String.fromCharCode(b); }); return btoa(s); };
    let kunci = null;

    async function siapkanKunci() {
        if (!window.crypto || !crypto.subtle) {
            throw new Error('Buka situs melalui HTTPS atau localhost.');
        }
        if (!kunci) {
            const mentah = Uint8Array.from(atob(meta('nesa-k')), (c) => c.charCodeAt(0));
            if (mentah.length !== 32) throw new Error('Muat ulang halaman dan coba lagi.');
            kunci = {
                aes: await crypto.subtle.importKey('raw', mentah, 'AES-GCM', false, ['encrypt']),
                hmac: await crypto.subtle.importKey('raw', mentah, { name: 'HMAC', hash: 'SHA-256' }, false, ['sign']),
            };
        }
        return kunci;
    }

    /** Enkripsi AES-256-GCM → "enc:" + base64(IV | ciphertext | tag). */
    async function aes(nilai) {
        const k = await siapkanKunci();
        const iv = crypto.getRandomValues(new Uint8Array(12));
        const ct = new Uint8Array(await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, k.aes, teks.encode(nilai)));
        const out = new Uint8Array(iv.length + ct.length);
        out.set(iv); out.set(ct, iv.length);
        return 'enc:' + b64(out);
    }

    /** Header signature: HMAC-SHA256("waktu|METHOD|/path|nonce"). */
    async function headerAman(method, url) {
        const k = await siapkanKunci();
        const waktu = String(Math.floor(Date.now() / 1000));
        const nonce = hex(crypto.getRandomValues(new Uint8Array(16)));
        const target = new URL(url, location.href);
        if (target.origin !== location.origin) throw new Error('Alamat permintaan tidak valid.');
        const path = target.pathname + target.search;
        const sign = hex(await crypto.subtle.sign('HMAC', k.hmac, teks.encode(`${waktu}|${method.toUpperCase()}|${path}|${nonce}`)));
        return { 'X-Nesa-Waktu': waktu, 'X-Nesa-Nonce': nonce, Sign: sign, 'X-Nesa-Signature': sign, 'X-Nesa-Fetch': '1' };
    }

    async function kirimAman(form, data) {
        const method = String(data.get('_method') || form.getAttribute('method') || 'POST').toUpperCase();
        const res = await fetch(form.action, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { ...(await headerAman(method, form.action)), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const json = (res.headers.get('content-type') || '').includes('json') ? await res.json() : null;
        return { res, json };
    }

    function pindah(url) {
        const tujuan = new URL(url, location.href);
        if (tujuan.pathname + tujuan.search === location.pathname + location.search) {
            history.replaceState(null, '', tujuan.href);
            location.reload();
        } else {
            location.assign(tujuan.href);
        }
    }

    window.Nesa = { aes, headerAman };

    const sedangKirim = new WeakSet();
    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || e.defaultPrevented) return;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET' || method === 'DIALOG') return;
        if (form.dataset.konfirmasi && !confirm(form.dataset.konfirmasi)) { e.preventDefault(); return; }
        e.preventDefault();
        if (sedangKirim.has(form)) return;
        sedangKirim.add(form);

        const tombol = e.submitter || form.querySelector('button:not([type="button"])');
        const pesan = form.querySelector('[data-pesan]');
        const tampil = (t) => { if (pesan) pesan.textContent = t; else if (t) alert(t); };
        const labelAwal = tombol?.innerHTML;
        const data = new FormData(form);
        if (e.submitter?.name) data.append(e.submitter.name, e.submitter.value);
        if (tombol) { tombol.disabled = true; tombol.classList.add('memuat'); if (form.enctype === 'multipart/form-data') tombol.textContent = 'Mengunggah…'; }
        tampil('');

        try {
            for (const el of form.querySelectorAll('input[name="password"], input[name="password_lama"], input[name="password_confirmation"]')) {
                if (el.name && el.value) data.set(el.name, await aes(el.value));
            }
            const { res, json } = await kirimAman(form, data);
            if (json?.redirect) { pindah(json.redirect); return; }
            if (res.status === 419) throw new Error('Sesi kedaluwarsa. Muat ulang halaman.');
            if (res.status === 429) throw new Error('Terlalu banyak percobaan. Tunggu satu menit.');
            if (json?.errors) throw new Error(Object.values(json.errors).flat()[0] || json.message || 'Data belum valid.');
            if (json?.message) throw new Error(json.message);
            if (res.ok) { pindah(res.url || location.href); return; }
            throw new Error('Gagal mengirim (' + res.status + '). Coba lagi.');
        } catch (err) {
            tampil(err.message || 'Terjadi kesalahan.');
        } finally {
            sedangKirim.delete(form);
            if (tombol) { tombol.disabled = false; tombol.classList.remove('memuat'); if (labelAwal !== undefined) tombol.innerHTML = labelAwal; }
        }
    });

    // ── Antarmuka ─────────────────────────────────────────────────────────
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

    // Hitung mundur OTP mengikuti sisa cooldown dari server, termasuk setelah refresh.
    const ulangOtp = document.querySelector('[data-otp-sisa]');
    if (ulangOtp) {
        const sisa = Math.max(0, Math.min(60, Number(ulangOtp.dataset.otpSisa) || 0));
        const akhir = Date.now() + sisa * 1000;
        let interval;
        const perbaruiOtp = () => {
            const detik = Math.max(0, Math.ceil((akhir - Date.now()) / 1000));
            if (detik > 0) {
                ulangOtp.disabled = true;
                ulangOtp.textContent = `Kirim ulang kode (${String(Math.floor(detik / 60)).padStart(2,'0')}:${String(detik % 60).padStart(2,'0')})`;
            } else {
                clearInterval(interval);
                if (!sedangKirim.has(ulangOtp.form)) ulangOtp.disabled = false;
                ulangOtp.textContent = 'Kirim ulang kode';
            }
        };
        if (sisa > 0) interval = setInterval(perbaruiOtp, 250);
        perbaruiOtp();
        addEventListener('pageshow', perbaruiOtp);
    }

    // Header berubah saat discroll
    const kepala = document.querySelector('[data-kepala]');
    if (kepala) {
        const cek = () => kepala.classList.toggle('tergulir', scrollY > 12);
        addEventListener('scroll', cek, { passive: true }); cek();
    }

    // Menu ponsel
    const burger = document.querySelector('[data-burger]');
    burger?.addEventListener('click', () => {
        const buka = burger.getAttribute('aria-expanded') !== 'true';
        burger.setAttribute('aria-expanded', String(buka));
        document.body.classList.toggle('menu-buka', buka);
    });
    $$('#nav a').forEach((a) => a.addEventListener('click', () => {
        burger?.setAttribute('aria-expanded', 'false'); document.body.classList.remove('menu-buka');
    }));

    // Notifikasi
    $$('[data-notif]').forEach((n) => {
        const tutup = () => { n.classList.add('hilang'); setTimeout(() => n.remove(), 400); };
        n.querySelector('[data-tutup]')?.addEventListener('click', tutup);
        setTimeout(tutup, 7000);
    });

    // Animasi masuk berurutan, hanya area publik/customer. Reset setelah benar-benar di luar layar.
    const motion = !document.body.classList.contains('hal-admin') && !/^\/admin(?:\/|$)/.test(location.pathname) && !matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (document.body.classList.contains('hal-akun')) {
        const groups = ['.akun-wadah .ringkas > div', '.akun-wadah .pesanan-kartu', '.akun-wadah .panel', '.akun-wadah .editor-kepala, .akun-wadah .kepala-seksi'];
        groups.forEach(selector => $$(selector).forEach((el, i) => {
            if (el.closest('[data-studio]') || el.closest('[data-portal]')) return;
            el.setAttribute('data-reveal','');
            el.style.setProperty('--i', String(i % 4));
        }));
    }
    // Amati viewport; reset hanya setelah elemen jauh di luar layar.
    const items = $$('[data-reveal], [data-muncul]');
    if (motion && 'IntersectionObserver' in window && items.length) {
        const masuk = new IntersectionObserver(entries => {
            entries.forEach(({target:el,isIntersecting}) => {
                if (isIntersecting) el.classList.add('tampak');
            });
        }, {threshold:0, rootMargin:'0px 0px 8px 0px'});
        const keluar = new IntersectionObserver(entries => entries.forEach(x => {
            if (!x.isIntersecting && (x.boundingClientRect.bottom < -100 || x.boundingClientRect.top > innerHeight + 100)) {
                x.target.classList.remove('tampak');
            }
        }), {rootMargin:'110px 0px'});
        document.documentElement.classList.add('nesa-motion');
        // Dua frame memastikan keadaan awal dirender sebelum transisi dimulai.
        requestAnimationFrame(() => requestAnimationFrame(() => {
            items.forEach(el => {masuk.observe(el); keluar.observe(el);});
        }));
        addEventListener('pageshow', e => {
            if (!e.persisted) return;
            items.forEach(el => {const r=el.getBoundingClientRect();if(r.bottom>0 && r.top<innerHeight)el.classList.add('tampak');});
        });
    } else items.forEach(el=>el.classList.add('tampak'));
    $$('[data-avatar-img]').forEach(img=>{
        const fallback=()=>img.remove();
        img.addEventListener('error',fallback,{once:true});
        if(img.complete && !img.naturalWidth) fallback();
    });

    // Jeda animasi dekoratif saat jauh dari layar; tidak mengubah posisi layout.
    if (motion && 'IntersectionObserver' in window) {
        const dekor = new IntersectionObserver(entries=>entries.forEach(x=>x.target.classList.toggle('dekor-jeda',!x.isIntersecting)),{rootMargin:'120px 0px'});
        $$('.hero,.pita').forEach(el=>dekor.observe(el));
    }

    // Angka berjalan
    const hitung = (el) => {
        const akhir = +el.dataset.hitung || 0; const mulai = performance.now(); const durasi = 1400;
        const langkah = (t) => {
            const p = Math.min(1, (t - mulai) / durasi);
            el.textContent = Math.round(akhir * (1 - Math.pow(1 - p, 3))).toLocaleString('id-ID');
            if (p < 1) requestAnimationFrame(langkah);
        };
        requestAnimationFrame(langkah);
    };
    const amatiAngka = 'IntersectionObserver' in window ? new IntersectionObserver((entri) => entri.forEach((x) => {
        if (x.isIntersecting) { hitung(x.target); amatiAngka.unobserve(x.target); }
    }), { threshold: 0.6 }) : null;
    $$('[data-hitung]').forEach((el) => amatiAngka?.observe(el));

    // Efek miring visual hero asli, satu pembaruan per frame.
    const tilt = document.querySelector('[data-tilt]');
    if (tilt && motion && matchMedia('(pointer: fine)').matches) {
        let frame = 0, x = 0, y = 0;
        addEventListener('pointermove', (e) => {
            if (tilt.closest('.dekor-jeda') || document.hidden) return;
            x = (e.clientX / innerWidth - .5) * 2;
            y = (e.clientY / innerHeight - .5) * 2;
            if (frame) return;
            frame = requestAnimationFrame(() => {
                frame = 0;
                tilt.style.setProperty('--rx', (y * -4).toFixed(2) + 'deg');
                tilt.style.setProperty('--ry', (x * 6).toFixed(2) + 'deg');
                tilt.style.setProperty('--px', (x * 14).toFixed(1) + 'px');
                tilt.style.setProperty('--py', (y * 10).toFixed(1) + 'px');
            });
        }, {passive:true});
    }

    // Salin teks
    $$('[data-salin]').forEach((b) => b.addEventListener('click', async () => {
        const asli = b.innerHTML;
        try { await navigator.clipboard.writeText(b.dataset.salin); b.innerHTML = '✓ Tersalin'; }
        catch { prompt('Salin tautan:', b.dataset.salin); }
        setTimeout(() => { b.innerHTML = asli; }, 1600);
    }));

    // Intip sandi + meter kekuatan
    $$('[data-intip]').forEach((b) => b.addEventListener('click', () => {
        const input = b.parentElement.querySelector('input');
        input.type = input.type === 'password' ? 'text' : 'password';
        b.classList.toggle('aktif', input.type === 'text');
    }));
    $$('[data-meter]').forEach((input) => input.addEventListener('input', () => {
        const v = input.value; let skor = 0;
        if (v.length >= 8) skor++; if (v.length >= 12) skor++;
        if (/[a-z]/i.test(v) && /\d/.test(v)) skor++; if (/[^a-z0-9]/i.test(v)) skor++;
        input.closest('.bidang').querySelector('.meter').dataset.skor = String(v ? skor : 0);
    }));

    // Info email UNESA saat daftar
    $$('[data-cek-unesa]').forEach((input) => {
        const info = input.parentElement.querySelector('[data-unesa-info]');
        const cek = () => { if (info) info.hidden = !input.value.trim().toLowerCase().endsWith('@' + input.dataset.cekUnesa); };
        input.addEventListener('input', cek); cek();
    });

    // Satu pilihan pembayaran. Detail manual muncul hanya untuk metode terpilih.
    $$('[data-bayar-manual]').forEach(form => {
        const refresh = () => {
            const metode = form.querySelector('input[name=metode]:checked')?.value;
            $$('[data-detail-metode]', form).forEach(el => { el.hidden = el.dataset.detailMetode !== metode; });
            const aksi = form.querySelector('[data-aksi-manual]');
            if (aksi) aksi.hidden = !metode;
        };
        form.addEventListener('change', refresh); refresh();
    });
    // Jika aset logo resmi belum tersedia, tetap tampilkan nama metode.
    $$('[data-logo-bayar]').forEach(img => {
        const fallback = () => img.hidden = true;
        img.addEventListener('error', fallback, {once:true});
        if (img.complete && !img.naturalWidth) fallback();
    });
    // Bayar Midtrans
    $$('[data-midtrans]').forEach((btn) => btn.addEventListener('click', async () => {
        const kanal = btn.closest('.panel')?.querySelector('input[name=kanal_bayar]:checked')?.value;
        if (!kanal) return;
        const label = btn.innerHTML; btn.disabled = true; btn.textContent = 'Memproses…';
        try {
            const res = await fetch(btn.dataset.midtrans, { method: 'POST', headers: { ...(await headerAman('POST', btn.dataset.midtrans)), 'X-CSRF-TOKEN': meta('csrf-token'), Accept: 'application/json' } });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Gagal membuat pembayaran.');
            await new Promise((ok, gagal) => {
                if (window.snap) return ok();
                const s = document.createElement('script'); s.src = data.snap_url; s.dataset.clientKey = data.client_key;
                s.onload = ok; s.onerror = () => gagal(new Error('Snap.js gagal dimuat.')); document.head.appendChild(s);
            });
            const selesai = async () => {
                btn.disabled = true; btn.textContent = 'Memeriksa pembayaran…';
                for (let i = 0; i < 4; i++) {
                    try {
                        const r = await fetch(btn.dataset.cek, { method: 'POST', headers: { ...(await headerAman('POST', btn.dataset.cek)), 'X-CSRF-TOKEN': meta('csrf-token'), Accept: 'application/json' } });
                        const d = await r.json();
                        if (d.status === 'lunas' && d.redirect) { suksesBayar(d.redirect); return; }
                    } catch (e) { /* coba lagi */ }
                    await new Promise((ok) => setTimeout(ok, 2000));
                }
                btn.disabled = false; btn.innerHTML = label;
                mulaiPolling(btn.dataset.cek, btn);
            };
            window.snap.pay(data.token, { ...(kanal ? {enabledPayments: [kanal]} : {}), language:'id', onError: () => {btn.disabled=false;btn.innerHTML=label;}, onSuccess: selesai, onPending: selesai, onClose: () => { btn.disabled = false; btn.innerHTML = label; mulaiPolling(btn.dataset.cek, btn); } });
        } catch (err) { alert(err.message); btn.disabled = false; btn.innerHTML = label; }
    }));

    // ── Auto-cek status pembayaran: polling tiap 5 detik sampai lunas ──
    let pollingJalan = false;
    function suksesBayar(url) {
        if (document.querySelector('.sukses-layar')) return;
        const o = document.createElement('div');
        o.className = 'sukses-layar'; o.setAttribute('role', 'status');
        o.innerHTML = '<div class="sukses-kartu"><span class="sukses-cek-besar">✓</span><strong>Pembayaran berhasil!</strong><small>Membuka menu mengisi undangan…</small></div>';
        document.body.appendChild(o);
        setTimeout(() => location.assign(url), 1100);
    }
    async function cekSekali(url) {
        const r = await fetch(url, { method: 'POST', headers: { ...(await headerAman('POST', url)), 'X-CSRF-TOKEN': meta('csrf-token'), Accept: 'application/json' } });
        return r.json();
    }
    function mulaiPolling(url, jangkar) {
        if (pollingJalan || !url) return;
        pollingJalan = true;
        let kotak = document.querySelector('[data-poll-cek]');
        if (!kotak && jangkar) {
            kotak = document.createElement('div');
            kotak.className = 'tunggu-bayar'; kotak.setAttribute('role', 'status');
            kotak.innerHTML = '<span class="tunggu-ikon" aria-hidden="true"><i></i><i></i><i></i></span><div><strong>Menunggu pembayaran…</strong><small>Status dicek otomatis. Begitu terbayar, kamu langsung masuk menu mengisi undangan.</small></div>';
            jangkar.closest('.bayar-aksi')?.before(kotak);
        }
        const mulai = Date.now();
        const putaran = async () => {
            if (Date.now() - mulai > 15 * 60 * 1000) { pollingJalan = false; return; }
            if (!document.hidden) {
                try {
                    const d = await cekSekali(url);
                    if (d.status === 'lunas' && d.redirect) { suksesBayar(d.redirect); return; }
                    if (d.status === 'dibatalkan') { location.reload(); return; }
                } catch (e) { /* jaringan sesaat, lanjut polling */ }
            }
            setTimeout(putaran, 5000);
        };
        setTimeout(putaran, 3000);
    }
    $$('[data-poll-cek]').forEach((el) => mulaiPolling(el.dataset.pollCek, el));

    // Tombol cek status pembayaran (pending VA/QRIS)
    $$('[data-cek-status]').forEach((btn) => btn.addEventListener('click', async () => {
        btn.disabled = true; btn.textContent = 'Memeriksa…';
        try {
            const r = await fetch(btn.dataset.cekStatus, { method: 'POST', headers: { ...(await headerAman('POST', btn.dataset.cekStatus)), 'X-CSRF-TOKEN': meta('csrf-token'), Accept: 'application/json' } });
            const d = await r.json();
            if (d.status === 'lunas' && d.redirect) { suksesBayar(d.redirect); return; }
            alert('Pembayaran belum terkonfirmasi — status tetap dicek otomatis di halaman ini.');
        } catch (e) { alert('Gagal memeriksa status. Coba lagi sebentar.'); }
        btn.disabled = false; btn.textContent = 'Cek sekarang';
    }));

    // ── Asisten AI ────────────────────────────────────────────────────────
    const panel = document.getElementById('ai-panel');
    const bukaAi = document.querySelector('[data-ai-buka]');
    if (panel && bukaAi) {
        const log = panel.querySelector('[data-ai-log]');
        const form = panel.querySelector('[data-ai-form]');
        const input = form.querySelector('input[name="pertanyaan"]');
        const atur = (buka) => {
            panel.hidden = !buka; bukaAi.setAttribute('aria-expanded', String(buka));
            document.body.classList.toggle('ai-buka', buka);
            if (buka) setTimeout(() => input.focus(), 60);
        };
        bukaAi.addEventListener('click', () => atur(panel.hidden));
        panel.querySelector('[data-ai-tutup]').addEventListener('click', () => atur(false));
        addEventListener('keydown', (e) => { if (e.key === 'Escape' && !panel.hidden) atur(false); });

        const tambah = (kelas, isi) => {
            const p = document.createElement('p'); p.className = kelas; p.textContent = isi;
            log.appendChild(p); log.scrollTop = log.scrollHeight; return p;
        };
        const tanya = async (q) => {
            tambah('ai-saya', q);
            const tunggu = tambah('ai-bot ai-ketik', '');
            tunggu.innerHTML = '<i></i><i></i><i></i>';
            try {
                const data = new FormData(form); data.set('pertanyaan', q);
                const { res, json } = await kirimAman(form, data);
                tunggu.classList.remove('ai-ketik');
                tunggu.textContent = json?.jawaban || json?.message || (res.status === 429 ? 'Terlalu banyak pertanyaan. Tunggu sebentar.' : 'Maaf, coba lagi.');
            } catch (err) {
                tunggu.classList.remove('ai-ketik'); tunggu.textContent = err.message || 'Koneksi terputus.';
            }
            log.scrollTop = log.scrollHeight;
        };
        form.addEventListener('submit', (e) => {
            e.preventDefault(); e.stopPropagation();
            const q = input.value.trim(); if (!q) return; input.value = ''; tanya(q);
        }, true);
        $$('[data-ai-cepat]', panel).forEach((b) => b.addEventListener('click', () => { b.parentElement.remove(); tanya(b.textContent); }));
    }
    // Teks utama: satu transisi ringan, berhenti saat tab tidak terlihat.
    const kata = document.querySelector('[data-kata]');
    if (kata && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const daftar = ['Mudah','Cepat','Murah']; let i=0;
        setInterval(() => {
            if (document.hidden) return;
            kata.classList.add('ganti');
            setTimeout(() => { kata.textContent=daftar[++i % daftar.length]; kata.classList.remove('ganti'); }, 320);
        }, 2300);
    }
    $$('[data-katalog]').forEach(k => {
        $$('[data-kategori]',k).forEach(b=>b.addEventListener('click',()=>{
            $$('[data-kategori]',k).forEach(t=>{ t.classList.toggle('aktif',t===b); t.setAttribute('aria-pressed',String(t===b)); });
            $$('[data-jenis]',k).forEach(t=>t.hidden=b.dataset.kategori!=='semua' && b.dataset.kategori!==t.dataset.jenis);
        }));
    });
    // Tema beranda per halaman: 8 per halaman di desktop, 4 di mobile.
    $$('[data-tema-halaman]').forEach(wrap => {
        const kartu = $$('.katalog-kartu', wrap);
        const nav = wrap.querySelector('[data-halaman-tema]');
        const grid = wrap.querySelector('.daftar-tema-halaman');
        const perHalaman = () => matchMedia('(max-width: 900px)').matches ? 4 : 8;
        let halaman = 1;
        const totalHalaman = () => Math.max(1, Math.ceil(kartu.length / perHalaman()));
        const buatTombol = (isi, tujuan, label, opsi = {}) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'halaman-tema-tombol' + (opsi.kelas ? ' ' + opsi.kelas : '');
            b.innerHTML = isi;
            b.setAttribute('aria-label', label);
            if (opsi.aktif) { b.classList.add('aktif'); b.setAttribute('aria-current', 'page'); }
            b.disabled = !!opsi.mati;
            b.addEventListener('click', () => pindah(tujuan));
            return b;
        };
        const terapkan = (animasi = false) => {
            const per = perHalaman();
            halaman = Math.min(Math.max(1, halaman), totalHalaman());
            const awal = (halaman - 1) * per;
            const akhir = Math.min(awal + per, kartu.length);
            kartu.forEach((k, i) => {
                const tampil = i >= awal && i < akhir;
                if (tampil && k.hidden) {
                    k.hidden = false;
                    if (animasi) requestAnimationFrame(() => requestAnimationFrame(() => k.classList.add('tampak')));
                    else k.classList.add('tampak');
                } else if (!tampil) k.hidden = true;
            });
            if (nav) {
                const total = totalHalaman();
                // Nomor diringkas pakai titik-titik bila banyak: 1 2 3 ... 7,
                // jendelanya mengikuti halaman aktif: 1 ... 4 5 6 ... 7.
                let nomor;
                if (total <= 5) nomor = Array.from({length: total}, (_, i) => i + 1);
                else if (halaman <= 3) nomor = [1, 2, 3, '\u2026', total];
                else if (halaman >= total - 2) nomor = [1, '\u2026', total - 2, total - 1, total];
                else nomor = [1, '\u2026', halaman - 1, halaman, halaman + 1, '\u2026', total];
                const titik = () => {
                    const s = document.createElement('span');
                    s.className = 'halaman-tema-titik'; s.textContent = '\u2026'; s.setAttribute('aria-hidden', 'true');
                    return s;
                };
                nav.replaceChildren(
                    buatTombol('<span aria-hidden="true">\u2039</span>', halaman - 1, 'Halaman sebelumnya', {kelas: 'halaman-tema-arah', mati: halaman <= 1}),
                    ...nomor.map(n => n === '\u2026' ? titik() : buatTombol(String(n), n, `Halaman ${n}`, {aktif: n === halaman})),
                    buatTombol('<span aria-hidden="true">\u203a</span>', halaman + 1, 'Halaman berikutnya', {kelas: 'halaman-tema-arah', mati: halaman >= total})
                );
                nav.hidden = total <= 1;
            }
        };
        const pindah = (tujuan) => {
            const baru = Math.min(Math.max(1, tujuan), totalHalaman());
            if (baru === halaman) return;
            halaman = baru;
            terapkan(true);
            wrap.closest('section')?.scrollIntoView({behavior: 'smooth', block: 'start'});
        };
        grid?.classList.add('halaman-siap');
        terapkan();
        let mobile = innerWidth <= 900;
        addEventListener('resize', () => {
            const kini = innerWidth <= 900;
            if (kini === mobile) return;
            const pertama = (halaman - 1) * (mobile ? 4 : 8);
            mobile = kini;
            halaman = Math.floor(pertama / perHalaman()) + 1;
            terapkan();
        });
    });
    // Label rating pada form ulasan mengikuti bintang terpilih.
    $$('.form-ulasan').forEach(f => {
        const label = f.querySelector('[data-label-rating]');
        const kata = {1: 'Kurang', 2: 'Cukup', 3: 'Bagus', 4: 'Sangat bagus', 5: 'Luar biasa'};
        const perbarui = () => {
            const v = f.querySelector('input[name="rating"]:checked')?.value;
            if (label) label.textContent = v ? `${v}/5 · ${kata[v]}` : 'Pilih bintang';
        };
        f.addEventListener('change', perbarui);
        perbarui();
    });
    // Pemilih file custom: tampilkan nama file terpilih di samping tombol.
    $$('[data-pilih-file]').forEach((input) => {
        const nama = input.closest('.pilih-file')?.querySelector('[data-nama-file]');
        if (!nama) return;
        const awal = nama.textContent;
        input.addEventListener('change', () => {
            nama.textContent = input.files?.[0]?.name || awal;
            nama.classList.toggle('ada', !!input.files?.length);
        });
    });

    // Editor tab. Data mempelai dan acara disimpan bersama.
    const studio=document.querySelector('[data-studio]');
    if(studio){
        const tabs=$$('[data-editor-tab]',studio), panels=$$('[data-editor-panel]',studio), data=studio.querySelector('[data-studio-data]');
        function pilih(id){
            if(!tabs.some(t=>t.dataset.editorTab===id)) id='mempelai';
            tabs.forEach(t=>t.setAttribute('aria-selected',String(t.dataset.editorTab===id)));
            panels.forEach(p=>p.hidden=p.dataset.editorPanel!==id);
            if(data) data.hidden=!['mempelai','acara'].includes(id);
            const url=new URL(location.href); url.searchParams.set('tab',id); history.replaceState(null,'',url);
        }
        tabs.forEach(t=>t.addEventListener('click',()=>pilih(t.dataset.editorTab)));
        // Jika field wajib ada di tab lain, tampilkan tab tersebut sebelum validasi browser.
        data?.addEventListener('invalid',e=>{ const p=e.target.closest('[data-editor-panel]'); if(p && p.hidden) pilih(p.dataset.editorPanel); },true);
        pilih(new URLSearchParams(location.search).get('tab') || 'mempelai');
    }
    const portal=document.querySelector('[data-portal]');
    if(portal){
        const input=portal.querySelector('[data-template-pesan]'), preview=portal.querySelector('[data-preview-pesan]'), rows=$$('[data-tamu]',portal);
        let selected=rows[0] || null;
        function pesan(row){
            const nama=row?.dataset.nama || 'Tamu Undangan', link=row?.dataset.link || portal.dataset.link;
            const raw=input.value.trim(); let isi=raw.replace(/\{namapasangan\}/gi,()=>portal.dataset.pasangan).replace(/\{linkundangan\}/gi,()=>link);
            if(!/\{linkundangan\}/i.test(raw)) isi+='\n\n'+link;
            return 'Yth. '+nama+'\n\n'+isi;
        }
        function update(){ preview.textContent=pesan(selected); rows.forEach(r=>{ const a=r.querySelector('[data-wa-tamu]'); if(a) a.href='https://wa.me/'+r.dataset.nomor+'?text='+encodeURIComponent(pesan(r)); }); }
        input.addEventListener('input',update); update();
        rows.forEach(r=>{
            r.querySelector('[data-preview-tamu]')?.addEventListener('click',()=>{selected=r;update();preview.scrollIntoView({block:'center',behavior:'smooth'});});
            r.querySelector('[data-copy-tamu]')?.addEventListener('click',async e=>{ const b=e.currentTarget;selected=r;update();try{await navigator.clipboard.writeText(pesan(r));b.textContent='Tersalin';setTimeout(()=>b.textContent='Salin',1200);}catch{prompt('Salin pesan:',pesan(r));}});
            r.querySelector('[data-status-tamu]')?.addEventListener('change',e=>e.target.form.requestSubmit());
        });
        const cari=portal.querySelector('[data-cari-tamu]'), filter=portal.querySelector('[data-filter-tamu]');
        const saring=()=>rows.forEach(r=>{const f=filter.value;r.hidden=!r.dataset.nama.toLowerCase().includes(cari.value.toLowerCase()) || !(f==='semua'||f==='terkirim'&&r.dataset.terkirim==='1'||f==='belum'&&r.dataset.terkirim==='0'||f==='dibuka'&&r.dataset.dibuka==='1');});
        cari.addEventListener('input',saring);filter.addEventListener('change',saring);
    }
})();
