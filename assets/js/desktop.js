/* ============================================================================
   macportfo — desktop.js
   Window manager, menu bar, dock, spotlight, desktop icons, context menu,
   control center, widgets, mobile (iOS) home. Vanilla JS, no dependencies.
============================================================================ */
(function () {
  "use strict";

  /* ── Data ─────────────────────────────────────────────────────────── */
  const SITE = JSON.parse(document.getElementById("site-data").textContent);
  window.SITE = SITE;
  window.OS_LANG = SITE.lang;
  window.t = window.t || ((k) => k);

  const BASE = (function () {
    // base path of index.php — served by PHP ("SITE.base") so deep links
    // like /blog/<slug> don't corrupt it; falls back to the folder of the
    // current page (works when JS runs without the PHP embed).
    if (typeof SITE.base === "string") return SITE.base;
    const dir = location.pathname.replace(/\/[^\/]*$/, "");
    return dir.endsWith("/") ? dir.slice(0, -1) : dir;
  })();

  // Custom icons uploaded from the admin panel override the bundled defaults.
  const CICONS = (SITE.customIcons && typeof SITE.customIcons === "object") ? SITE.customIcons : {};
  const DICONS = (SITE.defaultIcons && typeof SITE.defaultIcons === "object") ? SITE.defaultIcons : {};
  const ICON = (name) => {
    const c = CICONS[name];
    if (c && c.src) return `${c.src}?v=${c.v || 0}`;
    return DICONS[name] || `assets/img/apps/${name}.svg`;
  };

  window.APPS = [
    { id: "finder",   icon: ICON("finder"),   window: "finder" },
    { id: "safari",   icon: ICON("safari"),   window: "safari" },
    { id: "notes",    icon: ICON("notes"),    window: "notes" },
    { id: "blog",     icon: ICON("blog"),     window: "blog" },
    { id: "music",    icon: ICON("music"),    window: "music" },
    { id: "photos",   icon: ICON("photos"),   window: "photos" },
    { id: "terminal", icon: ICON("terminal"), window: "terminal" },
    { id: "vscode",   icon: ICON("vscode"),   window: "vscode" },
    { id: "contact",  icon: ICON("contact"),  window: "contact" },
    { id: "resume",   icon: ICON("resume"),   window: "resume" },
    { id: "settings", icon: ICON("settings"), window: "settings" },
    { id: "mail",     icon: ICON("mail"),     window: "mail" },
    { id: "|", sep: true },
    { id: "github",   icon: ICON("github"),   href: SITE.socials.find((s) => s.id === "github")?.href || "https://github.com" },
    { id: "telegram", icon: ICON("telegram"), href: SITE.socials.find((s) => s.id === "telegram")?.href || "#" },
    { id: "|", sep: true },
    { id: "trash",    icon: ICON("trash"),    window: "finder", data: { location: "trash" } },
  ];
  window.APP_BY_ID = Object.fromEntries(APPS.map((a) => [a.id, a]));

  // Layouts are admin-editable (panel → "Apps & Dock"); fall back to defaults.
  const DOCK_LAYOUT = Array.isArray(SITE.dockLayout) && SITE.dockLayout.length
    ? SITE.dockLayout : ["finder", "safari", "notes", "blog", "music", "photos", "|", "mail", "contact", "settings", "trash"];
  const MOBILE_HOME = Array.isArray(SITE.mobileHome) && SITE.mobileHome.length
    ? SITE.mobileHome : ["finder", "safari", "notes", "blog", "music", "photos", "terminal", "vscode"];
  // Second home-screen page (like a real phone); empty → single page.
  const MOBILE_HOME2 = Array.isArray(SITE.mobileHome2) ? SITE.mobileHome2.filter(Boolean) : [];
  const MOBILE_DOCK = Array.isArray(SITE.mobileDock) && SITE.mobileDock.length
    ? SITE.mobileDock : ["safari", "notes", "contact", "mail"];
  const DESKTOP_ICONS = Array.isArray(SITE.desktopIcons) && SITE.desktopIcons.length
    ? SITE.desktopIcons : ["projects", "readme", "resume", "terminal", "vscode", "github", "telegram"];
  // Desktop widget cards (structured: type + size), fully admin-editable.
  const WIDGET_CATALOG = ["hello", "profile", "clock", "projects", "posts", "skills", "contact"];
  const WIDGETS_RAW = Array.isArray(SITE.widgets) ? SITE.widgets : [];
  const WIDGET_LAYOUT = WIDGETS_RAW.length
    ? WIDGETS_RAW.filter((w) => w && WIDGET_CATALOG.includes(w.type))
    : [{ type: "hello", size: "md" }, { type: "profile", size: "md" }, { type: "clock", size: "sm" }];
  const WIDGETS_POS = (SITE.widgetsPos && typeof SITE.widgetsPos === "object")
    ? SITE.widgetsPos : { side: "end", valign: "top" };

  const WIN_DEFAULTS = {
    finder:   { w: 720, h: 480 },
    safari:   { w: 860, h: 560 },
    notes:    { w: 760, h: 520 },
    blog:     { w: 760, h: 540 },
    music:    { w: 660, h: 430 },
    photos:   { w: 780, h: 500 },
    terminal: { w: 680, h: 420 },
    vscode:   { w: 820, h: 520 },
    contact:  { w: 560, h: 520 },
    resume:   { w: 720, h: 560 },
    settings: { w: 660, h: 500 },
    mail:     { w: 560, h: 520 },
    imgfile:  { w: 640, h: 480 },
    txtfile:  { w: 560, h: 440 },
  };

  const isMobile = () => window.matchMedia("(max-width: 767px)").matches;
  window.IS_MOBILE = isMobile();

  /* ── Helpers ──────────────────────────────────────────────────────── */
  const $ = (sel, el = document) => el.querySelector(sel);
  const $$ = (sel, el = document) => [...el.querySelectorAll(sel)];
  const el = (tag, cls, html) => {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (html != null) n.innerHTML = html;
    return n;
  };
  // expose small helpers for apps.js / terminal.js
  window.$ = $; window.$$ = $$; window.el = el;
  const esc = (s) => String(s == null ? "" : s)
    .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
  window.esc = esc;
  const asset = (p) => (p ? String(p).replace(/^\/+/, "") : p);
  window.assetPath = asset; window.asset = asset;
  const store = {
    get(k, d) { try { const v = localStorage.getItem("mp_" + k); return v == null ? d : JSON.parse(v); } catch { return d; } },
    set(k, v) { try { localStorage.setItem("mp_" + k, JSON.stringify(v)); } catch {} },
  };
  window.mpStore = store;

  function toast(msg, ms = 2200) {
    const wrap = $("#toasts");
    const t = el("div", "toast", esc(msg));
    wrap.appendChild(t);
    setTimeout(() => {
      t.classList.add("out");
      setTimeout(() => t.remove(), 260);
    }, ms);
  }
  window.toast = toast;

  function url(path) {
    if (/^https?:/i.test(path)) return path;
    const clean = String(path || "").replace(/^\/+/, "");
    if (location.protocol === "file:") return clean;
    return `${BASE}/${clean}`;
  }
  window.siteUrl = url; window.url = url;

  /* ── Analytics (invisible to visitors; aggregated for the owner) ──── */
  const BOT_RX = /bot|crawl|spider|slurp|yandex|bing|facebookexternal|preview|lighthouse/i;
  const Track = {
    queue: [],
    timer: null,
    sentAny: false,
    send(ev, target = "", kind = "site") {
      if (BOT_RX.test(navigator.userAgent || "")) return;
      this.queue.push({ e: ev, t: String(target || ""), k: kind, l: SITE.lang });
      // The first event of a visit (the pageview) goes out immediately —
      // phones often switch away within seconds and a delayed batch would
      // never be delivered. Later events keep the small batching delay.
      if (!this.sentAny || this.queue.length >= 8) this.flush();
      else { clearTimeout(this.timer); this.timer = setTimeout(() => this.flush(), 2500); }
    },
    post(payload) {
      // Trailing slash on purpose: without it some Apache hosts 301-redirect
      // "POST /api" to "/api/", which turns it into GET and drops the body.
      try {
        const ok = navigator.sendBeacon &&
          navigator.sendBeacon(url("api/"), new Blob([payload], { type: "application/json" }));
        if (!ok) throw new Error("beacon rejected");
      } catch {
        fetch(url("api/"), { method: "POST", keepalive: true, credentials: "same-origin",
          headers: { "Content-Type": "application/json" }, body: payload }).catch(() => {});
      }
    },
    flush() {
      if (!this.queue.length) return;
      this.sentAny = true;
      clearTimeout(this.timer);
      const batch = this.queue.slice(0, 10);
      this.queue = this.queue.slice(10);
      this.post(JSON.stringify({ action: "track", events: batch, ref: document.referrer || "" }));
      if (this.queue.length) setTimeout(() => this.flush(), 1500);
    },
  };
  window.Track = Track;
  // Flush whatever is queued when the visitor leaves/switches away from the
  // tab — this is what makes phone visits register reliably.
  document.addEventListener("visibilitychange", () => {
    if (document.visibilityState === "hidden") Track.flush();
  });
  window.addEventListener("pagehide", () => Track.flush());
  Track.send("pageview", location.pathname.replace(/\/+$/, "") || "/");

  /* ── Theme & wallpaper ────────────────────────────────────────────── */
  const Theme = {
    mode: store.get("theme", document.body.dataset.themeDefault || "dark"), // dark | light | auto
    apply() {
      let dark;
      if (this.mode === "auto") dark = window.matchMedia("(prefers-color-scheme: dark)").matches;
      else dark = this.mode === "dark";
      document.documentElement.classList.toggle("dark", dark);
      Wallpaper.apply();
      document.dispatchEvent(new CustomEvent("mp:themechange"));
    },
    set(mode) { this.mode = mode; store.set("theme", mode); this.apply(); },
    isDark() { return document.documentElement.classList.contains("dark"); },
    toggle() { this.set(this.isDark() ? "light" : "dark"); },
  };
  window.Theme = Theme;

  const Wallpaper = {
    id: store.get("wallpaper", document.body.dataset.wallpaperDefault || "sonoma"),
    list: SITE.wallpapers,
    current() {
      const w = this.list.find((x) => x.id === this.id) || this.list[0];
      return Theme.isDark() ? w.dark : w.light;
    },
    apply() {
      const img = this.current();
      const abs = img && /^https?:|^data:/.test(img) ? img : url(asset(img));
      $("#wallpaper").style.backgroundImage = `url("${abs}")`;
      $$(".cc-thumb").forEach((el) => el.classList.toggle("active", el.dataset.id === this.id));
      $$(".wall-option").forEach((el) => el.classList.toggle("active", el.dataset.id === this.id));
    },
    set(id) { this.id = id; store.set("wallpaper", id); this.apply(); },
  };
  window.Wallpaper = Wallpaper;

  /* ── Mobile history navigation ────────────────────────────────────────
     On phones the browser back button must NEVER leave the site: opening a
     window (or drilling into an app view) pushes a history entry, and back
     pops one — closing the window / returning to the previous in-app view.
     When the virtual stack is empty, back re-anchors the home entry.       */
  const MNav = {
    stack: [],        // frames pushed after the home anchor
    expectPop: false, // set when WE call history.back() ourselves

    init() {
      if (!isMobile()) return;
      try {
        history.replaceState({ mp: "base" }, "");
        history.pushState({ mp: "home" }, "");
      } catch {}
      window.addEventListener("popstate", () => this.onPop());
    },

    /** `url` (optional) makes the browser address bar follow the section. */
    push(frame, url) {
      if (!isMobile()) return;
      this.stack.push(frame);
      try { history.pushState({ mp: "nav" }, "", url || ""); } catch {}
    },

    /** A view opened inside a window (article, project detail, folder…) */
    pushView(recId, onPop, url) {
      this.push({ type: "view", recId, onPop }, url);
    },

    /** In-app back buttons: consume the top view frame of this window. */
    viewBack(recId) {
      if (!isMobile() || !this.stack.length) return false;
      const top = this.stack[this.stack.length - 1];
      if (!top || top.type !== "view" || top.recId !== recId) return false;
      this.stack.pop();
      this.expectPop = true;
      try { history.back(); } catch {}
      if (typeof top.onPop === "function") top.onPop();
      return true;
    },

    /** UI-initiated window close: keep browser history in sync. */
    syncClose(recId) {
      if (!isMobile() || !this.stack.length) return;
      const top = this.stack[this.stack.length - 1];
      if (!top || top.type !== "win" || (recId && top.recId !== recId)) return;
      this.stack.pop();
      this.expectPop = true;
      try { history.back(); } catch {}
    },

    onPop() {
      if (this.expectPop) { this.expectPop = false; return; }
      const frame = this.stack.pop();
      if (frame) {
        if (frame.type === "win") {
          const rec = Win.byId(frame.recId);
          if (rec) Win.close(rec, { fromPop: true });
          else if (typeof frame.onPop === "function") frame.onPop();
        } else if (typeof frame.onPop === "function") {
          frame.onPop();
        }
      } else {
        // Already at the desktop — keep the visitor inside the site.
        try { history.pushState({ mp: "home" }, ""); } catch {}
      }
    },
  };
  window.MNav = MNav;

  /* ── Router: real URLs for SPA sections ───────────────────────────────
     Every section keeps its macOS-window behavior, but now also owns a
     real address (/about, /skills, /projects, /blog, /blog/<slug>, …):
     • opening a window pushes its URL (pushState) on desktop;
     • on phones MNav frames carry the URL so browser back stays in-site;
     • a deep link (/blog/<slug> from Google or a chat) boots straight
       into that section — boot.js opens SITE.route after the splash.    */
  const ROUTE_OF = {
    notes:   (d) => (d && d.note === "skills") ? "skills" : (d && d.note === "about" ? "about" : null),
    blog:    (d) => (d && d.post) ? "blog/" + encodeURIComponent(String(d.post)) : "blog",
    safari:  () => "projects",
    resume:  () => "resume",
    photos:  () => "photos",
    music:   () => "music",
    contact: () => "contact",
    mail:    () => "mail",
    finder:  (d) => (d && d.location === "trash") ? null : "files",
    terminal: () => "terminal",
    vscode:  () => "vscode",
    settings: () => "settings",
  };

  const Router = {
    /** Canonical site path for a window key (+data) or null. */
    pathFor(key, data) {
      const f = ROUTE_OF[key];
      if (!f) return null;
      const p = f(data || {});
      return p ? `${BASE}/${p}` : null;
    },

    push(path) {
      if (isMobile() || !path || path === location.pathname) return;
      try { history.pushState({ mp: "spa" }, "", path + location.search); } catch {}
    },

    replace(path) {
      if (isMobile() || !path) return;
      try { history.replaceState({ mp: "route" }, "", path + location.search); } catch {}
    },

    /** Mark the entry state after a deep-link boot (back-safe navigation). */
    markRoute() {
      if (isMobile()) return;
      try { history.replaceState({ mp: "route" }, "", location.pathname + location.search); } catch {}
    },

    /** Win.open hook — syncs the address bar with the opened section. */
    onOpen(key, data) {
      if (data && (data.fromRoute || data.noUrl)) return;
      this.push(this.pathFor(key, data));
    },

    /** location.pathname → {app, data} using the same map as PHP. */
    resolvePath(pathname) {
      let p = pathname || "/";
      try { p = decodeURIComponent(p); } catch {}
      if (BASE && p.startsWith(BASE)) p = p.slice(BASE.length);
      p = p.replace(/\/+/g, "/").replace(/^\/+|\/+$/g, "").toLowerCase();
      if (!p) return null;
      const blogM = p.match(/^blog\/(.+)$/);
      if (blogM) return { app: "blog", data: { post: blogM[1] } };
      const map = {
        about: { app: "notes", data: { note: "about" } },
        skills: { app: "notes", data: { note: "skills" } },
        projects: { app: "safari", data: {} },
        blog: { app: "blog", data: {} },
        resume: { app: "resume", data: {} },
        photos: { app: "photos", data: {} },
        music: { app: "music", data: {} },
        contact: { app: "contact", data: {} },
        mail: { app: "mail", data: {} },
        files: { app: "finder", data: {} },
        terminal: { app: "terminal", data: {} },
        vscode: { app: "vscode", data: {} },
        settings: { app: "settings", data: {} },
      };
      return map[p] || null;
    },

    init() {
      window.addEventListener("popstate", () => {
        if (isMobile()) return; // phone history is MNav's business
        const r = this.resolvePath(location.pathname);
        if (!r) {
          // back at the desktop → close every window
          [...wins.values()].forEach((w) => { if (!w.closing) Win.close(w, { fromPop: true }); });
          return;
        }
        const existing = Win.isOpen(r.app);
        if (existing) {
          Win.focus(existing);
          if (typeof existing.reopen === "function") existing.reopen(r.data);
        } else {
          Win.open(r.app, { ...r.data, fromRoute: true });
        }
      });
    },
  };
  window.Router = Router;

  /* ── Window manager ───────────────────────────────────────────────── */
  const layer = $("#windowsLayer");
  const wins = new Map(); // id -> {el, key, minimized, maximized, prevRect}
  let zTop = 100;
  let cascade = 0;

  const RZ_DIRS = ["n", "s", "e", "w", "ne", "nw", "se", "sw"];
  const RZ_MIN = { w: 320, h: 220 };

  const Win = {
    isOpen(key) { for (const w of wins.values()) if (w.key === key && !w.closing) return w; return null; },

    open(key, data = {}) {
      const existing = this.isOpen(key);
      if (existing && !data.instance) {
        if (existing.minimized) this.restore(existing);
        this.focus(existing);
        if (typeof existing.reopen === "function") existing.reopen(data);
        return existing;
      }
      const id = "w_" + key + (data.instance ? "_" + Math.random().toString(36).slice(2, 7) : "");
      const def = WIN_DEFAULTS[key] || { w: 640, h: 460 };
      const vw = innerWidth, vh = innerHeight;
      const w = Math.min(def.w, vw - 40);
      const h = Math.min(def.h, vh - 90);

      const elWin = el("section", "window opening");
      elWin.id = id;
      const title = (data && data.title) || t(`windows.${key}`);
      const rz = isMobile()
        ? ""
        : RZ_DIRS.map((d) => `<div class="win-resize rz-${d}" data-rz="${d}"></div>`).join("");
      elWin.innerHTML = `
        <div class="win-titlebar draggable">
          <div class="tl-group">
            <button class="tl tl-close" aria-label="close"><svg viewBox="0 0 10 10" width="10" height="10"><path d="M1 1l8 8M9 1L1 9" stroke="#3d3d43" stroke-width="1.6" stroke-linecap="round"/></svg></button>
            <button class="tl tl-min" aria-label="minimize"><svg viewBox="0 0 10 10" width="10" height="10"><path d="M1.5 8.5h7" stroke="#3d3d43" stroke-width="1.6" stroke-linecap="round"/></svg></button>
            <button class="tl tl-max" aria-label="zoom"><svg viewBox="0 0 10 10" width="10" height="10"><path d="M1 6.2V1h5.2M9 3.8V9H3.8" stroke="#3d3d43" stroke-width="1.4" stroke-linecap="round"/></svg></button>
          </div>
          ${isMobile() ? '<button class="mobile-back" aria-label="back"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M15 5l-7 7 7 7"/></svg></button>' : ""}
          <span class="win-title">${esc(title)}</span>
          <span class="win-titlebar-spacer"></span>
        </div>
        <div class="win-body"></div>
        ${rz}`;
      layer.appendChild(elWin);

      const rec = { el: elWin, key, minimized: false, maximized: false, prevRect: null, data };
      rec.x = isMobile() ? 0 : Math.round((vw - w) / 2) + (cascade % 5) * 26 - 52;
      rec.y = isMobile() ? 0 : Math.round((vh - h - 70) / 2.4) + (cascade % 5) * 22 - 30;
      cascade++;
      if (!isMobile()) {
        elWin.style.left = Math.max(8, rec.x) + "px";
        elWin.style.top = Math.max(38, rec.y) + "px";
        elWin.style.width = w + "px";
        elWin.style.height = h + "px";
      }
      wins.set(id, rec);

      // content
      const body = $(".win-body", elWin);
      const renderer = window.AppRender && window.AppRender[key];
      if (renderer) renderer(rec, data, body);
      else body.innerHTML = `<div style="margin:auto;color:var(--text-3)">…</div>`;

      // events
      $(".tl-close", elWin).addEventListener("click", (ev) => { ev.stopPropagation(); this.close(rec); });
      $(".tl-min", elWin).addEventListener("click", (ev) => { ev.stopPropagation(); this.minimize(rec); });
      $(".tl-max", elWin).addEventListener("click", (ev) => { ev.stopPropagation(); this.toggleMax(rec); });
      const mb = $(".mobile-back", elWin);
      if (mb) mb.addEventListener("click", () => this.close(rec));
      elWin.addEventListener("pointerdown", () => this.focus(rec));
      if (!isMobile()) {
        this.bindDrag(rec);
        this.bindResize(rec);
      } else {
        // Browser back must close this window instead of leaving the site.
        MNav.push({ type: "win", recId: id, onPop: null }, Router.pathFor(key, data));
      }
      setTimeout(() => elWin.classList.remove("opening"), 260);
      this.focus(rec);
      Dock.update();
      Track.send("open_app", key, key === "blog" ? "blog" : "site");
      Router.onOpen(key, data);
      return rec;
    },

    byId(id) { return wins.get(id) || null; },

    close(rec, opts = {}) {
      if (!rec || rec.closing) return;
      rec.closing = true;
      rec.el.classList.add("closing");
      if (rec.cleanup) { try { rec.cleanup(); } catch {} }
      if (isMobile() && !opts.fromPop) {
        // keep browser history aligned with the closed window
        const idx = MNav.stack.findIndex((f) => f.type === "win" && f.recId === rec.el.id);
        if (idx !== -1) {
          if (idx === MNav.stack.length - 1) MNav.syncClose(rec.el.id);
          else MNav.stack.splice(idx, 1); // buried frame: drop silently
        }
      }
      setTimeout(() => {
        rec.el.remove();
        wins.delete(rec.el.id);
        Dock.update();
        // focus top-most remaining
        let top = null;
        for (const w of wins.values()) if (!w.minimized) top = w;
        if (top) this.focus(top);
      }, 170);
    },

    focus(rec) {
      if (!rec || rec.minimized) return;
      wins.forEach((w) => w.el.classList.remove("focused"));
      rec.el.classList.add("focused");
      rec.el.style.zIndex = ++zTop;
      Menubar.setAppName(rec.key);
    },

    minimize(rec) {
      rec.minimized = true;
      rec.el.classList.add("minimizing");
      setTimeout(() => { rec.el.style.display = "none"; rec.el.classList.remove("minimizing"); }, 270);
      Dock.update();
    },

    restore(rec) {
      rec.minimized = false;
      rec.el.style.display = "";
      requestAnimationFrame(() => rec.el.classList.add("opening"));
      setTimeout(() => rec.el.classList.remove("opening"), 260);
      Dock.update();
    },

    toggleMax(rec) {
      const st = rec.el.style;
      if (!rec.maximized) {
        rec.prevRect = { l: st.left, t: st.top, w: st.width, h: st.height };
        rec.el.classList.add("maximized");
        // Sit right below the menu bar so the traffic lights stay visible
        // (they were previously parked at top:0 under the bar).
        st.left = "0px"; st.top = "var(--menubar-h)";
        st.width = "100vw"; st.height = `calc(100vh - var(--menubar-h))`;
        rec.maximized = true;
      } else {
        rec.el.classList.remove("maximized");
        if (rec.prevRect) Object.assign(st, rec.prevRect);
        rec.maximized = false;
      }
    },

    bindDrag(rec) {
      const bar = $(".win-titlebar", rec.el);
      let sx = 0, sy = 0, ox = 0, oy = 0, dragging = false;
      bar.addEventListener("pointerdown", (e) => {
        if (e.target.closest(".tl") || e.target.closest(".mobile-back")) return;
        dragging = true;
        bar.classList.add("dragging");
        bar.setPointerCapture(e.pointerId);
        sx = e.clientX; sy = e.clientY;
        ox = rec.el.offsetLeft; oy = rec.el.offsetTop;
      });
      bar.addEventListener("pointermove", (e) => {
        if (!dragging) return;
        if (rec.maximized) this.toggleMax(rec);
        const nx = ox + e.clientX - sx;
        const ny = oy + e.clientY - sy;
        rec.el.style.left = Math.max(-rec.el.offsetWidth + 120, Math.min(innerWidth - 60, nx)) + "px";
        rec.el.style.top = Math.max(32, Math.min(innerHeight - 40, ny)) + "px";
      });
      const up = () => { dragging = false; bar.classList.remove("dragging"); };
      bar.addEventListener("pointerup", up);
      bar.addEventListener("pointercancel", up);
      bar.addEventListener("dblclick", (e) => {
        if (e.target.closest(".tl")) return;
        this.toggleMax(rec);
      });
    },

    bindResize(rec) {
      // Real window feel: resize from every edge and corner.
      $$(".win-resize", rec.el).forEach((h) => {
        const dir = h.dataset.rz || "se";
        let sx = 0, sy = 0, r0 = null, resizing = false;
        h.addEventListener("pointerdown", (e) => {
          if (rec.maximized) return;
          resizing = true;
          h.setPointerCapture(e.pointerId);
          sx = e.clientX; sy = e.clientY;
          r0 = { l: rec.el.offsetLeft, t: rec.el.offsetTop, w: rec.el.offsetWidth, h: rec.el.offsetHeight };
          e.preventDefault();
        });
        h.addEventListener("pointermove", (e) => {
          if (!resizing || !r0) return;
          const dx = e.clientX - sx;
          const dy = e.clientY - sy;
          let { l, t, w, h: ht } = r0;
          if (dir.includes("e")) w = Math.max(RZ_MIN.w, r0.w + dx);
          if (dir.includes("s")) ht = Math.max(RZ_MIN.h, r0.h + dy);
          if (dir.includes("w")) { w = Math.max(RZ_MIN.w, r0.w - dx); l = r0.l + (r0.w - w); }
          if (dir.includes("n")) { ht = Math.max(RZ_MIN.h, r0.h - dy); t = r0.t + (r0.h - ht); }
          rec.el.style.left = l + "px";
          rec.el.style.top = t + "px";
          rec.el.style.width = w + "px";
          rec.el.style.height = ht + "px";
        });
        const up = () => { resizing = false; r0 = null; };
        h.addEventListener("pointerup", up);
        h.addEventListener("pointercancel", up);
      });
    },

    minimizedWindows() { return [...wins.values()].filter((w) => w.minimized); },
  };
  window.Win = Win;

  function openApp(id) {
    const app = APP_BY_ID[id];
    if (!app) return;
    if (app.href) {
      window.open(app.href, "_blank", "noopener");
      return;
    }
    Win.open(app.window, { ...(app.data || {}) });
  }
  window.openApp = openApp;
  window.openWindowKey = (key, data) => Win.open(key, data || {});

  /* ── Dock ─────────────────────────────────────────────────────────── */
  const Dock = {
    el: $("#dockContainer"),
    build() {
      this.el.innerHTML = "";
      DOCK_LAYOUT.forEach((id) => {
        const app = APP_BY_ID[id];
        if (!app) return;
        if (app.sep) {
          this.el.appendChild(el("li", "dock-sep"));
          return;
        }
        const li = el("li", "dock-item");
        li.dataset.app = app.id;
        const btn = el("button", "dock-icon");
        btn.type = "button";
        btn.setAttribute("aria-label", t(`apps.${app.id}`));
        const img = el("img");
        img.src = url(asset(app.icon));
        img.alt = "";
        img.draggable = false;
        btn.appendChild(img);
        const tip = el("span", "dock-tooltip", esc(t(`apps.${app.id}`)));
        li.append(btn, tip, el("span", "dock-dot"));
        li.querySelector(".dock-dot").style.visibility = "hidden";
        btn.addEventListener("click", () => openApp(app.id));
        this.el.appendChild(li);
      });
      this.bindMagnify();
      this.fit();
    },

    /* Fit engine — POSITION CONTRACT (see .dock in desktop.css): the dock
       never moves, wraps or overflows the viewport, no matter how many apps
       the admin adds. Like macOS, the icons shrink proportionally until the
       strip fits; only in an extreme case does it scroll inside itself.
       Pure math on layout boxes, so hover magnification (transform-only)
       never fights it. */
    fit() {
      const ul = this.el;
      const nav = ul.closest(".dock");
      if (!nav || isMobile()) return;
      ul.style.removeProperty("--dock-icon");
      ul.style.removeProperty("--dock-gap");
      nav.classList.remove("dock-overflow");
      nav.classList.add("dock-measuring");   // tooltips pollute scrollWidth
      const max = Math.max(240, window.innerWidth - 16); // matches .dock max-width
      if (ul.scrollWidth <= max) {
        nav.classList.remove("dock-measuring");
        return;
      }
      let lo = 0.42, hi = 1;                             // shrink floor: 42% (≈19px icons)
      const set = (s) => {
        ul.style.setProperty("--dock-icon", (46 * s).toFixed(1) + "px");
        ul.style.setProperty("--dock-gap", (6 * s).toFixed(1) + "px");
      };
      while (hi - lo > 0.02) {                           // binary search the largest fitting scale
        const mid = (lo + hi) / 2;
        set(mid);
        if (ul.scrollWidth <= max) lo = mid; else hi = mid;
      }
      set(lo);
      nav.classList.remove("dock-measuring");
      if (ul.scrollWidth > max + 1) nav.classList.add("dock-overflow");
    },

    bindMagnify() {
      const items = $$(".dock-icon", this.el);
      const container = this.el;
      let centers = [];
      const measure = () => { centers = items.map((b) => b.parentElement.getBoundingClientRect().left + b.parentElement.offsetWidth / 2); };
      const animate = (icon, s, y) => { icon.style.transform = `scale(${s}) translateY(${y}px)`; };
      container.addEventListener("pointerenter", measure);
      container.addEventListener("pointermove", (e) => {
        if (!centers.length) measure();
        items.forEach((b, i) => {
          const d = Math.abs(e.clientX - centers[i]);
          const intensity = Math.exp(-(d * d) / 4500);
          animate(b, 1 + 0.4 * intensity, -11 * intensity);
        });
      });
      container.addEventListener("pointerleave", () => items.forEach((b) => animate(b, 1, 0)));
    },

    update() {
      $$(".dock-item", this.el).forEach((li) => {
        const app = APP_BY_ID[li.dataset.app];
        if (!app || !app.window) return;
        const dot = $(".dock-dot", li);
        if (!dot) return;
        const open = [...wins.values()].some((w) => w.key === app.window && !w.closing);
        dot.style.visibility = open ? "visible" : "hidden";
      });
    },
  };
  window.Dock = Dock;

  /* ── Menu bar ─────────────────────────────────────────────────────── */
  const Menubar = {
    init() {
      this.buildLinks();
      this.clock();
      this.appleMenu();
      this.appMenu();
      this.controlCenter();
      this.spotlightBtn();
      this.langToggle();
      this.battery();
    },

    setAppName(key) {
      const nameEl = $("#mbAppName strong");
      if (!nameEl) return;
      nameEl.textContent = key && t(`windows.${key}`) !== `windows.${key}` ? t(`windows.${key}`) : SITE.profile.name;
    },

    buildLinks() {
      const nav = $("#mbLinks");
      const links = [
        { id: "about", win: "notes" },
        { id: "projects", win: "safari" },
        { id: "blog", win: "blog" },
        { id: "resume", win: "resume" },
        { id: "contact", win: "contact" },
      ];
      links.forEach((l) => {
        const b = el("button", "mb-item", esc(t(`menu.${l.id}`)));
        b.addEventListener("click", () => Win.open(l.win));
        nav.appendChild(b);
      });
    },

    clock() {
      const elClock = $("#mbClock");
      const tick = () => {
        const now = new Date();
        try {
          elClock.textContent = new Intl.DateTimeFormat(t("dateLocale"), {
            hour: "2-digit", minute: "2-digit",
          }).format(now);
        } catch {
          elClock.textContent = now.toTimeString().slice(0, 5);
        }
      };
      tick();
      setInterval(tick, 15000);
    },

    dropdown(dd) {
      const hide = () => { dd.hidden = true; document.removeEventListener("pointerdown", onDoc); };
      const onDoc = (e) => { if (!dd.contains(e.target)) hide(); };
      if (!dd.hidden) { hide(); return; }
      // close others
      ["#appleDropdown", "#appDropdown"].forEach((s) => { const n = $(s); if (n && n !== dd) n.hidden = true; });
      $("#controlCenter").hidden = true;
      dd.hidden = false;
      setTimeout(() => document.addEventListener("pointerdown", onDoc), 10);
    },

    appleMenu() {
      const dd = $("#appleDropdown");
      $("#appleMenuBtn").addEventListener("click", () => {
        dd.innerHTML = `
          <button data-act="about">${esc(t("appleMenu.aboutMac"))}</button>
          <hr>
          <button data-act="settings">${esc(t("appleMenu.settings"))}</button>
          <button data-act="terminal">${esc(t("appleMenu.terminal"))}</button>
          <hr>
          <button data-act="sleep">${esc(t("appleMenu.sleep"))}</button>
          <button data-act="restart">${esc(t("appleMenu.restart"))}</button>
          <button data-act="lock">${esc(t("appleMenu.lock"))}</button>`;
        this.dropdown(dd);
      });
      dd.addEventListener("click", (e) => {
        const act = e.target.closest("button")?.dataset.act;
        if (!act) return;
        dd.hidden = true;
        if (act === "about") Win.open("notes", { note: "about" });
        if (act === "settings") Win.open("settings");
        if (act === "terminal") Win.open("terminal");
        if (act === "sleep") this.sleep();
        if (act === "restart") location.reload();
        if (act === "lock") this.lock();
      });
    },

    sleep() {
      const ov = $("#sleepOverlay");
      ov.hidden = false;
      const wake = () => { ov.hidden = true; ov.removeEventListener("pointerdown", wake); };
      ov.addEventListener("pointerdown", wake);
    },

    lock() {
      const ov = $("#lockOverlay");
      const av = $("#lockAvatar");
      const p = SITE.profile;
      const photo = p.photo ? url(asset(p.photo)) : "";
      av.style.backgroundImage = photo ? `url("${photo}")` : "none";
      if (!photo) { av.textContent = esc(p.initials); av.style.display = "grid"; av.style.placeItems = "center"; av.style.fontSize = "26px"; av.style.fontWeight = "700"; av.style.color = "#fff"; }
      $("#lockName").textContent = p.name;
      $("#lockBtn").textContent = t("unlock");
      $(".lock-hint").textContent = t("lockHint");
      ov.hidden = false;
      setTimeout(() => $("#lockPass").focus(), 80);
    },

    appMenu() {
      const dd = $("#appDropdown");
      $("#mbAppName").addEventListener("click", (e) => {
        e.stopPropagation();
        this.dropdown(dd);
      });
    },

    controlCenter() {
      const cc = $("#controlCenter");
      const thumbs = $("#ccWallThumbs");
      thumbs.innerHTML = "";
      Wallpaper.list.forEach((w) => {
        const img = Theme.isDark() ? w.dark : w.light;
        const th = el("button", "cc-thumb");
        th.dataset.id = w.id;
        th.title = SITE.lang === "fa" ? w.name_fa : w.name_en;
        const abs = /^https?:/.test(img) ? img : url(asset(img));
        th.style.backgroundImage = `url("${abs}")`;
        th.addEventListener("click", () => { Wallpaper.set(w.id); toast(t("toasts.wallpaperChanged")); });
        thumbs.appendChild(th);
      });
      Wallpaper.apply();

      $("#ccBtn").addEventListener("click", (e) => {
        e.stopPropagation();
        if (!cc.hidden) { cc.hidden = true; return; }
        ["#appleDropdown", "#appDropdown"].forEach((s) => ($(s).hidden = true));
        cc.hidden = false;
        $("#ccTheme .cc-label").textContent = t("ccDarkMode");
        const dismiss = (ev) => { if (!cc.contains(ev.target) && ev.target.id !== "ccBtn") { cc.hidden = true; document.removeEventListener("pointerdown", dismiss); } };
        setTimeout(() => document.addEventListener("pointerdown", dismiss), 10);
      });
      $("#ccTheme").addEventListener("click", () => { Theme.toggle(); Wallpaper.apply(); });
      $("#ccLang").addEventListener("click", () => switchLang());
    },

    spotlightBtn() {
      $("#spotlightBtn").addEventListener("click", () => Spotlight.show());
    },

    langToggle() {
      $("#langToggle").addEventListener("click", () => switchLang());
      const label = $("#langLabel");
      if (label) label.textContent = SITE.lang === "fa" ? "EN" : "FA";
    },

    battery() {
      const icon = $("#battIcon");
      if (!navigator.getBattery) return;
      navigator.getBattery().then((b) => {
        const lvl = Math.round(b.level * 100);
        const fill = icon.querySelector("rect:nth-of-type(2)");
        if (fill) fill.setAttribute("width", Math.max(2, (lvl / 100) * 19).toFixed(1));
        icon.title = lvl + "%";
      }).catch(() => {});
    },
  };
  window.Menubar = Menubar;

  function switchLang() {
    const other = SITE.lang === "fa" ? "en" : "fa";
    const u = new URL(location.href);
    u.searchParams.set("lang", other);
    location.href = u.toString();
  }
  window.switchLang = switchLang;

  /* ── Spotlight ────────────────────────────────────────────────────── */
  const Spotlight = {
    ov: null, input: null, results: null, items: [], sel: -1,

    index() {
      const idx = [];
      APPS.filter((a) => !a.sep).forEach((a) => {
        idx.push({ kind: "app", id: a.id, icon: a.icon, label: t(`apps.${a.id}`), run: () => openApp(a.id) });
      });
      SITE.projects.forEach((p) => {
        idx.push({ kind: "project", id: p.slug, icon: p.cover, label: p.title, run: () => Win.open("safari", { project: p.slug }) });
      });
      SITE.posts.forEach((p) => {
        idx.push({ kind: "post", id: p.slug, icon: p.cover || ICON("blog"), label: p.title, run: () => Win.open("blog", { post: p.slug }) });
      });
      return idx;
    },

    show() {
      this.ov = $("#spotlight");
      this.input = $("#spotlightInput");
      this.results = $("#spotlightResults");
      this.ov.hidden = false;
      this.input.value = "";
      this.input.placeholder = t("spotlight.placeholder");
      this.render(this.index());
      setTimeout(() => this.input.focus(), 30);
    },

    hide() { this.ov.hidden = true; this.sel = -1; },

    render(list, q) {
      this.items = list.slice(0, 12);
      this.results.innerHTML = "";
      if (!this.items.length) {
        this.results.innerHTML = `<div class="spotlight-empty">${esc(t("spotlight.empty"))}</div>`;
        return;
      }
      this.items.forEach((it, i) => {
        const li = el("li");
        li.innerHTML = `
          <img src="${esc(/^https?:/.test(it.icon) || it.icon ? url(asset(it.icon)) : "")}" alt="" onerror="this.style.visibility='hidden'">
          <span>${esc(it.label)}</span>
          <span class="sp-kind">${esc(t(`spotlight.kind${it.kind.charAt(0).toUpperCase()}${it.kind.slice(1)}`))}</span>`;
        li.addEventListener("click", () => { this.hide(); it.run(); });
        this.results.appendChild(li);
      });
      this.sel = q ? 0 : -1;
      this.mark();
    },

    mark() {
      $$("#spotlightResults li").forEach((li, i) => li.classList.toggle("selected", i === this.sel));
    },

    filter(q) {
      q = q.trim().toLowerCase();
      if (!q) { this.render(this.index(), false); return; }
      const list = this.index().filter((it) => it.label.toLowerCase().includes(q));
      this.render(list, true);
    },

    init() {
      document.addEventListener("keydown", (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
          e.preventDefault();
          this.ov && !this.ov.hidden ? this.hide() : this.show();
        }
        if (e.key === "Escape") {
          if (this.ov && !this.ov.hidden) this.hide();
          $("#controlCenter").hidden = true;
        }
      });
      this.ov = $("#spotlight");
      this.input = $("#spotlightInput");
      this.results = $("#spotlightResults");
      this.ov.addEventListener("pointerdown", (e) => { if (e.target === this.ov) this.hide(); });
      this.input.addEventListener("input", () => this.filter(this.input.value));
      this.input.addEventListener("keydown", (e) => {
        const max = this.items.length;
        if (e.key === "ArrowDown") { e.preventDefault(); this.sel = Math.min(max - 1, this.sel + 1); this.mark(); }
        if (e.key === "ArrowUp") { e.preventDefault(); this.sel = Math.max(0, this.sel - 1); this.mark(); }
        if (e.key === "Enter" && this.sel >= 0 && this.items[this.sel]) {
          const it = this.items[this.sel];
          Track.send("search", (this.input.value || "").slice(0, 120));
          this.hide();
          it.run();
        }
      });
    },
  };
  window.Spotlight = Spotlight;

  /* ── Desktop icons ────────────────────────────────────────────────── */
  function buildDesktopIcons() {
    const wrap = $("#desktopIcons");
    wrap.innerHTML = "";
    const mk = (icon, label, act) => {
      const d = el("div", "desk-icon");
      d.innerHTML = `<img src="${esc(url(asset(icon)))}" alt=""><span>${esc(label)}</span>`;
      d.addEventListener("click", () => { $$(".desk-icon").forEach((x) => x.classList.remove("selected")); d.classList.add("selected"); });
      d.addEventListener("dblclick", act);
      wrap.appendChild(d);
    };
    DESKTOP_ICONS.forEach((id) => {
      if (id === "projects") mk(ICON("folder"), t("desktopIcons.projects"), () => Win.open("finder"));
      else if (id === "readme") mk(ICON("txt"), t("desktopIcons.readme"), () => Win.open("txtfile", { text: t("readmeTxt") }));
      else if (id === "resume") {
        if (SITE.profile.resumeUrl) mk(ICON("resume"), t("desktopIcons.resume"), () => Win.open("resume"));
      } else {
        const app = APP_BY_ID[id];
        if (app && !app.sep) mk(app.icon, t(`apps.${app.id}`), () => openApp(id));
      }
    });
  }

  /* ── Widgets ──────────────────────────────────────────────────────── */
  // Builders for every widget kind; the admin panel controls which widgets
  // exist, their card size (sm/md/lg), their order and the zone position.
  // Cards never scroll: content is clamped per size and a fit pass shrinks
  // the zone instead of letting it overflow the screen.
  const clampLines = (text, n) => {
    const words = String(text || "").trim().split(/\s+/);
    return words.length <= n * 3 ? text : words.slice(0, n * 3).join(" ") + "…";
  };

  function profileWidgetEl(compact = false) {
    const H = SITE.hero || {};
    const skills = Array.isArray(H.skills) ? H.skills : [];
    const shown = compact ? skills.slice(0, 4) : skills;
    const extra = skills.length - shown.length;
    const card = el("div", "widget widget-profile" + (compact ? " widget-mobile" : ""));
    card.innerHTML = `
      <div class="wp-top">
        <div class="avatar wp-avatar" style="background-image:url('${SITE.profile.photo ? esc(url(asset(SITE.profile.photo))) : ""}')">${SITE.profile.photo ? "" : esc(SITE.profile.initials)}</div>
        <div class="wp-id">
          <div class="w-title wp-name">${esc(H.name || SITE.profile.name)}</div>
          <div class="wp-role">${esc(SITE.profile.role || "")}</div>
        </div>
      </div>
      <div class="w-text wp-welcome">${esc(compact ? clampLines(H.welcome || "", 3) : (H.welcome || ""))}</div>
      ${shown.length ? `<ul class="w-skills">${shown.map((s) => `<li>${esc(s)}</li>`).join("")}</ul>` : ""}
      ${extra > 0 ? `<div class="wp-more">+${extra}</div>` : ""}`;
    return card;
  }

  const WIDGET_BUILDERS = {
    hello(size) {
      const H = SITE.hero || {};
      const hello = el("div", "widget widget-hello");
      const text = size === "sm" ? clampLines(H.text || t("widgets.helloText"), 3) : (H.text || t("widgets.helloText"));
      hello.innerHTML = `
        <div class="w-title">${esc(H.title || t("widgets.hello"))}</div>
        <div class="w-text">${esc(text)}</div>
        ${size !== "sm" && SITE.profile.motto ? `<div class="w-text w-motto">“${esc(SITE.profile.motto)}”</div>` : ""}`;
      return hello;
    },
    profile: () => profileWidgetEl(false),
    clock() {
      const clock = el("div", "widget widget-clock");
      clock.innerHTML = `<div class="w-date"></div><div class="w-time"></div>`;
      const dEl = $(".w-date", clock), tEl = $(".w-time", clock);
      const tick = () => {
        const now = new Date();
        try {
          dEl.textContent = new Intl.DateTimeFormat(t("dateLocale"), { weekday: "long", day: "numeric", month: "long" }).format(now);
          tEl.textContent = new Intl.DateTimeFormat(t("dateLocale"), { hour: "2-digit", minute: "2-digit" }).format(now);
        } catch {
          tEl.textContent = now.toTimeString().slice(0, 5);
        }
      };
      tick();
      setInterval(tick, 20000);
      return clock;
    },
    projects(size) {
      const list = (SITE.projects || []).filter((p) => p.featured).slice(0, size === "lg" ? 4 : 3);
      const card = el("div", "widget widget-projects");
      card.innerHTML = `<div class="w-title">${esc(t("widgets.projectsTitle"))}</div>` +
        (list.length
          ? `<div class="w-mini-list">${list.map((p) => `
              <button type="button" class="w-mini" data-slug="${esc(p.slug)}">
                <img src="${esc(p.cover ? url(asset(p.cover)) : "")}" alt="" onerror="this.style.visibility='hidden'">
                <span class="w-mini-name">${esc(p.title)}</span>
              </button>`).join("")}</div>`
          : `<div class="w-text">${esc(t("widgets.projectsEmpty"))}</div>`);
      $$(".w-mini", card).forEach((b) => b.addEventListener("click", () => {
        Win.open("safari", { project: b.dataset.slug });
      }));
      return card;
    },
    posts(size) {
      const list = (SITE.posts || []).slice(0, size === "lg" ? 4 : 3);
      const card = el("div", "widget widget-posts");
      card.innerHTML = `<div class="w-title">${esc(t("widgets.postsTitle"))}</div>` +
        (list.length
          ? `<div class="w-mini-list">${list.map((p) => `
              <button type="button" class="w-mini" data-slug="${esc(p.slug)}">
                <img src="${esc(p.cover ? url(asset(p.cover)) : "")}" alt="" onerror="this.style.visibility='hidden'">
                <span class="w-mini-name">${esc(p.title)}<small>${esc((p.date || "").slice(0, 10))}</small></span>
              </button>`).join("")}</div>`
          : `<div class="w-text">${esc(t("widgets.postsEmpty"))}</div>`);
      $$(".w-mini", card).forEach((b) => b.addEventListener("click", () => {
        Win.open("blog", { post: b.dataset.slug });
      }));
      return card;
    },
    skills() {
      const card = el("div", "widget widget-skills");
      const cats = (SITE.skills || []).slice(0, 3);
      card.innerHTML = `<div class="w-title">${esc(t("widgets.skillsTitle"))}</div>` +
        (cats.length
          ? cats.map((c) => `
            <div class="w-skill-cat">
              <div class="w-skill-name">${esc(c.category)}</div>
              <div class="w-chips">${(c.items || []).slice(0, 5).map((s) => `<span class="w-chip">${esc(s)}</span>`).join("")}</div>
            </div>`).join("")
          : `<div class="w-text">${esc(t("widgets.skillsEmpty"))}</div>`);
      return card;
    },
    contact() {
      const card = el("div", "widget widget-contact");
      const P = SITE.profile || {};
      const socials = (SITE.socials || []).slice(0, 4);
      card.innerHTML = `
        <div class="w-title">${esc(t("widgets.contactTitle"))}</div>
        <div class="w-text">${esc(P.availability || t("widgets.contactText"))}</div>
        <div class="w-actions">
          ${P.email ? `<button type="button" class="w-act" data-act="mail"><span class="w-act-ic">✉️</span><span dir="ltr">${esc(P.email)}</span></button>` : ""}
          ${P.phone ? `<button type="button" class="w-act" data-act="phone"><span class="w-act-ic">📞</span><span dir="ltr">${esc(P.phone)}</span></button>` : ""}
        </div>
        ${socials.length ? `<div class="w-chips w-socials">${socials.map((s) => `
          <a class="w-chip w-chip-link" href="${esc(s.href || "#")}" target="_blank" rel="noopener">${esc(s.label || s.id)}</a>`).join("")}</div>` : ""}`;
      const mailBtn = $('[data-act="mail"]', card);
      if (mailBtn) mailBtn.addEventListener("click", () => Win.open("mail"));
      const phoneBtn = $('[data-act="phone"]', card);
      if (phoneBtn) phoneBtn.addEventListener("click", async () => {
        try { await navigator.clipboard.writeText(P.phone); toast(t("toasts.copied")); } catch {}
      });
      return card;
    },
  };

  function buildWidgets() {
    const wrap = $("#widgets");
    wrap.innerHTML = "";
    const pos = WIDGETS_POS || { side: "end", valign: "top" };
    document.body.classList.toggle("widgets-at-start", pos.side === "start");
    wrap.dataset.valign = pos.valign === "middle" || pos.valign === "bottom" ? pos.valign : "top";
    WIDGET_LAYOUT.forEach((w) => {
      const build = WIDGET_BUILDERS[w.type];
      if (!build) return;
      const card = build(w.size || "md");
      card.classList.add("w-" + (w.size || "md"));
      wrap.appendChild(card);
    });
    // Never render an empty widget zone.
    if (!wrap.childElementCount) {
      const card = WIDGET_BUILDERS.profile();
      card.classList.add("w-md");
      wrap.appendChild(card);
    }
    fitWidgets();
  }

  /* Fit engine: the widget zone must NEVER scroll or spill into the dock.
     If the cards do not fit between the menu bar and the dock, we compact
     the zone first, then clip the tallest cards per column (with a fade-out)
     and — only when even a clipped minimum cannot fit (many widgets on a
     short screen) — hide the cards at the end of the list, like macOS which
     simply does not show widgets that have no room. The zone is bottom-
     anchored, so the dock and desktop icons are never pushed around. */
  function fitWidgets() {
    const wrap = $("#widgets");
    if (!wrap || !wrap.childElementCount || isMobile()) return;
    const reset = () => {
      wrap.classList.remove("wz-compact", "wz-clip");
      wrap.style.removeProperty("--clip-h");
      $$(".widget", wrap).forEach((c) => c.classList.remove("is-clipped", "wz-hide"));
    };
    const overflow = () => wrap.scrollHeight > wrap.clientHeight + 2;

    reset();
    if (!overflow()) return;
    wrap.classList.add("wz-compact");
    if (!overflow()) return;

    // Equal per-column clip height: how many cards share one column?
    wrap.classList.add("wz-clip");
    const cards = $$(".widget", wrap);
    const fitClip = () => {
      const zoneW = wrap.clientWidth;
      const gap = parseFloat(getComputedStyle(wrap).columnGap) || 10;
      const visible = cards.filter((c) => !c.classList.contains("wz-hide"));
      if (!visible.length) return;
      const firstW = visible[0].offsetWidth || 220;
      const perRow = Math.max(1, Math.floor((zoneW + gap) / (firstW + gap)));
      const rows = Math.ceil(visible.length / perRow);
      const availH = wrap.clientHeight;
      const clipH = Math.max(96, Math.floor((availH - (rows - 1) * gap) / rows));
      wrap.style.setProperty("--clip-h", clipH + "px");
      visible.forEach((c) => {
        if (c.scrollHeight > clipH + 4) c.classList.add("is-clipped");
        else c.classList.remove("is-clipped");
      });
    };
    fitClip();
    // Last resort: even the 96px clip floor cannot fit every row — drop
    // whole cards from the end until the zone fits (no scroll, no overlap).
    let guard = cards.length + 1;
    while (overflow() && guard-- > 0) {
      const visible = cards.filter((c) => !c.classList.contains("wz-hide"));
      if (visible.length <= 1) break;      // never hide the only card
      visible[visible.length - 1].classList.add("wz-hide");
      fitClip();
    }
  }
  /* Re-fit everything the viewport affects: widget zone, dock scale and the
     mobile home grid. Debounced — layout is pure CSS + box math, so this is
     cheap and keeps every zone inside the stage on any screen size. */
  let fitTimer = null, dockFitTimer = null, homeFitTimer = null;
  function fitAll() {
    fitWidgets();
    Dock.fit();
    fitMobileHome();
  }
  window.addEventListener("resize", () => {
    clearTimeout(fitTimer);
    clearTimeout(dockFitTimer);
    clearTimeout(homeFitTimer);
    fitTimer = setTimeout(fitWidgets, 160);
    dockFitTimer = setTimeout(() => Dock.fit(), 120);
    homeFitTimer = setTimeout(fitMobileHome, 120);
  });
  // Card heights change when cover images finish loading — re-fit then.
  window.addEventListener("load", fitAll);

  /* ── Context menu ─────────────────────────────────────────────────── */
  function initContextMenu() {
    const menu = $("#ctxMenu");
    const show = (x, y) => {
      menu.innerHTML = `
        <button data-act="wallpaper">${esc(t("ctx.changeWallpaper"))}</button>
        <button data-act="dark">${esc(t("ctx.darkMode"))}</button>
        <hr>
        <button data-act="terminal">${esc(t("ctx.openTerminal"))}</button>
        <button data-act="about">${esc(t("ctx.about"))}</button>`;
      menu.hidden = false;
      const mw = menu.offsetWidth, mh = menu.offsetHeight;
      menu.style.left = Math.min(x, innerWidth - mw - 8) + "px";
      menu.style.top = Math.min(y, innerHeight - mh - 8) + "px";
      const dismiss = (ev) => { if (!menu.contains(ev.target)) { menu.hidden = true; document.removeEventListener("pointerdown", dismiss); } };
      setTimeout(() => document.addEventListener("pointerdown", dismiss), 10);
    };
    document.addEventListener("contextmenu", (e) => {
      if (e.target.closest(".window") || e.target.closest(".dock")) return;
      if (e.target.closest(".terminal")) return;
      e.preventDefault();
      show(e.clientX, e.clientY);
    });
    menu.addEventListener("click", (e) => {
      const act = e.target.closest("button")?.dataset.act;
      if (!act) return;
      menu.hidden = true;
      if (act === "wallpaper") Win.open("settings");
      if (act === "dark") { Theme.toggle(); Wallpaper.apply(); }
      if (act === "terminal") Win.open("terminal");
      if (act === "about") Win.open("notes", { note: "about" });
    });
  }

  /* ── Lock overlay events ──────────────────────────────────────────── */
  function initLock() {
    const ov = $("#lockOverlay");
    const unlock = () => { ov.hidden = true; $("#lockPass").value = ""; };
    $("#lockBtn").addEventListener("click", unlock);
    $("#lockPass").addEventListener("keydown", (e) => { if (e.key === "Enter") unlock(); });
    ov.addEventListener("keydown", (e) => { if (e.key === "Escape") unlock(); });
  }

  /* ── Mobile home ──────────────────────────────────────────────────── */
  // iPhone-like home: a compact profile widget sits on page 1 above the app
  // grid. Pages hold at most 12 apps (4 cols × 3 rows) so the busiest admin
  // layout still never overflows the screen — extra apps automatically get
  // their own page. Users swipe left/right (or tap the dots).
  function buildMobileHome() {
    if (!isMobile()) return;
    if ($(".ios-home-wrap")) return;

    const mkApp = (app) => {
      const item = el("button", "ios-app");
      item.innerHTML = `<img src="${esc(url(asset(app.icon)))}" alt=""><span>${esc(t(`apps.${app.id}`))}</span>`;
      item.addEventListener("click", () => openApp(app.id));
      return item;
    };
    // Split a flat app list into pages of at most 12 icons.
    const MAX_PER_PAGE = 12;
    const chunk = (ids) => {
      const valid = ids.map((id) => APP_BY_ID[id]).filter((a) => a && !a.sep);
      const out = [];
      for (let i = 0; i < valid.length; i += MAX_PER_PAGE) out.push(valid.slice(i, i + MAX_PER_PAGE));
      return out;
    };

    const pageApps = chunk(MOBILE_HOME);
    if (!pageApps.length) pageApps.push([]); // never a fully empty home
    const page2Apps = chunk(MOBILE_HOME2);

    const wrap = el("div", "ios-home-wrap");
    const pages = el("div", "ios-pages");
    pageApps.forEach((apps, i) => {
      const page = el("section", "ios-page");
      if (i === 0) page.appendChild(profileWidgetEl(true)); // compact card
      page.appendChild(gridOf(apps));
      pages.appendChild(page);
    });
    page2Apps.forEach((apps) => {
      const page = el("section", "ios-page");
      page.appendChild(gridOf(apps));
      pages.appendChild(page);
    });
    function gridOf(apps) {
      const g = el("div", "ios-grid");
      apps.forEach((app) => g.appendChild(mkApp(app)));
      return g;
    }
    wrap.appendChild(pages);
    document.body.appendChild(wrap);

    // Page dots above the dock (iOS style).
    const pageCount = pages.childElementCount;
    const dots = el("div", "ios-dots");
    const dotEls = [];
    let goTo = (p) => { /* bound after the paging transform below */ };
    for (let i = 0; i < pageCount; i++) {
      const d = el("button", "ios-dot" + (i === 0 ? " active" : ""));
      d.type = "button";
      d.setAttribute("aria-label", `page ${i + 1}`);
      d.addEventListener("click", () => goTo(i));
      dots.appendChild(d);
      dotEls.push(d);
    }
    document.body.appendChild(dots);

    // Paging transform. The track is flex; in RTL the pages flow the other
    // way, so the sign of the offset flips.
    let cur = 0;
    const rtl = () => document.documentElement.dir === "rtl";
    const sign = () => (rtl() ? 1 : -1);
    const apply = (pct, animate) => {
      pages.style.transition = animate ? "transform .32s cubic-bezier(.22,.61,.36,1)" : "none";
      pages.style.transform = `translateX(${pct}%)`;
    };
    const setCur = (p, animate) => {
      cur = Math.max(0, Math.min(pageCount - 1, p));
      apply(sign() * 100 * cur, animate);
      dotEls.forEach((d, i) => d.classList.toggle("active", i === cur));
    };
    goTo = (p) => setCur(p, true);

    // Swipe: lock the axis after ~10px so vertical page scrolling still
    // works; drag follows the finger and snaps to the nearest page on release.
    let sx = 0, sy = 0, tracking = false, locked = null, swiped = false;
    wrap.addEventListener("pointerdown", (e) => {
      if (e.pointerType === "mouse" && e.button !== 0) return;
      sx = e.clientX; sy = e.clientY;
      tracking = true; locked = null; swiped = false;
    });
    wrap.addEventListener("pointermove", (e) => {
      if (!tracking) return;
      const dx = e.clientX - sx, dy = e.clientY - sy;
      if (locked === null) {
        if (Math.abs(dx) < 10 && Math.abs(dy) < 10) return;
        const forwardDx = rtl() ? dx > 0 : dx < 0;
        const atEdge = forwardDx ? cur >= pageCount - 1 : cur <= 0;
        locked = Math.abs(dx) > Math.abs(dy) * 1.15 && !atEdge ? "x" : "y";
      }
      if (locked !== "x") return;
      e.preventDefault();
      const w = wrap.clientWidth || 1;
      let pct = sign() * 100 * cur + (dx / w) * 100;
      const lo = Math.min(0, sign() * 100 * (pageCount - 1));
      const hi = Math.max(0, sign() * 100 * (pageCount - 1));
      pct = Math.max(lo, Math.min(hi, pct));
      apply(pct, false);
    });
    const endSwipe = (e) => {
      if (!tracking) return;
      tracking = false;
      if (locked !== "x") return;
      const dx = e.clientX - sx;
      const w = wrap.clientWidth || 1;
      swiped = true;
      const forward = rtl() ? dx > w * 0.22 : dx < -w * 0.22;
      const backward = rtl() ? dx < -w * 0.22 : dx > w * 0.22;
      setCur(cur + (forward ? 1 : backward ? -1 : 0), true);
    };
    wrap.addEventListener("pointerup", endSwipe);
    wrap.addEventListener("pointercancel", endSwipe);
    // A swipe must not open an app: swallow the click that follows it.
    wrap.addEventListener("click", (e) => {
      if (swiped) { e.stopPropagation(); e.preventDefault(); swiped = false; }
    }, true);

    const dock = el("div", "ios-dock");
    MOBILE_DOCK.forEach((id) => {
      const app = APP_BY_ID[id];
      if (!app) return;
      const btn = el("button", "ios-dock-app");
      btn.innerHTML = `<img src="${esc(url(asset(app.icon)))}" alt="">`;
      btn.addEventListener("click", () => openApp(app.id));
      dock.appendChild(btn);
    });
    document.body.appendChild(dock);

    fitMobileHome();
  }

  /* Mobile fit engine — the home screen NEVER scrolls vertically (real iOS
     behavior). Each page holds a fixed-height widget + a scalable app grid:
     measure both once at scale 1, then solve the exact scale s per page from
       fixed + s * (grid + page gaps) <= available
     and apply the smallest s (floor 0.5) via the --ios-scale var. Only in an
     extreme case does a single page scroll internally (.ios-scroll). Short
     landscape screens hide the widget in CSS (like real iOS). */
  function fitMobileHome() {
    const wrap = $(".ios-home-wrap");
    if (!wrap || !isMobile()) return;
    const pages = $$(".ios-page", wrap);
    const apply = (v) => wrap.style.setProperty("--ios-scale", v.toFixed(3));
    apply(1);
    // Pass 1 — analytic estimate per page: fixed widget + scalable grid/gaps.
    let scale = 1;
    const denoms = pages.map((p) => {
      const cs = getComputedStyle(p);
      const avail = p.clientHeight - (parseFloat(cs.paddingTop) + parseFloat(cs.paddingBottom));
      const kids = [...p.children];
      if (!kids.length) return 0;
      const gapBase = parseFloat(cs.rowGap) || 0;
      const fixed = kids.filter((k) => !k.classList.contains("ios-grid"))
        .reduce((a, k) => a + k.offsetHeight, 0);
      const flexible = kids.filter((k) => k.classList.contains("ios-grid"))
        .reduce((a, k) => a + k.offsetHeight, 0);
      const denom = flexible + gapBase * (kids.length - 1);
      if (denom > 0) {
        const s = (avail - fixed) / denom;    // exact fit for THIS page
        if (s < scale) scale = Math.max(0.5, s);
      }
      return denom;
    });
    apply(scale);
    // Pass 2 — residual correction: inner gaps and font rounding are not
    // perfectly linear, so shrink by the measured leftover until it fits.
    for (let i = 0; i < 3; i++) {
      let worst = 0;
      pages.forEach((p) => {
        const over = p.scrollHeight - p.clientHeight;
        if (over > worst) worst = over;
      });
      if (worst <= 0) break;
      const denom = Math.max(200, ...denoms);
      scale = Math.max(0.5, scale - (worst + 2) / denom);
      apply(scale);
    }
    // Extreme fallback: mark pages that still overflow (harmless when none).
    requestAnimationFrame(() => {
      pages.forEach((p) => p.classList.toggle("ios-scroll", p.scrollHeight > p.clientHeight + 2));
    });
  }

  /* ── Boot ─────────────────────────────────────────────────────────── */
  window.bootDesktop = function bootDesktop() {
    Theme.apply();
    Menubar.init();
    Dock.build();
    Dock.update();
    Spotlight.init();
    buildDesktopIcons();
    buildWidgets();
    initContextMenu();
    initLock();
    buildMobileHome();
    MNav.init();
    Router.init();

    document.addEventListener("mp:themechange", () => {
      Wallpaper.apply();
      const thumbs = $("#ccWallThumbs");
      if (thumbs && !thumbs.childElementCount) Menubar.controlCenter();
    });
  };
})();
