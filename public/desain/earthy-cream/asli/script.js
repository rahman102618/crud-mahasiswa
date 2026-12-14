document.addEventListener("DOMContentLoaded", function () {
    // 1. Nama tamu dirender server oleh NESATECH.

    // 2. Open Invitation Action
    const coverSection = document.getElementById("cover");
    const mainContent = document.getElementById("main-content");
    const openBtn = document.getElementById("open-invitation");
    const backsound = document.getElementById("backsound");
    const musicToggle = document.getElementById("music-toggle");
    let isPlaying = false;

    openBtn.addEventListener("click", function () {
        coverSection.classList.add("fade-out");
        setTimeout(() => {
            coverSection.style.display = "none";
            mainContent.classList.remove("d-none");
            musicToggle.classList.remove("d-none");
            // Play Audio
            backsound.play().then(() => {
                isPlaying = true;
                musicToggle.innerHTML = '<i class="fa-solid fa-music"></i>';
            }).catch(e => console.log("Audio autoplay restricted:", e));
        }, 800);
    });

    // 3. Music Toggle Control
    musicToggle.addEventListener("click", function () {
        if (isPlaying) {
            backsound.pause();
            isPlaying = false;
            musicToggle.innerHTML = '<i class="fa-solid fa-volume-xmark"></i>';
        } else {
            backsound.play();
            isPlaying = true;
            musicToggle.innerHTML = '<i class="fa-solid fa-music"></i>';
        }
    });

    // 4. Countdown Timer
    const weddingDate = new Date(window.NESA_TANGGAL || "November 15, 2026 08:00:00").getTime();
    function updateCountdown() {
        const now = new Date().getTime();
        const distance = weddingDate - now;

        if (distance > 0) {
            document.getElementById("days").textContent = Math.floor(distance / (1000 * 60 * 60 * 24));
            document.getElementById("hours").textContent = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            document.getElementById("minutes").textContent = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            document.getElementById("seconds").textContent = Math.floor((distance % (1000 * 60)) / 1000);
        }
    }
    setInterval(updateCountdown, 1000);
    updateCountdown();

    // 5. RSVP dikirim ke NESATECH (form data-aman); ucapan dirender server.
    // 6. Salin rekening ditangani nesa.js (data-salin).
});