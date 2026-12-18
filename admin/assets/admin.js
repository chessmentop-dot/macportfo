/* ============================================================================
   macportfo — admin.js
   Tiny SPA router for the admin panel: swaps page fragments into <main>,
   keeps the address bar clean (no .php, no full reloads), handles form
   submits (including file uploads) with fetch, and updates sidebar state.
============================================================================ */
(function () {
  "use strict";

  var HDR = { "X-Requested-With": "macportfo-fetch" };
  var MARK_A = "<!--MACPORTFO-MAIN-START-->";
  var MARK_B = "<!--MACPORTFO-MAIN-END-->";

  // Sidebar key per admin page (for active-state highlighting)
  var PAGE_KEY = {
    "dashboard": "dashboard", "profile": "profile", "projects": "projects",
    "project_edit": "projects", "skills": "skills", "experience": "experience",
    "posts": "posts", "post_edit": "posts", "photos": "photos",
    "music": "music", "messages": "messages", "settings": "settings",
    "import_export": "io", "stats": "stats",
    "apps": "apps", "files": "files", "icons": "icons", "widgets": "widgets"
  };

  function mainEl() { return document.querySelector("main.main"); }

  function pathOf(u) {
    // ".php"-insensitive: the SPA mixes clean URLs (/admin/apps) and legacy
    // ones (/admin/apps.php); both are the same page for scroll purposes.
    try { return new URL(u, location.href).pathname.replace(/\.php$/, ""); }
    catch (e) { return ""; }
  }

  function extractFragment(html) {
    var a = html.indexOf(MARK_A), b = html.indexOf(MARK_B);
    if (a === -1 || b === -1 || b <= a) return null; // full page (e.g. login) → caller does full nav
    return html.substring(a + MARK_A.length, b);
  }

  function keyFromUrl(u) {
    var p = (u || "").split("?")[0].replace(/^.*\/admin\//, "").replace(/\/$/, "").split("/").pop() || "dashboard";
    return PAGE_KEY[p] || "dashboard";
  }

  function updateSidebar(meta, url) {
    var key = (meta && meta.dataset.page) || keyFromUrl(url);
    document.querySelectorAll(".side-link[data-page]").forEach(function (a) {
      a.classList.toggle("active", a.dataset.page === key);
    });
    var unread = meta && meta.dataset.unread;
    if (unread !== undefined && unread !== "") {
      var badge = document.querySelector('.side-link[data-page="messages"] .badge');
      if (badge) badge.remove();
      if (parseInt(unread, 10) > 0) {
        var link = document.querySelector('.side-link[data-page="messages"]');
        if (link) {
          badge = document.createElement("span");
          badge.className = "badge";
          badge.textContent = unread;
          link.appendChild(badge);
        }
      }
    }
  }

  function setTitle(meta, fallbackUrl) {
    document.title = (meta && meta.dataset.title) || ("پنل مدیریت" + (fallbackUrl ? " — " + keyFromUrl(fallbackUrl) : ""));
  }

  function runScripts(fragmentEl) {
    // Execute inline <script> tags that arrived inside the fragment (rare, but safe).
    // Data-only scripts (type="application/json" …) are NOT executable —
    // re-running them throws "Unexpected token ':'" and kills the swap.
    fragmentEl.querySelectorAll("script").forEach(function (old) {
      var type = (old.getAttribute("type") || "").toLowerCase();
      var executable = !type || type === "text/javascript" || type === "module" || type === "application/javascript";
      if (!executable) return;
      var s = document.createElement("script");
      if (old.src) { s.src = old.src; } else { s.textContent = old.textContent; }
      document.body.appendChild(s);
      old.remove();
    });
  }

  function downloadBlob(res) {
    var cd = res.headers.get("content-disposition") || "";
    if (cd.indexOf("attachment") === -1) return false;
    res.blob().then(function (blob) {
      var m = cd.match(/filename="?([^";]+)"?/);
      var a = document.createElement("a");
      a.href = URL.createObjectURL(blob);
      a.download = m ? m[1] : "download";
      document.body.appendChild(a);
      a.click();
      a.remove();
    });
    return true;
  }

  function startBar() {
    document.body.classList.add("spa-loading");
  }
  function stopBar() {
    document.body.classList.remove("spa-loading");
  }

  function swap(html, url, push, opts) {
    var frag = extractFragment(html);
    if (frag === null) { window.location.href = url; return; }
    var tpl = document.createElement("html");
    tpl.innerHTML = frag;
    var meta = tpl.querySelector("template[data-spa-meta]");
    if (meta) meta.remove();

    // keepScroll: saving the same page must not yank the editor back to the
    // top — restore the previous scroll position after the fragment lands.
    var keep = !!(opts && opts.keepScroll);
    var main0 = mainEl();
    var sy = window.scrollY, mst = main0.scrollTop;
    var main = main0;
    main.style.opacity = "0";
    setTimeout(function () {
      main.innerHTML = tpl.innerHTML;
      runScripts(main);
      updateSidebar(meta, url);
      setTitle(meta, url);
      main.style.opacity = "1";
      if (keep) {
        main.scrollTop = Math.min(mst, Math.max(0, main.scrollHeight - main.clientHeight));
        window.scrollTo(0, sy);
      } else {
        main.scrollTop = 0;
        window.scrollTo(0, 0);
      }
    }, 90);

    if (push) {
      try { history.pushState({}, "", url); } catch (e) { /* noop */ }
    }
  }

  async function load(href, opts) {
    opts = opts || {};
    startBar();
    try {
      var res = await fetch(href, {
        method: opts.method || "GET",
        headers: HDR,
        body: opts.body || undefined,
        credentials: "same-origin",
      });
      var ctype = res.headers.get("content-type") || "";
      if (res.status === 401) {
        window.location.href = new URL("index", href).toString();
        return;
      }
      // attachment responses (JSON export, template) must download BEFORE the
      // generic application/json error branch below gets a chance to run.
      if (downloadBlob(res)) return;
      if (ctype.indexOf("application/json") !== -1) {
        var j = await res.json();
        if (j && j.auth === false) {
          window.location.href = new URL("index", href).toString();
          return;
        }
        alert(j && j.error ? ("خطا: " + j.error) : "خطای نامشخص رخ داد.");
        return;
      }
      var html = await res.text();
      var keep = !!(opts.keepScroll && pathOf(res.url || href) === pathOf(location.href));
      swap(html, res.url || href, opts.push !== false, { keepScroll: keep });
    } catch (err) {
      window.location.href = href; // graceful fallback → full page load
    } finally {
      stopBar();
    }
  }

  function sameOrigin(href) {
    try { return new URL(href, location.href).origin === location.origin; }
    catch (e) { return false; }
  }

  function shouldHandleLink(a) {
    // NB: a bare `data-no-nav` attribute yields dataset.noNav === "" (falsy),
    // which used to let the SPA swallow download links (export) and show
    // "unknown error". hasAttribute() is the reliable check.
    if (!a || a.hasAttribute("data-no-nav")) return false;
    if (a.target === "_blank") return false;
    var href = a.getAttribute("href") || "";
    if (!href || href.startsWith("#")) return false;
    if (/^(mailto|tel|javascript|data):/i.test(href)) return false;
    return sameOrigin(a.href);
  }

  document.addEventListener("click", function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest("a");
    if (!shouldHandleLink(a)) return;
    e.preventDefault();
    load(a.href);
  });

  document.addEventListener("submit", function (e) {
    if (e.defaultPrevented) return; // inline confirm(...) canceled the submit
    var form = e.target;
    if (!(form instanceof HTMLFormElement) || form.dataset.noSpa) return;
    if (form.method && form.method.toLowerCase() === "get") return; // let GET filters pass through links
    e.preventDefault();
    var action = form.getAttribute("action") || form.action || location.href;
    if (!sameOrigin(action)) return;
    var fd = new FormData(form);
    // NB: FormData(form) does NOT include the submit button that triggered the
    // submission; native posts do. Pages with several submit buttons sharing
    // name="act" (move/remove/delete…) rely on it — append the submitter last
    // so PHP's "last value wins" keeps the same behaviour as a native submit.
    if (e.submitter && e.submitter.name) fd.append(e.submitter.name, e.submitter.value);
    // Every POST is a "save something" request; keep the scroll position so
    // an admin editing far down the page does not get thrown back to the top.
    load(action, { method: "POST", body: fd, keepScroll: true });
  });

  window.addEventListener("popstate", function () {
    load(location.href, { push: false });
  });

  // tiny progress bar style
  var st = document.createElement("style");
  st.textContent = ".spa-loading::after{content:'';position:fixed;top:0;right:0;left:0;height:3px;z-index:9999;" +
    "background:linear-gradient(90deg,#2f8cff,#7b3fe4);animation:mpspa .8s ease-in-out infinite alternate}" +
    "@keyframes mpspa{from{opacity:.4}to{opacity:1}} main.main{transition:opacity .09s linear}";
  document.head.appendChild(st);
})();
