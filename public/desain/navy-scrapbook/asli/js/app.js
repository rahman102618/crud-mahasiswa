const $ = (selector) => document.querySelector(selector);
const NESA = window.NESA_TEMA || {};
const eventStart = new Date(NESA.target);
const eventEnd = new Date(NESA.selesai);

function updateCountdown() {
  const now = Date.now();
  const remaining = Math.max(0, eventStart.getTime() - now);
  const units = [
    Math.floor(remaining / 86400000),
    Math.floor(remaining / 3600000) % 24,
    Math.floor(remaining / 60000) % 60,
    Math.floor(remaining / 1000) % 60,
  ];
  ["days", "hours", "minutes", "seconds"].forEach((id, index) => {
    $(`#${id}`).textContent = String(units[index]).padStart(2, "0");
  });
  if (now >= eventStart.getTime()) {
    $("#countdown-status").textContent = now < eventEnd.getTime()
      ? "Hari bahagia kami telah tiba. Sampai jumpa di sana! ♡"
      : "Hari istimewa telah berlalu. Terima kasih untuk setiap doa dan kehadiranmu. ♡";
    $("#countdown").setAttribute("aria-label", now < eventEnd.getTime() ? "Acara sedang berlangsung." : "Acara telah selesai.");
  }
}
updateCountdown();
setInterval(updateCountdown, 1000);

$("#save-date").addEventListener("click", () => {
  const utc = (date) => date.toISOString().replace(/[-:]/g, "").replace(/\.\d{3}/, "");
  const calendar = [
    "BEGIN:VCALENDAR", "VERSION:2.0", "PRODID:-//NESATECH//Undangan//ID",
    "CALSCALE:GREGORIAN", "BEGIN:VEVENT", `UID:undangan-${eventStart.getTime()}@nesatech.local`,
    `DTSTAMP:${utc(new Date())}`, `DTSTART:${utc(eventStart)}`, `DTEND:${utc(eventEnd)}`,
    `SUMMARY:Wedding Scrapbook — ${NESA.wanita} & ${NESA.pria}`,
    `LOCATION:${String(NESA.venue || "").replace(/,/g, "\\,")}`,
    "DESCRIPTION:Undangan pernikahan.",
    "END:VEVENT", "END:VCALENDAR", "",
  ].join("\r\n");
  const url = URL.createObjectURL(new Blob([calendar], { type: "text/calendar;charset=utf-8" }));
  const link = document.createElement("a");
  link.href = url;
  link.download = "undangan-pernikahan.ics";
  document.body.append(link);
  link.click();
  link.remove();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
  $("#calendar-status").textContent = "Buka file kalender yang diunduh untuk menyimpan tanggal.";
});

const music = $("#background-music");
const musicButtons = document.querySelectorAll("[data-music-toggle]");
function syncMusic() {
  const playing = !music.paused;
  musicButtons.forEach((button) => {
    button.setAttribute("aria-pressed", String(playing));
    button.setAttribute("aria-label", playing ? "Jeda musik instrumental" : "Putar musik instrumental");
  });
  $("#music-label").textContent = playing ? "Musik menyala" : "Putar musik";
  $("#playlist-label").textContent = playing ? "Jeda cerita kita" : "Putar cerita kita";
  $("#playlist-icon").textContent = playing ? "Ⅱ" : "▶";
}
async function toggleMusic() {
  if (music.paused) {
    try { music.volume = 0.3; await music.play(); }
    catch (error) { if (error.name !== "AbortError") $("#music-label").textContent = "Coba putar lagi"; }
  } else music.pause();
}
musicButtons.forEach((button) => button.addEventListener("click", toggleMusic));
music.addEventListener("play", syncMusic);
music.addEventListener("pause", syncMusic);
music.addEventListener("error", () => {
  $("#music-label").textContent = "Musik tidak tersedia";
  $("#playlist-label").textContent = "Musik tidak tersedia";
});
const formatTime = (seconds) => `${Math.floor(seconds / 60)}:${String(Math.floor(seconds % 60)).padStart(2, "0")}`;
music.addEventListener("loadedmetadata", () => { if (Number.isFinite(music.duration)) $("#track-duration").textContent = formatTime(music.duration); });
music.addEventListener("timeupdate", () => {
  $("#track-current").textContent = formatTime(music.currentTime);
  $("#music-progress").value = music.duration > 0 ? music.currentTime / music.duration : 0;
});

const photoDialog = $("#photo-dialog");
const photoButtons = [...document.querySelectorAll(".gallery-photo")];
let photoIndex = 0;
function showPhoto(index) {
  photoIndex = (index + photoButtons.length) % photoButtons.length;
  const selected = photoButtons[photoIndex];
  const dp = $("#dialog-photo"); dp.className = `photo photo-${selected.dataset.photo}`; dp.style.backgroundImage = selected.querySelector(".photo")?.style.backgroundImage || "";
  $("#dialog-photo").setAttribute("aria-label", selected.dataset.caption);
  $("#dialog-caption").textContent = selected.dataset.caption;
  $("#photo-counter").textContent = `0${photoIndex + 1} / 04`;
}
function openDialog(dialog) { dialog.showModal(); document.body.classList.add("dialog-open"); }
photoButtons.forEach((button, index) => button.addEventListener("click", () => { showPhoto(index); openDialog(photoDialog); }));
$("#previous-photo").addEventListener("click", () => showPhoto(photoIndex - 1));
$("#next-photo").addEventListener("click", () => showPhoto(photoIndex + 1));
photoDialog.addEventListener("keydown", (event) => {
  if (event.key === "ArrowLeft") { event.preventDefault(); showPhoto(photoIndex - 1); }
  if (event.key === "ArrowRight") { event.preventDefault(); showPhoto(photoIndex + 1); }
});
$("#open-letter").addEventListener("click", () => openDialog($("#letter-dialog")));
document.querySelectorAll("dialog").forEach((dialog) => {
  dialog.querySelector(".dialog-close").addEventListener("click", () => dialog.close());
  dialog.addEventListener("click", (event) => {
    const bounds = dialog.getBoundingClientRect();
    if (event.target === dialog && (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom)) dialog.close();
  });
  dialog.addEventListener("close", () => document.body.classList.remove("dialog-open"));
});

const form = $("#rsvp-form");
const attendance = $("#attendance");
const guestCount = $("#guest-count");
function syncGuests() {}
attendance.addEventListener("change", syncGuests);
$("#message").addEventListener("input", () => { $("#message-count").textContent = `${$("#message").value.length} / 350`; });

$("#refresh-wishes")?.addEventListener("click", () => location.reload());
$("#refresh-attendees")?.addEventListener("click", () => location.reload());

if ("IntersectionObserver" in window && !matchMedia("(prefers-reduced-motion: reduce)").matches) {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) { entry.target.classList.add("visible"); observer.unobserve(entry.target); }
    });
  }, { threshold: 0.08 });
  document.querySelectorAll(".reveal").forEach((element) => observer.observe(element));
  document.documentElement.classList.add("js-ready");
}
