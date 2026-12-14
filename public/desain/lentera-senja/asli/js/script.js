"use strict";

/* ---------- Konfigurasi ---------- */
const CONFIG = {
    // Akad nikah: 20 Desember 2026, 09.00 WIB
    weddingDate: new Date(window.NESA_TANGGAL || "2026-12-20T09:00:00+07:00"),
    maxGuests: 5,
    openDelayMs: 900,
    storageKeys: {
        rsvp: "arka-naraya:rsvp",
        wishes: "arka-naraya:wishes",
    },
    // Ucapan contoh agar daftar tidak kosong saat pertama dibuka
    sampleWishes: [
        { name: "Keluarga Besar", message: "Semoga lentera kalian selalu menyala, di senja maupun malam.", date: "2026-10-01" },
        { name: "Sahabat Kampus", message: "Akhirnya! Selamat menempuh hidup baru, jangan lupa traktir kopi manis.", date: "2026-10-02" },
    ],
};

const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

/* ---------- Helper ---------- */
const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

/** Baca dan tulis localStorage dengan aman (bisa gagal di mode privat). */
const storage = {
    read(key, fallback) {
        try {
            const raw = localStorage.getItem(key);
            return raw ? JSON.parse(raw) : fallback;
        } catch {
            return fallback;
        }
    },
    write(key, value) {
        try {
            localStorage.setItem(key, JSON.stringify(value));
        } catch {
            /* penyimpanan penuh atau diblokir: abaikan, fitur tetap jalan */
        }
    },
};

/** Tampilkan pesan singkat memakai Toast Bootstrap. */
function showToast(message) {
    const toastEl = $("#appToast");
    $("#appToastBody").textContent = message;
    bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 4000 }).show();
}

/** Format tanggal ISO (YYYY-MM-DD) menjadi "1 Oktober 2026". */
function formatDate(isoDate) {
    return new Date(`${isoDate}T00:00:00`).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
}

/* ---------- F1: Nama tamu dari URL (?to=Nama) ---------- */
function initGuestName() {
    const name = new URLSearchParams(window.location.search).get("to");
    if (!name) return;
    const cleaned = name.trim().slice(0, 40);
    if (cleaned) $("#guestName").textContent = cleaned; // textContent: aman dari HTML
}

/* ---------- F2: Musik latar ---------- */
const music = {
    audio: null,
    button: null,
    icon: null,

    init() {
        this.audio = $("#bgMusic");
        this.button = $("#musicBtn");
        this.icon = $("#musicIcon");

        this.button.addEventListener("click", () => this.toggle());
        this.audio.addEventListener("play", () => this.render(true));
        this.audio.addEventListener("pause", () => this.render(false));
        this.audio.addEventListener("error", () => {
            this.render(false);
            showToast("File musik belum ditemukan di assets/audio/lentera.mp3.");
        });
    },

    /** Dipanggil dari klik tombol cover, sehingga lolos aturan autoplay browser. */
    async start() {
        this.button.hidden = false;
        try {
            await this.audio.play();
        } catch {
            showToast("Musik belum bisa diputar. Tekan tombol musik di pojok kanan bawah.");
        }
    },

    toggle() {
        if (this.audio.paused) {
            this.audio.play().catch(() => showToast("Musik tidak dapat diputar."));
        } else {
            this.audio.pause();
        }
    },

    render(isPlaying) {
        this.button.classList.toggle("is-playing", isPlaying);
        this.button.setAttribute("aria-pressed", String(isPlaying));
        this.button.setAttribute("aria-label", isPlaying ? "Jeda musik latar" : "Putar musik latar");
        this.icon.setAttribute("href", isPlaying ? "#i-pause" : "#i-play");
    },
};

/* ---------- F1: Cover "Nyalakan Lentera" ---------- */
function initCover() {
    const cover = $("#cover");
    const invitation = $("#invitation");

    $("#openBtn").addEventListener("click", () => {
        $("#openBtn").disabled = true;
        cover.classList.add("is-lit");
        music.start();

        setTimeout(() => {
            cover.classList.add("is-open");
            document.body.classList.remove("is-locked");
            invitation.removeAttribute("inert");
        }, prefersReducedMotion ? 0 : CONFIG.openDelayMs);
    });

    // Setelah cover bergeser keluar, sembunyikan sepenuhnya dari pembaca layar
    cover.addEventListener("transitionend", (event) => {
        if (event.target === cover && cover.classList.contains("is-open")) {
            cover.hidden = true;
            $("#hero").scrollIntoView();
        }
    });
}

