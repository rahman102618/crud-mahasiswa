const CONFIG = {
  storageKey: "ucapan-boruto-sumire",
};
const cover = document.getElementById("cover");
const openBtn = document.getElementById("openBtn");
const guestName = document.getElementById("guestName");
const wishForm = document.getElementById("wishForm");
const wishList = document.getElementById("wishList");
const wCount = document.getElementById("wCount");
const wEmpty = document.getElementById("wEmpty");
openBtn.addEventListener("click", function () {
  cover.classList.add("hide");
  document.body.classList.remove("locked");
  window.scrollTo(0, 0);
});

