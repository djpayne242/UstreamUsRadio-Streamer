(function () {
  var bar = document.getElementById("usrp");
  if (!bar) return;

  var cfg = window.UstreamusPlayer || {};
  var appUrl = String(bar.getAttribute("data-usrp-app") || cfg.app || "").replace(/\/+$/, "");
  var streamUrl = String(bar.getAttribute("data-usrp-stream") || cfg.stream || "");
  var audio = new Audio();
  audio.preload = "none";
  var want = false;
  var retry = null;
  var startedAt = 0;

  document.body.classList.add("has-usrp");

  function $(sel) {
    return bar.querySelector(sel);
  }

  function setText(sel, text) {
    var el = $(sel);
    if (el) el.textContent = text;
  }

  function setPlaying(on) {
    bar.classList.toggle("is-playing", on);
    var triggers = document.querySelectorAll("[data-usrp-toggle]");
    for (var i = 0; i < triggers.length; i++) {
      triggers[i].classList.toggle("is-playing", on);
      triggers[i].setAttribute("aria-label", on ? "Stop the station" : "Play the station");
    }
  }

  function start() {
    if (!streamUrl) {
      setText("[data-usrp-artist]", "Stream address not set");
      return;
    }
    want = true;
    clearTimeout(retry);
    audio.src = streamUrl + (streamUrl.indexOf("?") === -1 ? "?" : "&") + "t=" + Date.now();
    var p = audio.play();
    if (p && p.catch) {
      p.catch(function (err) {
        if (err && err.name === "NotAllowedError") {
          want = false;
          setPlaying(false);
        }
      });
    }
    setPlaying(true);
  }

  function stop() {
    want = false;
    clearTimeout(retry);
    audio.pause();
    audio.removeAttribute("src");
    audio.load();
    setPlaying(false);
  }

  function again() {
    if (!want) return;
    clearTimeout(retry);
    retry = setTimeout(start, 3000);
  }

  audio.addEventListener("error", again);
  audio.addEventListener("ended", again);
  audio.addEventListener("playing", function () {
    startedAt = Date.now();
  });
  audio.addEventListener("pause", function () {
    if (!want) startedAt = 0;
  });

  var vol = $("[data-usrp-volume]");
  var saved = null;
  try {
    saved = localStorage.getItem("usrpVol");
  } catch (e) {}
  if (saved !== null && vol) vol.value = saved;
  audio.volume = vol ? Number(vol.value) / 100 : 0.6;
  if (vol) {
    vol.addEventListener("input", function () {
      audio.volume = Number(vol.value) / 100;
      try {
        localStorage.setItem("usrpVol", vol.value);
      } catch (e) {}
    });
  }

  var mute = $("[data-usrp-mute]");
  if (mute) {
    mute.addEventListener("click", function () {
      audio.muted = !audio.muted;
      bar.classList.toggle("is-muted", audio.muted);
    });
  }

  document.addEventListener("click", function (event) {
    var trigger = event.target && event.target.closest ? event.target.closest("[data-usrp-toggle]") : null;
    if (!trigger) return;
    event.preventDefault();
    if (want) {
      stop();
    } else {
      start();
    }
  });

  var prev = $("[data-usrp-prev]");
  if (prev) {
    prev.addEventListener("click", function () {
      if (!want) return;
      try {
        audio.currentTime = 0;
      } catch (e) {}
      start();
    });
  }

  var next = $("[data-usrp-next]");
  if (next) {
    next.addEventListener("click", function () {
      if (want) start();
    });
  }

  setInterval(function () {
    var el = $("[data-usrp-time]");
    if (!el) return;
    var s = startedAt ? Math.floor((Date.now() - startedAt) / 1000) : 0;
    var m = Math.floor(s / 60);
    el.textContent = (m < 10 ? "0" : "") + m + ":" + (s % 60 < 10 ? "0" : "") + (s % 60);
  }, 1000);

  var drawer = $("[data-usrp-drawer]");
  var listBtn = $("[data-usrp-list]");
  if (listBtn && drawer) {
    listBtn.addEventListener("click", function () {
      drawer.hidden = !drawer.hidden;
    });
  }

  function setCover(src) {
    var img = $("[data-usrp-cover]");
    if (img) {
      if (src) {
        img.src = src;
      } else {
        img.removeAttribute("src");
      }
    }
    var card = document.querySelector("[data-usrp-card-cover]");
    if (card && src) card.src = src;
  }

  function renderRecent(items) {
    var ul = $("[data-usrp-recent]");
    if (!ul || !items || !items.length) return;
    ul.innerHTML = "";
    items.slice(0, 8).forEach(function (item) {
      var li = document.createElement("li");
      var b = document.createElement("b");
      b.textContent = item.title || "";
      var s = document.createElement("span");
      s.textContent = item.artist || "";
      li.appendChild(b);
      li.appendChild(s);
      ul.appendChild(li);
    });
  }

  function poll() {
    if (!appUrl) return;
    fetch(appUrl + "/api/public-routes/now", { cache: "no-store" })
      .then(function (r) {
        return r.ok ? r.json() : null;
      })
      .then(function (data) {
        if (!data) return;
        if (!streamUrl && data.streamUrl) streamUrl = data.streamUrl;
        var t = data.track;
        if (t && t.title) {
          setText("[data-usrp-title]", t.title);
          setText("[data-usrp-artist]", t.artist || (data.station && data.station.name) || "");
          var ct = document.querySelector("[data-usrp-card-title]");
          var ca = document.querySelector("[data-usrp-card-artist]");
          if (ct) ct.textContent = t.title;
          if (ca) ca.textContent = t.artist || "";
        } else if (data.station && data.station.name) {
          setText("[data-usrp-title]", data.station.name);
          setText("[data-usrp-artist]", data.station.tagline || "");
        }
        if (typeof data.listeners === "number") {
          setText("[data-usrp-listeners]", String(data.listeners));
        }
        setCover(data.track && data.track.cover ? data.track.cover : "");
        renderRecent(data.recent);
        var live = document.querySelector("[data-usrp-live]");
        if (live) live.classList.toggle("is-off", !data.onAir);
      })
      .catch(function () {})
      .then(function () {
        setTimeout(poll, 15000);
      });
  }
  poll();
})();