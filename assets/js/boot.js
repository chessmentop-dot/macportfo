/* macportfo — boot.js: final init after all scripts loaded */
(function () {
  "use strict";

  window.addEventListener("DOMContentLoaded", () => {
    if (typeof window.bootDesktop === "function") {
      window.bootDesktop();
    }

    // boot splash out
    const splash = document.getElementById("bootSplash");
    setTimeout(() => {
      splash.classList.add("done");
      setTimeout(() => splash.remove(), 600);
    }, 1100);

    // auto-open a welcome window on first visit (desktop only)
    try {
      const seen = localStorage.getItem("mp_welcomed");
      if (!seen && !window.matchMedia("(max-width: 767px)").matches) {
        localStorage.setItem("mp_welcomed", "1");
        setTimeout(() => window.Win && window.Win.open("notes", { note: "about" }), 1250);
      }
    } catch {}
  });
})();