/* ---------- F4: Countdown ---------- */
function initCountdown() {
    const fields = {
        days: $("#cdDays"),
        hours: $("#cdHours"),
        minutes: $("#cdMinutes"),
        seconds: $("#cdSeconds"),
    };
    const message = $("#cdMessage");
    const pad = (value) => String(value).padStart(2, "0");

    function tick() {
        const remaining = CONFIG.weddingDate - Date.now();

        if (remaining <= 0) {
            Object.values(fields).forEach((el) => (el.textContent = "00"));
            message.textContent = "Hari bahagia telah tiba. Terima kasih sudah hadir!";
            return false;
        }

        const totalSeconds = Math.floor(remaining / 1000);
        fields.days.textContent = pad(Math.floor(totalSeconds / 86400));
        fields.hours.textContent = pad(Math.floor((totalSeconds % 86400) / 3600));
        fields.minutes.textContent = pad(Math.floor((totalSeconds % 3600) / 60));
        fields.seconds.textContent = pad(totalSeconds % 60);
        return true;
    }

    if (!tick()) return;
    const timer = setInterval(() => {
        if (!tick()) clearInterval(timer);
    }, 1000);
}

/* ---------- F11: Animasi muncul saat scroll ---------- */
function initReveal() {
    const items = $$(".reveal");

    if (!("IntersectionObserver" in window) || prefersReducedMotion) {
        items.forEach((el) => el.classList.add("is-visible"));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add("is-visible");
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.15 });

    items.forEach((el) => observer.observe(el));
}

/* ---------- F14: Bintang berkedip ---------- */
function initStars() {
    $$("[data-stars]").forEach((layer) => {
        const count = Number(layer.dataset.stars);
        const fragment = document.createDocumentFragment();

        for (let i = 0; i < count; i += 1) {
            const star = document.createElement("span");
            star.className = "star";
            star.style.cssText = [
                `left:${Math.random() * 100}%`,
                `top:${Math.random() * 100}%`,
                `--size:${(1 + Math.random() * 2.5).toFixed(1)}px`,
                `--duration:${(2 + Math.random() * 4).toFixed(1)}s`,
                `--delay:${(Math.random() * 4).toFixed(1)}s`,
            ].join(";");
            fragment.appendChild(star);
        }
        layer.appendChild(fragment);
    });
}

/* ---------- F10: Galeri (kisi -> carousel di dalam modal) ---------- */
function initGallery() {
    const tiles = $$(".gallery-tile");
    const modalEl = $("#galleryModal");
    const inner = $("#galleryCarouselInner");
    const carouselEl = $("#galleryCarousel");
    const caption = $("#galleryCaption");

    // Slide dibuat dari kisi agar gambar dan keterangan cukup ditulis sekali di HTML
    tiles.forEach((tile) => {
        const source = $("img", tile);
        const item = document.createElement("div");
        const image = document.createElement("img");

        item.className = "carousel-item";
        item.dataset.caption = tile.dataset.caption;
        image.src = source.src;
        image.alt = source.alt;
        image.className = "d-block";
        item.appendChild(image);
        inner.appendChild(item);
    });

    const carousel = bootstrap.Carousel.getOrCreateInstance(carouselEl, { ride: false, wrap: true });
    const slides = $$(".carousel-item", inner);

    // Indikator (titik) carousel dibuat otomatis dari jumlah slide
    const indicatorsWrap = document.createElement("div");
    indicatorsWrap.className = "carousel-indicators";
    slides.forEach((slide, index) => {
        const indicator = document.createElement("button");
        indicator.type = "button";
        indicator.className = "carousel-indicator";
        indicator.dataset.bsSlideTo = String(index);
        indicator.setAttribute("data-bs-target", "#galleryCarousel");
        indicator.setAttribute("aria-label", `Slide ${index + 1} dari ${slides.length}`);
        indicator.classList.toggle("active", index === 0);
        indicator.setAttribute("aria-current", index === 0 ? "true" : "false");
        indicatorsWrap.appendChild(indicator);
    });
    carouselEl.insertBefore(indicatorsWrap, carouselEl.querySelector(".carousel-control-prev"));

    const syncIndicators = (index) => {
        $$(".carousel-indicator", carouselEl).forEach((el, i) => {
            el.classList.toggle("active", i === index);
            el.setAttribute("aria-current", i === index ? "true" : "false");
        });
    };

    const showCaption = (index) => {
        caption.textContent = slides[index].dataset.caption;
    };

    // relatedTarget = kisi yang diklik; tampilkan slide dengan urutan yang sama
    modalEl.addEventListener("show.bs.modal", (event) => {
        const selected = Math.max(tiles.indexOf(event.relatedTarget), 0);
        slides.forEach((slide, index) => slide.classList.toggle("active", index === selected));
        showCaption(selected);
        syncIndicators(selected);
    });

    carouselEl.addEventListener("slide.bs.carousel", (event) => {
        showCaption(event.to);
        syncIndicators(event.to);
    });

    // Navigasi panah keyboard saat modal terbuka
    modalEl.addEventListener("keydown", (event) => {
        if (event.key === "ArrowLeft") carousel.prev();
        if (event.key === "ArrowRight") carousel.next();
    });
}

