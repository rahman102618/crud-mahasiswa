// Tema Selaras: gerbang, animasi muncul, hitung mundur, salin, stepper, navigasi bawah.
(() => {
    'use strict';
    const body = document.body;
    const gerbang = document.querySelector('[data-gerbang]');
    const sudahBuka = (() => { try { return sessionStorage.getItem('nesa-buka:' + location.pathname) === '1'; } catch { return false; } })();
    const lompatKeHash = location.hash && document.getElementById(location.hash.slice(1));
    const musik=document.querySelector('[data-musik]');
    const kontrol=document.querySelector('[data-musik-toggle]');
    const statusMusik=()=>{if(kontrol){kontrol.hidden=false;kontrol.textContent=musik.paused?'♫':'Ⅱ';kontrol.setAttribute('aria-label',musik.paused?'Putar musik':'Jeda musik');}};
    kontrol?.addEventListener('click',()=>{if(musik.paused) musik.play().catch(()=>{}); else musik.pause();});
    musik?.addEventListener('play',statusMusik);musik?.addEventListener('pause',statusMusik);

    const buka = (langsung) => {
        if (!gerbang) return;
        gerbang.classList.add('terbuka');
        body.classList.remove('terkunci');
        statusMusik();
        if (!langsung && musik) musik.play().catch(()=>{});
        try { sessionStorage.setItem('nesa-buka:' + location.pathname, '1'); } catch { /* abaikan */ }
        if (langsung) gerbang.style.transition = 'none';
        setTimeout(() => gerbang.setAttribute('hidden', ''), langsung ? 0 : 1100);
    };

    if (gerbang && !body.classList.contains('mini')) {
        if (sudahBuka || lompatKeHash || document.querySelector('[data-toast]')) {
            buka(true);
        } else {
            body.classList.add('terkunci');
        }
        gerbang.querySelector('[data-buka]')?.addEventListener('click', () => buka(false));
    }

    // Animasi muncul saat discroll
    const amati = new IntersectionObserver((entri) => {
        entri.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('tampak'); amati.unobserve(e.target); } });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
    document.querySelectorAll('[data-muncul]').forEach((el) => amati.observe(el));

    // Hitung mundur
    const hm = document.querySelector('[data-hitung-mundur]');
    if (hm) {
        const target = new Date(hm.dataset.hitungMundur).getTime();
        const sel = { h: hm.querySelector('[data-h]'), j: hm.querySelector('[data-j]'), m: hm.querySelector('[data-m]'), d: hm.querySelector('[data-d]') };
        const set = (el, v) => { const t = String(v).padStart(2, '0'); if (el.textContent !== t) { el.textContent = t; el.classList.remove('ganti'); void el.offsetWidth; el.classList.add('ganti'); } };
        const tick = () => {
            let s = Math.max(0, Math.floor((target - Date.now()) / 1000));
            set(sel.h, Math.floor(s / 86400)); s %= 86400;
            set(sel.j, Math.floor(s / 3600)); s %= 3600;
            set(sel.m, Math.floor(s / 60)); set(sel.d, s % 60);
        };
        tick(); setInterval(tick, 1000);
    }

    // Salin nomor rekening
    document.querySelectorAll('[data-salin]').forEach((b) => b.addEventListener('click', async () => {
        const asli = b.innerHTML;
        try { await navigator.clipboard.writeText(b.dataset.salin); b.textContent = 'Tersalin ✓'; }
        catch { b.textContent = b.dataset.salin; }
        setTimeout(() => { b.innerHTML = asli; }, 1800);
    }));

    // Stepper jumlah orang
    document.querySelectorAll('.stepper').forEach((s) => {
        const input = s.querySelector('input');
        const ubah = (d) => { input.value = Math.min(+input.max, Math.max(+input.min, (+input.value || 1) + d)); };
        s.querySelector('[data-kurang]').addEventListener('click', () => ubah(-1));
        s.querySelector('[data-tambah]').addEventListener('click', () => ubah(1));
    });

    // Navigasi bawah
    const nav = document.querySelector('[data-nav-bawah]');
    if (nav) {
        const link = [...nav.querySelectorAll('a')];
        const bagian = link.map((a) => document.querySelector(a.getAttribute('href'))).filter(Boolean);
        const cek = () => {
            nav.classList.toggle('tampak', window.scrollY > window.innerHeight * 0.6);
            let aktif = 0;
            bagian.forEach((b, i) => { if (b.getBoundingClientRect().top < window.innerHeight * 0.45) aktif = i; });
            link.forEach((a, i) => a.classList.toggle('aktif', i === aktif));
        };
        addEventListener('scroll', cek, { passive: true }); cek();
    }
})();
