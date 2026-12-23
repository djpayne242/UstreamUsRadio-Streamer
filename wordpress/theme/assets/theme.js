(function () {
  var head = document.getElementById("usr-head");
  if (head) {
    var onScroll = function () {
      head.classList.toggle("is-stuck", window.scrollY > 30);
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();
  }

  var tabs = document.querySelectorAll("[data-usr-tab]");
  Array.prototype.forEach.call(tabs, function (tab) {
    tab.addEventListener("click", function () {
      var day = tab.getAttribute("data-usr-tab");
      Array.prototype.forEach.call(tabs, function (t) {
        t.classList.toggle("is-active", t === tab);
      });
      var panels = document.querySelectorAll("[data-usr-day]");
      Array.prototype.forEach.call(panels, function (panel) {
        panel.classList.toggle("is-active", panel.getAttribute("data-usr-day") === day);
      });
    });
  });
})();