/* ---------- Validasi form (Bootstrap) ---------- */
function validateForm(form) {
    form.classList.add("was-validated");
    return form.checkValidity();
}

/* ---------- F7: RSVP ---------- */
function initRsvp() {
    const form = $("#rsvpForm");
    if (!form) return;
    const attendance = $("#rsvpAttendance");
    const countGroup = $("#guestCountGroup");
    const countInput = $("#rsvpCount");
    const status = $("#rsvpStatus");

    // Jumlah tamu hanya relevan jika hadir
    function syncCountField() {
        const isAttending = attendance.value !== "tidak_hadir";
        countGroup.hidden = !isAttending;
        countInput.required = isAttending;
        countInput.max = String(CONFIG.maxGuests);
    }

    attendance.addEventListener("change", syncCountField);
    syncCountField();

    form.addEventListener("submit", (event) => { if (!validateForm(form)) event.preventDefault(); });
}

/* ---------- F12: Ucapan dan doa (daftar dari server NESATECH) ---------- */
function initWishes() {
    const form = $("#wishForm");
    const textarea = $("#wishText");
    const counter = $("#wishCounter");
    if (!form || !textarea) return;
    textarea.addEventListener("input", () => {
        counter.textContent = `${textarea.value.length} / ${textarea.maxLength}`;
    });
    form.addEventListener("submit", (event) => { if (!validateForm(form)) event.preventDefault(); });
}

/* ---------- F13: Salin ke clipboard ---------- */
function initCopyButtons() {
    $$("[data-copy]").forEach((button) => {
        button.addEventListener("click", async () => {
            const text = $(button.dataset.copy).textContent.trim();
            try {
                await navigator.clipboard.writeText(text);
                showToast("Berhasil disalin.");
            } catch {
                showToast("Gagal menyalin. Salin secara manual ya.");
            }
        });
    });
}

/* ---------- Navbar: tutup menu HP setelah memilih tautan + highlight aktif ---------- */
function initNavbar() {
    const menu = $("#navLinks");
    const navEl = $("#mainNav");
    const links = $$(".nav-link", menu);

    // Tutup menu HP setelah memilih tautan
    links.forEach((link) => {
        link.addEventListener("click", () => {
            if (menu.classList.contains("show")) {
                bootstrap.Collapse.getOrCreateInstance(menu).hide();
            }
        });
    });

    // Highlight tautan aktif + shadow navbar saat scroll (1 listener)
    const sectionIds = [
        "hero", "couple", "story", "event", "gallery", "rsvp", "wishes", "closing",
    ];
    const onScroll = () => {
        // Shadow navbar
        if (navEl) navEl.classList.toggle("scrolled", window.scrollY > 10);

        // Highlight link aktif
        const pos = window.scrollY + 120;
        let currentId = null;
        for (const id of sectionIds) {
            const el = document.getElementById(id);
            if (!el) continue;
            const top = el.getBoundingClientRect().top + window.scrollY;
            if (top <= pos) currentId = id;
        }
        if (!currentId) return;
        links.forEach((link) => {
            const href = link.getAttribute("href") || "";
            link.classList.toggle("active", href === `#${currentId}`);
        });
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();
}

/* ---------- Mulai ---------- */
document.documentElement.classList.add("js");

document.addEventListener("DOMContentLoaded", () => {
    music.init();
    initCover();
    initStars();
    initCountdown();
    initReveal();
    initGallery();
    initRsvp();
    initWishes();
    initCopyButtons();
    initNavbar();
});
