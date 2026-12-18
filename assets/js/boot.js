/* macportfo — boot.js: final init after all scripts loaded */
(function () {
  "use strict";

  window.addEventListener("DOMContentLoaded", () => {
    if (typeof window.bootDesktop === "function") {
      window.bootDesktop();
    }

    // Deep link: mark the entry state so in-site back/forward stays sane.
    // SITE.route comes from the server (index.php) — e.g. /blog/<slug>,
    // /about, /skills — and boots straight into that section.
    try {
      if (window.Router && window.Router.markRoute) window.Router.markRoute();
    } catch {}

    // boot splash out
    const splash = document.getElementById("bootSplash");
    setTimeout(() => {
      splash.classList.add("done");
      setTimeout(() => splash.remove(), 600);
    }, 1100);

    setTimeout(() => {
      // 1) A deep link wins: open the routed section (window) directly.
      const r = window.SITE && window.SITE.route;
      if (r && r.app && window.Win) {
        window.Win.open(r.app, Object.assign({}, r.data || {}, { fromRoute: true }));
        return;
      }
      // 2) Otherwise, auto-open a welcome window on first visit (desktop only)
      try {
        const seen = localStorage.getItem("mp_welcomed");
        if (!seen && !window.matchMedia("(max-width: 767px)").matches) {
          localStorage.setItem("mp_welcomed", "1");
          window.Win && window.Win.open("notes", { note: "about", fromRoute: true });
        }
      } catch {}
    }, 1250);
  });
})();
