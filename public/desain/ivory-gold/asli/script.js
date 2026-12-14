

function bukaUndangan() {
  document.getElementById("opening").style.display = "none";
  document.getElementById("kontenUtama").classList.remove("d-none");
  document.getElementById("tombolMusik").classList.remove("d-none");
  console.log("Undangan dibuka");

  putarMusik();
}

const tanggalPernikahan = new Date(window.NESA_TANGGAL || "2026-11-15T08:00:00+07:00").getTime();

function hitungMundur() {
  const sekarang = new Date().getTime();
  const selisih = tanggalPernikahan - sekarang;

  if (selisih <= 0) {
    document.getElementById("hari").textContent = "00";
    document.getElementById("jam").textContent = "00";
    document.getElementById("menit").textContent = "00";
    document.getElementById("detik").textContent = "00";
    document.getElementById("pesanCountdown").textContent = "Hari bahagia kami telah tiba!";
    return;
  }

  const hari = Math.floor(selisih / (1000 * 60 * 60 * 24));
  const jam = Math.floor((selisih / (1000 * 60 * 60)) % 24);
  const menit = Math.floor((selisih / (1000 * 60)) % 60);
  const detik = Math.floor((selisih / 1000) % 60);

  document.getElementById("hari").textContent = String(hari).padStart(2, "0");
  document.getElementById("jam").textContent = String(jam).padStart(2, "0");
  document.getElementById("menit").textContent = String(menit).padStart(2, "0");
  document.getElementById("detik").textContent = String(detik).padStart(2, "0");
}
hitungMundur();
setInterval(hitungMundur, 1000);


async function putarMusik() {
    const musik = document.getElementById("musikLatar");
    const tombol = document.getElementById("tombolMusik");

    if (!musik || !tombol) {
        console.error("Elemen musik atau tombol tidak ditemukan.");
        return;
    }

    if (musik.paused) {
        try {
            await musik.play();
            statusMusik = true;
            tombol.textContent = "♫";
        } catch (error) {
            statusMusik = false;
            console.error("Musik gagal diputar:", error);
            alert("Musik gagal diputar.");
        }
    } else {
        musik.pause();
        statusMusik = false;
        tombol.textContent = "♪";
    }
}