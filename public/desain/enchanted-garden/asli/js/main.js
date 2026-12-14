window.WEDDING_CONFIG = window.NESATECH_TEMA_CONFIG || {};
(() => {
  "use strict";
  const config = window.WEDDING_CONFIG.music;
  const audio = document.getElementById("weddingMusic");
  const control = document.getElementById("musicControl");
  const indicator = document.getElementById("musicIndicator");
  const notice = document.getElementById("musicNotice");
  const message = document.getElementById("musicMessage");
  let localObjectUrl = null;
  let pendingPlay = false;
  audio.volume = Math.min(1, Math.max(0, config.volume));
  function synchronize() {
    const playing = !audio.paused && !audio.ended && !audio.error;
    control.classList.toggle("is-playing", playing);
    control.setAttribute("aria-pressed", String(playing));
    control.setAttribute("aria-label", playing ? "Jeda musik latar" : "Putar musik latar");
    indicator.textContent = playing ? "" : "▶";
  }
  function showNotice(text) {
    message.textContent = text;
    notice.hidden = false;
  }
  async function play() {
    if (pendingPlay) return;
    if (!audio.getAttribute("src")) {
      showNotice("Musik undangan belum tersedia.");
      return;
    }
    pendingPlay = true;
    try {
      await audio.play();
      notice.hidden = true;
    } catch (error) {
      if (error.name !== "AbortError") showNotice("Musik belum dapat diputar. Coba tekan piringan lagi atau pilih berkas audio yang didukung browser.");
      synchronize();
    } finally {
      pendingPlay = false;
    }
  }
  function start() {
    control.hidden = false;
    if (config.available && !audio.getAttribute("src")) audio.src = config.src;
    void play();
  }
  control.addEventListener("click", () => {
    if (audio.paused) void play();
    else audio.pause();
  });
  ["playing", "pause", "ended", "waiting", "emptied"].forEach(event => audio.addEventListener(event, () => {
    if (event === "waiting") control.classList.remove("is-playing");
    else synchronize();
  }));
  audio.addEventListener("error", () => {
    synchronize();
    showNotice("Berkas musik tidak ditemukan atau formatnya belum didukung.");
  });
  document.getElementById("dismissMusicNotice").addEventListener("click", () => { notice.hidden = true; });
  window.WeddingMusic = { start };
})();
(() => {
  "use strict";
  const cover = document.getElementById("cover");
  const content = document.getElementById("invitationContent");
  const openButton = document.getElementById("openInvitation");
  let opened = false;
  let revealObserver;
  function initializeReveals() {
    if (!("IntersectionObserver" in window) || matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    document.body.classList.add("js-reveal");
    revealObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add("is-visible");
        revealObserver.unobserve(entry.target);
      });
    }, { threshold: 0.1, rootMargin: "0px 0px -40px 0px" });
    setTimeout(() => {
      document.querySelectorAll(".reveal").forEach(element => revealObserver.observe(element));
    }, 280);
  }
  function initializeNavigation() {
    if (!("IntersectionObserver" in window)) return;
    const links = [...document.querySelectorAll(".desktop-nav a, .bottom-nav a")];
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        links.forEach(link => {
          const active = link.hash === "#" + entry.target.id;
          link.classList.toggle("is-active", active);
          if (active) link.setAttribute("aria-current", "location");
          else link.removeAttribute("aria-current");
        });
      });
    }, { rootMargin: "-10% 0px -60% 0px", threshold: 0 });
    document.querySelectorAll(".section-anchor").forEach(section => observer.observe(section));
  }
  openButton.addEventListener("click", () => {
    if (opened) return;
    opened = true;
    window.WeddingMusic.start();
    document.body.classList.remove("locked");
    content.inert = false;
    content.removeAttribute("aria-hidden");
    window.scrollTo({ top: 0, behavior: "instant" });
    window.dispatchEvent(new Event("wedding:opened"));
    cover.classList.add("is-opening");
    cover.setAttribute("aria-hidden", "true");
    initializeReveals();
    initializeNavigation();
    const finish = () => {
      cover.hidden = true;
      const heading = document.querySelector(".hero-title");
      heading.tabIndex = -1;
      heading.focus({ preventScroll: true });
    };
    window.setTimeout(finish, matchMedia("(prefers-reduced-motion: reduce)").matches ? 0 : 1080);
  });
})();
(() => {
  "use strict";
  const attendance = document.getElementById("rsvpAttendance");
  const countInput = document.getElementById("rsvpCount");
  const wishText = document.getElementById("wishText");
  function toggleCount() {
    if (!attendance || !countInput) return;
    const attending = attendance.value !== "tidak_hadir";
    document.getElementById("guestCountField").hidden = !attending;
    countInput.disabled = !attending;
    countInput.required = attending;
  }
  if (attendance) { attendance.addEventListener("change", toggleCount); toggleCount(); }
  if (wishText) {
    const updateCounter = () => { document.getElementById("wishCounter").textContent = wishText.value.length + " / 350"; };
    wishText.addEventListener("input", updateCounter); updateCounter();
  }
})();
(() => {
  "use strict";
  const config = window.WEDDING_CONFIG;
  const reduceMotion = matchMedia("(prefers-reduced-motion: reduce)");
  function make(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }
  function validDate(value) { return Boolean(value) && Number.isFinite(Date.parse(value)); }
  const format = (value, options) => new Intl.DateTimeFormat("id-ID", {timeZone:config.timeZone, ...options}).format(new Date(value));
  const longDate = value => validDate(value) ? format(value,{weekday:"long",day:"numeric",month:"long",year:"numeric"}) : "Tanggal akan diumumkan";
  const time = value => validDate(value) ? format(value,{hour:"2-digit",minute:"2-digit",hourCycle:"h23"}).replace(".",":") : "";
  function safeUrl(value) {
    try { const url = new URL(value); return ["http:","https:"].includes(url.protocol) ? url.href : null; }
    catch { return null; }
  }
  function externalLink(value, label, classes) {
    const link = make("a",classes,label);link.href=value;link.target="_blank";link.rel="noopener noreferrer";return link;
  }
  document.querySelectorAll("[data-bind]").forEach(node => {
    const value = node.dataset.bind.split(".").reduce((object,key)=>object?.[key],config);
    if (typeof value === "string") node.textContent=value;
  });
  document.querySelectorAll("[data-date]").forEach(node => {
    node.textContent=longDate(config.ceremony.start);
    if (validDate(config.ceremony.start)) node.setAttribute("datetime",config.ceremony.start);
  });
  const paths={
    envelope:["M3 5h18v14H3z","m3 6 9 7 9-7"],home:["m3 10 9-7 9 7","M5 9v12h14V9","M9 21v-8h6v8"],
    heart:["M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"],
    calendar:["M4 5h16v16H4z","M8 3v4m8-4v4M4 10h16M8 14h2m4 0h2m-8 3h2"],
    image:["M3 3h18v18H3z","m3 17 6-6 5 5 3-3 4 4","M16 7h.01"],
    gift:["M3 8h18v4H3zM5 12v9h14v-9M12 8v13","M12 8C5 8 5 2 8 3s4 5 4 5Zm0 0c7 0 7-6 4-5s-4 5-4 5Z"],
    video:["M3 6h12v12H3z","m15 10 6-3v10l-6-3"],info:["M12 8h.01M12 11v6","M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0"],
    rings:["M14 13a6 6 0 1 1-12 0 6 6 0 0 1 12 0","M22 13a6 6 0 1 1-12 0 6 6 0 0 1 12 0","m7 5 2-3h6l2 3"],
    copy:["M8 8h12v13H8z","M16 8V3H3v13h5"]
  };
  function icon(name) {
    const span=make("span","icon");span.setAttribute("aria-hidden","true");
    const svg=document.createElementNS("http://www.w3.org/2000/svg","svg");
    Object.entries({viewBox:"0 0 24 24",fill:"none",stroke:"currentColor","stroke-width":"1.4","stroke-linecap":"round","stroke-linejoin":"round"}).forEach(([key,value])=>svg.setAttribute(key,value));
    (paths[name]||paths.heart).forEach(d=>{const path=document.createElementNS(svg.namespaceURI,"path");path.setAttribute("d",d);svg.append(path);});span.append(svg);return span;
  }
  document.querySelectorAll("[data-icon]").forEach(node=>{node.setAttribute("aria-hidden","true");node.replaceChildren(icon(node.dataset.icon).firstChild);});
  config.events.forEach((event,index)=>{
    const column=make("div","col-md-6 event-column reveal"+(config.events.length===1?" mx-auto":""));
    const card=make("article","event-card");
    const dateBox=make("div","event-date");
    dateBox.append(make("strong","",longDate(event.start)));
    dateBox.append(make("p","",validDate(event.start)?time(event.start)+(validDate(event.end)?" – "+time(event.end):"")+" "+config.timeZoneLabel:"Waktu acara akan diinformasikan"));
    card.append(icon(index?"heart":"rings"),make("p","event-index",event.label||(index?"THE RECEPTION":"THE SACRED PROMISE")),make("h3","",event.title),dateBox,make("h4","",event.venue),make("p","address",event.address));
    const map=safeUrl(event.mapsUrl);
    if(map)card.append(externalLink(map,"Buka Google Maps ↗","button button-dark"));
    else card.append(make("p","location-note","Tautan lokasi akan tersedia setelah alamat dikonfirmasi."));
    column.append(card);document.getElementById("eventCards").append(column);
  });
  let countdownTimer;
  function tick(){
    if(!validDate(config.ceremony.start)){
      document.getElementById("countdownMessage").textContent="Tanggal istimewa kami akan segera diumumkan.";return;
    }
    const remaining=Math.max(0,Date.parse(config.ceremony.start)-Date.now());
    const total=Math.floor(remaining/1000);
    const units={days:Math.floor(total/86400),hours:Math.floor(total/3600)%24,minutes:Math.floor(total/60)%60,seconds:total%60};
    Object.entries(units).forEach(([id,value])=>{document.getElementById(id).textContent=String(value).padStart(2,"0");});
    document.getElementById("countdownMessage").textContent=remaining?longDate(config.ceremony.start)+" · "+time(config.ceremony.start)+" "+config.timeZoneLabel:"Hari bahagia telah tiba. Terima kasih atas cinta dan doa yang mengiringi.";
    if(!remaining&&countdownTimer)clearInterval(countdownTimer);
  }
  tick();
  if(validDate(config.ceremony.start)&&Date.parse(config.ceremony.start)>Date.now())countdownTimer=setInterval(tick,1000);
  document.addEventListener("visibilitychange",()=>{if(!document.hidden)tick();});
  const calendarButton=document.getElementById("saveCalendar");calendarButton.hidden=!config.calendarUrl;
  calendarButton.addEventListener("click",()=>{ if(config.calendarUrl) window.open(config.calendarUrl,"_blank","noopener,noreferrer"); });
  const modalNode=document.getElementById("galleryModal");
  const modal=window.bootstrap?.Modal?new bootstrap.Modal(modalNode):null;
  let currentPhoto=0;
  function showPhoto(index){
    currentPhoto=(index+config.gallery.length)%config.gallery.length;
    const photo=config.gallery[currentPhoto];const image=document.getElementById("lightboxImage");image.src=photo.src;image.alt=photo.alt;
    document.getElementById("galleryCaption").textContent=String(currentPhoto+1).padStart(2,"0")+" / "+String(config.gallery.length).padStart(2,"0")+" — "+photo.caption;
  }
  config.gallery.forEach((photo,index)=>{
    const button=make("button","gallery-item reveal");button.type="button";button.setAttribute("aria-label","Lihat foto: "+photo.alt);
    const image=make("img");image.src=photo.src;image.alt=photo.alt;image.loading="lazy";image.width=768;image.height=1024;if(photo.position)image.style.objectPosition=photo.position;
    button.append(image);button.addEventListener("click",()=>{if(modal){showPhoto(index);modal.show(button);}else window.open(photo.src,"_blank","noopener,noreferrer");});
    document.getElementById("galleryGrid").append(button);
  });
  document.getElementById("previousPhoto").addEventListener("click",()=>showPhoto(currentPhoto-1));
  document.getElementById("nextPhoto").addEventListener("click",()=>showPhoto(currentPhoto+1));
  modalNode.addEventListener("keydown",event=>{if(event.key==="ArrowRight")showPhoto(currentPhoto+1);if(event.key==="ArrowLeft")showPhoto(currentPhoto-1);});
  let touchStart=null;
  modalNode.addEventListener("touchstart",event=>{touchStart=event.changedTouches[0].clientX;},{passive:true});
  modalNode.addEventListener("touchend",event=>{if(touchStart===null)return;const delta=event.changedTouches[0].clientX-touchStart;if(Math.abs(delta)>45)showPhoto(currentPhoto+(delta<0?1:-1));touchStart=null;},{passive:true});
  const rail=document.getElementById("storyRail");
  config.story.forEach((chapter,index)=>{
    const card=make("article","story-card");
    const photo=make("div","story-photo");const image=make("img");image.src=chapter.photo;image.alt="Ilustrasi bab cerita "+(index+1);image.loading="lazy";image.width=900;image.height=600;
    photo.append(image,make("span","chapter-number",String(index+1).padStart(2,"0")));
    const copy=make("div","story-copy");copy.append(make("p","eyebrow",chapter.label),make("h3","",chapter.title),make("p","",chapter.text));card.append(photo,copy);rail.append(card);
  });
  const behavior=()=>reduceMotion.matches?"instant":"smooth";
  function moveStory(direction){
    const step=rail.firstElementChild.getBoundingClientRect().width+parseFloat(getComputedStyle(rail).gap);
    const maximum=rail.scrollWidth-rail.clientWidth;
    const target=direction>0?(rail.scrollLeft>=maximum-5?0:Math.min(maximum,rail.scrollLeft+step)):(rail.scrollLeft<5?maximum:Math.max(0,rail.scrollLeft-step));
    rail.scrollTo({left:target,behavior:behavior()});
  }
  document.getElementById("storyPrev").addEventListener("click",()=>moveStory(-1));
  document.getElementById("storyNext").addEventListener("click",()=>moveStory(1));
  rail.addEventListener("scroll",()=>{
    const step=rail.firstElementChild.getBoundingClientRect().width+parseFloat(getComputedStyle(rail).gap);
    document.getElementById("storyPosition").textContent=String(Math.min(config.story.length,Math.round(rail.scrollLeft/step)+1)).padStart(2,"0")+" / "+String(config.story.length).padStart(2,"0");
  },{passive:true});
  let toastTimer;
  function toast(text){const node=document.getElementById("toastMessage");node.textContent=text;node.hidden=false;clearTimeout(toastTimer);toastTimer=setTimeout(()=>{node.hidden=true;},4000);}
  async function copyText(text){
    try{if(navigator.clipboard&&window.isSecureContext){await navigator.clipboard.writeText(text);return true;}}catch{}
    const field=make("textarea");field.value=text;field.style.cssText="position:fixed;left:-9999px;top:0";document.body.append(field);field.select();let success=false;
    try{success=document.execCommand("copy");}catch{success=false;}field.remove();return success;
  }
  const tabs=[...document.querySelectorAll("[data-payment]")];
  let currentPayment=config.payments[0];
  function selectPayment(id,focus=false){
    currentPayment=config.payments.find(payment=>payment.id===id)||config.payments[0];
    if(!currentPayment)return;
    tabs.forEach(tab=>{const selected=tab.dataset.payment===currentPayment.id;tab.setAttribute("aria-selected",String(selected));tab.tabIndex=selected?0:-1;if(selected&&focus)tab.focus();});
    document.getElementById("paymentPanel").setAttribute("aria-labelledby","tab-"+currentPayment.id);
    const paymentCard = document.getElementById("paymentCard");
    const copyBtn = document.getElementById("copyPayment");
    paymentCard.className="payment-card "+(currentPayment.kelas||"bri");
    document.getElementById("paymentBrand").textContent=currentPayment.name;
    document.getElementById("paymentType").textContent=currentPayment.type.toUpperCase();
    document.getElementById("paymentNumber").textContent=currentPayment.number||currentPayment.label+" belum diisi";
    document.getElementById("paymentHolder").textContent=currentPayment.holder||"Nama penerima belum diisi";
    document.getElementById("visaLogo").hidden=!currentPayment.visa;
    const ready=Boolean(currentPayment.number&&currentPayment.holder);
    copyBtn.hidden=!ready;
    document.getElementById("paymentHint").textContent=ready?"Pastikan nama penerima sesuai sebelum melakukan transfer.":"Nomor dan nama penerima belum diberikan.";
  }
  tabs.forEach((tab,index)=>{
    tab.addEventListener("click",()=>selectPayment(tab.dataset.payment));
    tab.addEventListener("keydown",event=>{
      if(!["ArrowLeft","ArrowRight","Home","End"].includes(event.key))return;event.preventDefault();
      const next=event.key==="Home"?0:event.key==="End"?tabs.length-1:(index+(event.key==="ArrowRight"?1:-1)+tabs.length)%tabs.length;
      selectPayment(tabs[next].dataset.payment,true);
    });
  });
  document.getElementById("copyPayment").addEventListener("click",async()=>{
    if(!currentPayment||!currentPayment.number)return;
    const success=await copyText(currentPayment.number);
    toast(success?currentPayment.label+" berhasil disalin.":"Browser belum dapat menyalin. Pilih nomor lalu salin secara manual.");
  });
  if(currentPayment)selectPayment(currentPayment.id);
  const fragment=document.createDocumentFragment();
  const petalCount = 18;
  for(let index=0;index<petalCount;index++){
    const petal=make("span","petal");
    petal.style.left=((index * 5.6 + (index % 3) * 2) % 96 + 2)+"%";
    petal.style.setProperty("--duration",(12 + (index % 7) * 2.2)+"s");
    petal.style.setProperty("--delay",(-index * 1.8)+"s");
    petal.style.setProperty("--sway",(index % 2 ? (60 + (index % 4) * 15) : -(55 + (index % 3) * 18))+"px");
    if (index % 3 === 0) petal.classList.add("petal-gold");
    else if (index % 3 === 1) petal.classList.add("petal-rose");
    else petal.classList.add("petal-ivory");
    if (index % 4 === 0) petal.classList.add("petal-large");
    else if (index % 4 === 2) petal.classList.add("petal-small");
    fragment.append(petal);
  }
  const petalsContainer = document.getElementById("petals");
  if (petalsContainer) petalsContainer.append(fragment);
  const parallaxItems=[...document.querySelectorAll("[data-parallax]")];
  const driftingItems=[...document.querySelectorAll("[data-drift]")];
  const progress=document.getElementById("readingProgress");let scheduled=false;
  function paintScroll(){
    scheduled=false;if(document.body.classList.contains("locked"))return;
    const available=document.documentElement.scrollHeight-innerHeight;
    progress.style.transform="scaleX("+(available>0?Math.min(1,scrollY/available):0)+")";
    if(reduceMotion.matches)return;
    parallaxItems.forEach(image=>{
      const rect=image.parentElement.getBoundingClientRect();
      if(rect.bottom<0||rect.top>innerHeight)return;
      const distance=Math.max(-35,Math.min(35,(innerHeight/2-rect.top-rect.height/2)*Number(image.dataset.parallax)));
      image.style.setProperty("--parallax-y",distance+"px");
    });
    driftingItems.forEach(image=>{
      const rect=image.parentElement.getBoundingClientRect();if(rect.bottom<0||rect.top>innerHeight)return;
      const distance=Math.max(-45,Math.min(45,(innerHeight/2-rect.top)*Number(image.dataset.drift)));
      image.style.setProperty("--drift-y",distance+"px");
    });
  }
  function schedule(){if(!scheduled){scheduled=true;requestAnimationFrame(paintScroll);}}
  addEventListener("scroll",schedule,{passive:true});addEventListener("resize",schedule,{passive:true});addEventListener("wedding:opened",schedule);
  reduceMotion.addEventListener?.("change",schedule);
})();
