/* ============================================================================
   macportfo — apps.js
   Window content renderers: Finder, Safari (Projects), Notes, Blog, Music,
   Photos, VS Code, Contacts, Resume, Settings, Mail, Text/ImageViewer.
============================================================================ */
(function () {
  "use strict";

  const { SITE, t, esc, url, asset, Win, toast } = window;

  const isMobile = () => window.matchMedia("(max-width: 767px)").matches;

  /* ── Tiny markdown renderer (headings, bold, italic, code, lists, links, quotes) ── */
  function md(src) {
    if (!src) return "";
    const escapeHtml = (s) => s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    const blocks = [];
    let text = escapeHtml(String(src).replace(/\r\n/g, "\n"));

    // fenced code
    text = text.replace(/```([\s\S]*?)```/g, (m, code) => {
      blocks.push(`<pre><code>${code.replace(/^\n/, "")}</code></pre>`);
      return `\u0000CODE${blocks.length - 1}\u0000`;
    });

    const inline = (s) => s
      .replace(/`([^`]+)`/g, "<code>$1</code>")
      .replace(/\*\*([^*]+)\*\*/g, "<b>$1</b>")
      .replace(/\*([^*]+)\*/g, "<i>$1</i>")
      .replace(/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');

    const lines = text.split("\n");
    const out = [];
    let listType = null;
    const closeList = () => { if (listType) { out.push(`</${listType}>`); listType = null; } };
    for (const line of lines) {
      const codeMatch = line.match(/^\u0000CODE(\d+)\u0000$/);
      if (codeMatch) { closeList(); out.push(blocks[+codeMatch[1]]); continue; }
      const h = line.match(/^(#{1,4})\s+(.*)$/);
      if (h) { closeList(); out.push(`<h${h[1].length}>${inline(h[2])}</h${h[1].length}>`); continue; }
      const bq = line.match(/^>\s?(.*)$/);
      if (bq) { closeList(); out.push(`<blockquote>${inline(bq[1])}</blockquote>`); continue; }
      const ul = line.match(/^[-*]\s+(.*)$/);
      const ol = line.match(/^\d+[.)]\s+(.*)$/);
      if (ul) { if (listType !== "ul") { closeList(); out.push("<ul>"); listType = "ul"; } out.push(`<li>${inline(ul[1])}</li>`); continue; }
      if (ol) { if (listType !== "ol") { closeList(); out.push("<ol>"); listType = "ol"; } out.push(`<li>${inline(ol[1])}</li>`); continue; }
      if (line.trim() === "") { closeList(); continue; }
      closeList();
      out.push(`<p>${inline(line)}</p>`);
    }
    closeList();
    return out.join("\n");
  }
  window.md = md;

  /* ── shared: lightbox ─────────────────────────────────────────────── */
  let lbState = null;
  function showLightbox(images, index, caption) {
    closeLightbox();
    lbState = { images, index };
    const lb = document.createElement("div");
    lb.className = "lightbox";
    lb.id = "lightbox";
    lb.innerHTML = `
      <button class="lb-btn lb-prev" aria-label="prev"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 5l-7 7 7 7"/></svg></button>
      <img alt="">
      <button class="lb-btn lb-next" aria-label="next"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg></button>
      <button class="lb-close" aria-label="close"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 5l14 14M19 5L5 19"/></svg></button>
      <div class="lb-caption"></div>`;
    document.body.appendChild(lb);
    const img = $("img", lb);
    const cap = $(".lb-caption", lb);
    const draw = () => {
      const src = lbState.images[lbState.index];
      img.src = /^https?:/.test(src) ? src : url(asset(src));
      cap.textContent = caption ? caption(lbState.index) : "";
    };
    $(".lb-prev", lb).addEventListener("click", () => { lbState.index = (lbState.index - 1 + lbState.images.length) % lbState.images.length; draw(); });
    $(".lb-next", lb).addEventListener("click", () => { lbState.index = (lbState.index + 1) % lbState.images.length; draw(); });
    $(".lb-close", lb).addEventListener("click", closeLightbox);
    lb.addEventListener("pointerdown", (e) => { if (e.target === lb) closeLightbox(); });
    draw();
  }
  function closeLightbox() { const lb = document.getElementById("lightbox"); if (lb) lb.remove(); lbState = null; }
  window.showLightbox = showLightbox;

  const svgUri = (svgMarkup) => "data:image/svg+xml;charset=utf-8," + encodeURIComponent(svgMarkup);

  /* ── Finder ───────────────────────────────────────────────────────── */
  const finderState = { location: "projects", project: null, folder: null };

  function renderFinder(rec, data, body) {
    if (data && data.location) finderState.location = data.location;
    if (data && data.project) finderState.project = data.project;
    if (data && data.folder !== undefined) finderState.folder = data.folder;
    const F = t("finder");
    body.innerHTML = `
      <aside class="app-side">
        <div class="app-side-title">${esc(F.favorites)}</div>
        <button class="app-side-item" data-loc="projects"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 5h6l2 2h10v12H3z"/></svg>${esc(F.projects)}</button>
        <button class="app-side-item" data-loc="photos"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 15 5-5 4 4 3-3 6 5"/></svg>${esc(F.photos)}</button>
        <button class="app-side-item" data-loc="music"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3v10.6a4 4 0 1 0 2 3.4V7h5V3z"/></svg>${esc(F.music)}</button>
        <button class="app-side-item" data-loc="documents"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 3h9l5 5v13H6z"/><path d="M14 3v5h5"/></svg>${esc(F.documents)}</button>
        <div class="app-side-title">${esc(F.locations)}</div>
        <button class="app-side-item" data-loc="trash"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14"/></svg>${esc(F.trash)}</button>
      </aside>
      <div class="app-main win-scroll"></div>`;

    const main = $(".app-main", body);
    const sideItems = $$(".app-side-item", body);

    const setLoc = (loc) => {
      finderState.location = loc;
      finderState.project = null;
      draw();
    };

    function draw() {
      sideItems.forEach((b) => b.classList.toggle("active", b.dataset.loc === finderState.location));
      main.innerHTML = "";

      if (finderState.location === "trash") {
        main.innerHTML = `
          <div class="finder-grid">
            <div class="finder-item"><div class="finder-file-doc">OLD</div><span>old-todos.txt</span></div>
            <div class="finder-item"><div class="finder-file-doc">V1</div><span>old-portfolio.zip</span></div>
          </div>
          <div class="trash-note">${esc(F.emptyTrash)}</div>`;
        return;
      }

      if (finderState.location === "documents") {
        drawDocuments(main, rec, draw);
        return;
      }

      if (finderState.location === "photos") {
        renderPhotosGrid(main);
        return;
      }

      if (finderState.location === "music") {
        Win.open("music");
        main.innerHTML = `<div class="finder-empty">${esc(t("music.playlist"))}…</div>`;
        return;
      }

      // projects
      if (finderState.project) {
        renderProjectDetail(main, finderState.project,
          (slug) => { finderState.project = slug; draw(); },
          () => { if (!(isMobile() && window.MNav && MNav.viewBack(rec.el.id))) { finderState.project = null; draw(); } });
        return;
      }
      renderProjectsGrid(main, (p) => {
        finderState.project = p.slug;
        if (isMobile() && window.MNav) MNav.pushView(rec.el.id, () => { finderState.project = null; draw(); });
        draw();
      }, () => Win.open("safari"));
    }

    sideItems.forEach((b) => b.addEventListener("click", () => setLoc(b.dataset.loc)));
    rec.reopen = (d) => { if (d && d.location) setLoc(d.location); };
    draw();
  }

  /** Documents section: admin-managed folders & notes (desk_files). */
  function drawDocuments(main, rec, draw) {
    const files = SITE.files || [];
    const cur = finderState.folder || null;
    const items = files.filter((f) => (f.parent || null) === cur);
    const folders = items.filter((f) => f.kind === "folder");
    const notes = items.filter((f) => f.kind !== "folder");
    main.innerHTML = `
      ${cur !== null ? `<div class="finder-crumb"><button class="btn small" data-fup>← ${esc(t("finder.back"))}</button></div>` : ""}
      <div class="finder-grid"></div>
      ${items.length ? "" : `<div class="finder-empty">${esc(t("finder.emptyFolder"))}</div>`}`;
    const grid = $(".finder-grid", main);

    folders.concat(notes).forEach((f) => {
      const item = el("div", "finder-item");
      if (f.kind === "folder") {
        item.innerHTML = `<div class="finder-file-folder"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 5h6l2 2h10v12H3z"/></svg></div><span>${esc(f.title)}</span>`;
        item.addEventListener("dblclick", () => {
          const prev = finderState.folder;
          finderState.folder = f.id;
          if (isMobile() && window.MNav) MNav.pushView(rec.el.id, () => { finderState.folder = prev; draw(); });
          draw();
        });
      } else {
        item.innerHTML = `<div class="finder-file-doc">TXT</div><span>${esc(f.title)}</span>`;
        item.addEventListener("dblclick", () => Win.open("txtfile", { text: f.body || "", title: f.title }));
      }
      grid.appendChild(item);
    });

    const up = $("[data-fup]", main);
    if (up) up.addEventListener("click", () => {
      if (!(isMobile() && window.MNav && MNav.viewBack(rec.el.id))) { finderState.folder = null; draw(); }
    });
  }

  function renderProjectsGrid(main, onOpen, onSeeAll) {
    const grid = el("div", "finder-grid");
    main.appendChild(grid);
    if (!SITE.projects.length) {
      main.appendChild(el("div", "finder-empty", esc(t("safari.empty"))));
      return;
    }
    SITE.projects.forEach((p) => {
      const item = el("div", "finder-item");
      item.innerHTML = `
        <img src="${esc(url(asset(p.cover)))}" alt="" loading="lazy">
        <span>${esc(p.title)}</span>`;
      item.addEventListener("dblclick", () => onOpen(p));
      grid.appendChild(item);
    });
    if (onSeeAll) {
      const all = el("button", "btn", esc(t("safari.all")) + " →");
      all.style.margin = "0 16px 18px";
      all.addEventListener("click", onSeeAll);
      main.appendChild(all);
    }
  }

  function renderProjectDetail(main, slug, onNav, onBack) {
    const p = SITE.projects.find((x) => x.slug === slug);
    if (!p) { main.innerHTML = `<div class="finder-empty">${esc(t("safari.empty"))}</div>`; return; }
    if (window.Track) Track.send("view_project", slug);
    const S = t("safari");
    const idx = SITE.projects.indexOf(p);
    const prev = SITE.projects[idx - 1], next = SITE.projects[idx + 1];
    main.innerHTML = `
      <div class="win-scroll" style="flex:1;overflow-y:auto">
        <img class="proj-hero" src="${esc(url(asset(p.cover)))}" alt="">
        <div class="proj-body">
          ${onBack ? '<button class="btn article-back">←</button>' : ""}
          <h1>${esc(p.title)}</h1>
          <div class="proj-meta">
            ${p.year ? `<span class="year">${esc(p.year)}</span>` : ""}
            <div class="proj-tags">${p.tags.map((tag) => `<span class="tag">${esc(tag)}</span>`).join("")}</div>
          </div>
          <div class="proj-desc">${md(p.description || p.summary)}</div>
          <div class="proj-actions">
            ${p.liveUrl ? `<a class="btn primary" href="${esc(p.liveUrl)}" target="_blank" rel="noopener">${esc(S.viewLive)} ↗</a>` : ""}
            ${p.repoUrl ? `<a class="btn" href="${esc(p.repoUrl)}" target="_blank" rel="noopener">${esc(S.viewRepo)} ↗</a>` : ""}
          </div>
          ${p.images.length ? `<div class="proj-gallery">${p.images.map((im, i) => `<img src="${esc(url(asset(im)))}" data-i="${i}" loading="lazy" alt="">`).join("")}</div>` : ""}
          <div class="proj-actions" style="justify-content:space-between">
            ${prev ? `<button class="btn" data-nav="${esc(prev.slug)}">← ${esc(prev.title)}</button>` : "<span></span>"}
            ${next ? `<button class="btn" data-nav="${esc(next.slug)}">${esc(next.title)} →</button>` : "<span></span>"}
          </div>
        </div>
      </div>`;
    const backBtn = $(".article-back", main);
    if (backBtn && onBack) backBtn.addEventListener("click", onBack);
    $$("[data-nav]", main).forEach((b) => b.addEventListener("click", () => onNav(b.dataset.nav)));
    $$(".proj-gallery img", main).forEach((im) => im.addEventListener("click", () => showLightbox(p.images, +im.dataset.i, (i) => p.title)));
  }

  /* ── Safari (Projects) ────────────────────────────────────────────── */
  const safariHistory = { stack: [], pos: -1 };

  function renderSafari(rec, data, body) {
    body.classList.add("column");
    body.innerHTML = `
      <div class="safari-toolbar">
        <button class="safari-navbtn" data-nav="back" title="back"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 5l-7 7 7 7"/></svg></button>
        <button class="safari-navbtn" data-nav="fwd" title="forward"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7"/></svg></button>
        <span class="safari-url"><svg viewBox="0 0 24 24" width="11" height="11" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg><span class="su-text"></span></span>
        <button class="safari-navbtn" data-nav="home" title="home"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/></svg></button>
      </div>
      <div class="app-main win-scroll"></div>`;

    const main = $(".app-main", body);
    const urlText = $(".su-text", body);

    const nav = (view, push = true) => {
      if (push) {
        safariHistory.stack = safariHistory.stack.slice(0, safariHistory.pos + 1);
        safariHistory.stack.push(view); safariHistory.pos++;
        // Mobile: a detail view opened from the grid gets a history frame so
        // the browser back button returns to the grid instead of leaving.
        if (view.slug && isMobile() && window.MNav) {
          MNav.pushView(rec.el.id, () => {
            if (safariHistory.pos > 0) { safariHistory.pos--; draw(safariHistory.stack[safariHistory.pos]); }
            else draw({});
          });
        }
      }
      draw(view);
    };

    function draw(view) {
      urlText.textContent = view.slug
        ? `example.com/projects/${view.slug}`
        : (view.filter === "featured" ? "example.com/projects/featured" : "example.com/projects");

      if (view.slug) {
        renderProjectDetail(main, view.slug, (slug) => nav({ slug }),
          () => { if (!(isMobile() && window.MNav && MNav.viewBack(rec.el.id))) nav({}); });
        return;
      }
      main.innerHTML = `
        <div class="safari-chips">
          <button class="chip" data-f="all">${esc(t("safari.all"))}</button>
          <button class="chip" data-f="featured">${esc(t("safari.featured"))}</button>
        </div>
        <div class="safari-cards"></div>`;
      $$(".chip", main).forEach((c) => c.classList.toggle("active", (c.dataset.f === (view.filter || "all"))));
      const list = SITE.projects.filter((p) => !view.filter || view.filter === "all" || p.featured);
      const cards = $(".safari-cards", main);
      if (!list.length) {
        cards.innerHTML = `<div class="safari-empty" style="grid-column:1/-1">${esc(t("safari.empty"))}</div>`;
        return;
      }
      list.forEach((p) => {
        const card = el("div", "proj-card");
        card.innerHTML = `
          <img src="${esc(url(asset(p.cover)))}" loading="lazy" alt="">
          <div class="proj-card-body">
            <h3>${esc(p.title)}</h3>
            <p>${esc(p.summary)}</p>
            <div class="proj-card-foot">
              <div class="proj-tags">${p.tags.slice(0, 3).map((tag) => `<span class="tag">${esc(tag)}</span>`).join("")}</div>
              <span class="year">${esc(p.year || "")}</span>
            </div>
          </div>`;
        card.addEventListener("click", () => nav({ slug: p.slug }));
        cards.appendChild(card);
      });
    }

    $$("[data-nav]", body).forEach((b) => b.addEventListener("click", () => {
      const a = b.dataset.nav;
      if (a === "back") {
        if (isMobile() && window.MNav && MNav.viewBack(rec.el.id)) return;
        if (safariHistory.pos > 0) { safariHistory.pos--; draw(safariHistory.stack[safariHistory.pos]); }
      }
      if (a === "fwd") { if (safariHistory.pos < safariHistory.stack.length - 1) { safariHistory.pos++; draw(safariHistory.stack[safariHistory.pos]); } }
      if (a === "home") nav({});
    }));

    rec.cleanup = () => { safariHistory.stack = []; safariHistory.pos = -1; };
    if (data && data.project) {
      // direct deep-link (Spotlight/terminal): initial view, no history frame
      const p = SITE.projects.find((x) => x.slug === data.project);
      safariHistory.stack = [{ slug: data.project }]; safariHistory.pos = 0;
      if (p) renderProjectDetail(main, data.project, (slug) => nav({ slug }), () => nav({}));
      else nav({ filter: "all" }, true);
    }
    else if (safariHistory.pos >= 0) draw(safariHistory.stack[safariHistory.pos]);
    else nav({ filter: "all" }, true);
  }

  /* ── Notes ────────────────────────────────────────────────────────── */
  function renderNotes(rec, data, body) {
    const N = t("notes");
    const notes = [
      { id: "about", title: N.about },
      { id: "skills", title: N.skills },
      { id: "experience", title: N.experience },
      { id: "facts", title: N.facts },
    ];
    body.innerHTML = `
      <aside class="app-side">
        <div class="app-side-title">${esc(SITE.profile.name)}</div>
        ${notes.map((n) => `<button class="app-side-item notes-list-item" data-note="${n.id}"><span class="n-title">${esc(n.title)}</span></button>`).join("")}
      </aside>
      <div class="app-main win-scroll notes-doc"></div>`;

    const main = $(".notes-doc", body);
    const P = SITE.profile;

    const views = {
      about() {
        main.innerHTML = `
          <h1>${esc(N.about)}</h1>
          <div class="n-date">${esc(P.headline)}</div>
          <div class="notes-profile-row">
            <div class="avatar" style="background-image:url('${P.photo ? esc(url(asset(P.photo))) : ""}')">${P.photo ? "" : esc(P.initials)}</div>
            <div>
              <div class="np-name">${esc(P.name)}</div>
              <div class="np-role">${esc(P.role)} · ${esc(P.location)}</div>
            </div>
          </div>
          ${P.summary.map((para) => `<p>${esc(para)}</p>`).join("")}
          ${P.focus.length ? `<h2>${esc(N.focus)}</h2><ul>${P.focus.map((f) => `<li>${esc(f)}</li>`).join("")}</ul>` : ""}
          ${P.motto ? `<h2>${esc(N.mottoTitle)}</h2><p>“${esc(P.motto)}”</p>` : ""}`;
      },
      skills() {
        main.innerHTML = `<h1>${esc(N.skills)}</h1><div class="n-date">${esc(N.stack)}</div>` +
          SITE.skills.map((cat) => `
            <h2>${esc(cat.category)}</h2>
            <div class="proj-tags">${cat.items.map((s) => `<span class="tag">${esc(s)}</span>`).join("")}</div>
          `).join("");
      },
      experience() {
        main.innerHTML = `<h1>${esc(N.experience)}</h1><div class="n-date"></div>` +
          SITE.experience.map((ex) => `
            <div class="timeline-item">
              <div class="t-period">${esc(ex.period)}</div>
              <div class="t-title">${esc(ex.title)}</div>
              <div class="t-org">${esc(ex.org)}</div>
              ${ex.description ? `<p>${esc(ex.description)}</p>` : ""}
            </div>`).join("") +
          `<h2>${esc(N.contactQuick)}</h2><p>${esc(P.email)} · ${esc(P.phone || "")}</p>`;
      },
      facts() {
        main.innerHTML = `<h1>${esc(N.facts)}</h1><div class="n-date"></div>` +
          P.funFacts.map((f) => `<div class="funfact">${esc(f)}</div>`).join("");
      },
    };

    const open = (id) => {
      $$(".notes-list-item", body).forEach((b) => b.classList.toggle("active", b.dataset.note === id));
      views[id]();
    };
    $$(".notes-list-item", body).forEach((b) => b.addEventListener("click", () => {
      open(b.dataset.note);
      // keep the address bar in sync on desktop (/about, /skills, …)
      if (!isMobile() && window.Router) {
        const p = Router.pathFor("notes", { note: b.dataset.note });
        if (p) Router.push(p);
      }
    }));
    // Router (browser back/forward) re-opens the note matching the URL.
    rec.reopen = (d) => open((d && d.note) || "about");
    open((data && data.note) || "about");
  }

  /* ── Blog ─────────────────────────────────────────────────────────── */
  function renderBlog(rec, data, body) {
    const B = t("blog");
    const main = el("div", "app-main win-scroll");
    body.appendChild(main);

    const list = () => {
      main.innerHTML = `<div class="blog-list"></div>`;
      const wrapEl = $(".blog-list", main);
      if (!SITE.posts.length) { wrapEl.innerHTML = `<div class="finder-empty">${esc(B.empty)}</div>`; return; }
      SITE.posts.forEach((p) => {
        const item = el("div", "post-item");
        item.innerHTML = `
          <img src="${esc(url(asset(p.cover)))}" loading="lazy" alt="">
          <div style="min-width:0">
            <div class="pi-title">${esc(p.title)}</div>
            <div class="pi-excerpt">${esc(p.excerpt)}</div>
            <div class="pi-date">${esc(fmtDate(p.date))}</div>
          </div>`;
        item.addEventListener("click", () => article(p, { push: true }));
        wrapEl.appendChild(item);
      });
    };

    const article = (p, opts = {}) => {
      if (window.Track) Track.send("view_post", p.slug, "blog");
      const words = (p.body || "").split(/\s+/).length;
      const mins = Math.max(1, Math.round(words / 180));
      main.innerHTML = `
        <div class="article-view win-scroll">
          <img class="article-hero" src="${esc(url(asset(p.cover)))}" alt="">
          <div class="article-body">
            <button class="btn article-back">← ${esc(B.back)}</button>
            <h1>${esc(p.title)}</h1>
            <div class="a-date">${esc(fmtDate(p.date))} · ${mins} ${esc(B.readingTime)}</div>
            ${md(p.body)}
          </div>
        </div>`;
      $(".article-back", main).addEventListener("click", () => {
        // Phone: in-app back pops the MNav frame; desktop: use real history
        // when the article was pushed, otherwise swap URL without a frame.
        if (isMobile() && window.MNav && MNav.viewBack(rec.el.id)) return;
        if (!isMobile() && window.Router) {
          if (history.state && history.state.mp === "spa") { history.back(); return; }
          list();
          Router.replace(Router.pathFor("blog", {}));
          return;
        }
        list();
      });
      if (opts.push) {
        const path = window.Router ? Router.pathFor("blog", { post: p.slug }) : null;
        if (isMobile() && window.MNav) MNav.pushView(rec.el.id, list, path);
        else if (path) Router.push(path);
      }
      main.scrollTop = 0;
    };

    // Router (browser back/forward) re-renders list or article from the URL.
    rec.reopen = (d) => {
      if (d && d.post) {
        const p = SITE.posts.find((x) => x.slug === d.post);
        if (p) article(p); else list();
      } else list();
    };

    if (data && data.post) {
      const p = SITE.posts.find((x) => x.slug === data.post);
      if (p) article(p); else list();
    } else list();
  }

  function fmtDate(d) {
    if (!d) return "";
    const date = new Date(d.replace(" ", "T"));
    if (isNaN(date)) return d;
    try { return new Intl.DateTimeFormat(t("dateLocale"), { year: "numeric", month: "long", day: "numeric" }).format(date); }
    catch { return d; }
  }
  window.fmtDate = fmtDate;

  /* ── Photos ───────────────────────────────────────────────────────── */
  function renderPhotosGrid(main) {
    main.innerHTML = `<div class="photos-grid"></div>`;
    const grid = $(".photos-grid", main);
    if (!SITE.photos.length) { main.innerHTML = `<div class="finder-empty">${esc(t("photos.empty"))}</div>`; return; }
    SITE.photos.forEach((ph, i) => {
      const fig = document.createElement("figure");
      fig.innerHTML = `<img src="${esc(url(asset(ph.image)))}" loading="lazy" alt=""><figcaption>${esc(ph.title)}</figcaption>`;
      fig.addEventListener("click", () => showLightbox(SITE.photos.map((x) => x.image), i, (j) => SITE.photos[j].title));
      grid.appendChild(fig);
    });
  }

  function renderPhotos(rec, data, body) {
    const main = el("div", "app-main win-scroll");
    body.appendChild(main);
    renderPhotosGrid(main);
  }

  /* ── Music ────────────────────────────────────────────────────────── */
  let audio = null;

  function renderMusic(rec, data, body) {
    const M = t("music");
    body.innerHTML = `
      <div class="music-wrap">
        <div class="app-main music-list win-scroll">
          <div class="app-side-title" style="padding:4px 12px 8px">${esc(M.playlist)}</div>
          <div class="track-list"></div>
        </div>
        <aside class="music-player">
          <img class="music-cover" alt="" src="${esc(url(asset((SITE.customIcons && SITE.customIcons.music && SITE.customIcons.music.src) ? `${SITE.customIcons.music.src}?v=${SITE.customIcons.music.v || 0}` : ((SITE.defaultIcons && SITE.defaultIcons.music) || "assets/img/apps/music.png"))))}">
          <div class="music-now"><div class="np-title">—</div><div class="np-artist"></div></div>
          <div class="music-seek">
            <input type="range" min="0" max="100" value="0" step="0.1">
            <div class="music-times"><span class="cur">0:00</span><span class="dur">0:00</span></div>
          </div>
          <div class="music-controls">
            <button class="mctrl prev"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M6 5h2v14H6zM20 5v14l-11-7z"/></svg></button>
            <button class="mctrl play"><svg class="ic-play" viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M8 5v14l11-7z"/></svg><svg class="ic-pause" viewBox="0 0 24 24" width="22" height="22" fill="currentColor" style="display:none"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg></button>
            <button class="mctrl next"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M16 5h2v14h-2zM4 5v14l11-7z"/></svg></button>
          </div>
        </aside>
      </div>`;

    const listEl = $(".track-list", body);
    const coverEl = $(".music-cover", body);
    const titleEl = $(".np-title", body);
    const artistEl = $(".np-artist", body);
    const playBtn = $(".mctrl.play", body);
    const icPlay = $(".ic-play", playBtn), icPause = $(".ic-pause", playBtn);
    const seek = $('input[type=range]', body);
    const curEl = $(".cur", body), durEl = $(".dur", body);
    let current = -1;

    if (!audio) audio = new Audio();
    audio.pause();

    if (!SITE.tracks.length) { listEl.innerHTML = `<div class="finder-empty">${esc(M.empty)}</div>`; }

    SITE.tracks.forEach((tr, i) => {
      const row = el("div", "track-row");
      row.innerHTML = `
        <img src="${esc(url(asset(tr.cover)))}" alt="" loading="lazy">
        <div><div class="tr-title">${esc(tr.title)}</div><div class="tr-artist">${esc(tr.artist)}</div></div>
        <span class="tr-eq" style="display:none"><span></span><span></span><span></span><span></span></span>`;
      row.addEventListener("click", () => play(i));
      listEl.appendChild(row);
    });

    function fmt(s) {
      if (!isFinite(s)) return "0:00";
      const m = Math.floor(s / 60), ss = Math.floor(s % 60);
      return m + ":" + String(ss).padStart(2, "0");
    }

    function play(i) {
      if (!SITE.tracks.length) return;
      current = i;
      const tr = SITE.tracks[i];
      if (!/^https?:/.test(tr.url) && !tr.url.startsWith("uploads/")) {
        toast(t("mail.err"));
        return;
      }
      audio.src = /^https?:/.test(tr.url) ? tr.url : url(tr.url);
      audio.play().catch(() => toast(t("mail.err")));
      titleEl.textContent = tr.title;
      artistEl.textContent = tr.artist || "";
      coverEl.src = url(asset(tr.cover));
      $$(".track-row", listEl).forEach((r, j) => {
        r.classList.toggle("playing", j === i);
        const eq = $(".tr-eq", r);
        if (eq) eq.style.display = j === i ? "flex" : "none";
      });
      icPlay.style.display = "none";
      icPause.style.display = "";
    }

    function toggle() {
      if (current < 0) { play(0); return; }
      if (audio.paused) { audio.play().catch(() => {}); icPlay.style.display = "none"; icPause.style.display = ""; }
      else { audio.pause(); icPlay.style.display = ""; icPause.style.display = "none"; }
    }

    playBtn.addEventListener("click", toggle);
    $(".mctrl.next", body).addEventListener("click", () => SITE.tracks.length && play((current + 1) % SITE.tracks.length));
    $(".mctrl.prev", body).addEventListener("click", () => SITE.tracks.length && play((current - 1 + SITE.tracks.length) % SITE.tracks.length));
    seek.addEventListener("input", () => { if (isFinite(audio.duration)) audio.currentTime = (seek.value / 100) * audio.duration; });
    audio.addEventListener("timeupdate", () => {
      if (isFinite(audio.duration) && audio.duration > 0) {
        seek.value = (audio.currentTime / audio.duration) * 100;
        curEl.textContent = fmt(audio.currentTime);
        durEl.textContent = fmt(audio.duration);
      }
    });
    audio.addEventListener("ended", () => SITE.tracks.length && play((current + 1) % SITE.tracks.length));

    rec.cleanup = () => { try { audio.pause(); } catch {} };
  }

  /* ── Contacts ─────────────────────────────────────────────────────── */
  function renderContact(rec, data, body) {
    const C = t("contacts");
    const P = SITE.profile;
    const photo = P.photo ? url(asset(P.photo)) : "";
    body.innerHTML = `
      <div class="contact-card">
        <div class="avatar" style="background-image:url('${esc(photo)}'); display:${photo ? "block" : "grid"}; place-items:center; font-size:26px; font-weight:800; color:var(--text-2)">${photo ? "" : esc(P.initials)}</div>
        <div class="c-name">${esc(P.name)}</div>
        <div class="c-role">${esc(P.role)} · ${esc(P.location)}</div>
        ${P.availability ? `<div class="c-avail">${esc(P.availability)}</div>` : ""}
        <div class="contact-rows"></div>
        <div class="mail-contact-strip">
          <button class="btn primary" data-act="mail">✉ ${esc(t("mail.title"))}</button>
        </div>
      </div>`;
    const rows = $(".contact-rows", body);
    const addRow = (svg, label, value, act) => {
      const row = el("button", "contact-row");
      row.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">${svg}</svg>
        <span><span class="cr-label">${esc(label)}</span><br><span class="cr-value">${esc(value)}</span></span>`;
      row.addEventListener("click", act);
      rows.appendChild(row);
    };
    if (P.email) addRow('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>', C.email, P.email, () => copyText(P.email));
    if (P.phone) addRow('<path d="M5 4h4l2 5-3 2a13 13 0 0 0 5 5l2-3 5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>', C.phone, P.phone, () => copyText(P.phone));
    if (P.website) addRow('<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>', C.website, P.website, () => window.open(P.website, "_blank"));
    SITE.socials.filter((s) => s.id !== "email").forEach((s) => {
      addRow('<path d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/>', s.label, s.handle, () => window.open(s.href, "_blank"));
    });
    $('[data-act="mail"]', body).addEventListener("click", () => Win.open("mail"));
  }

  async function copyText(text) {
    try {
      await navigator.clipboard.writeText(text);
      toast(t("contacts.copy"));
    } catch {
      const ta = document.createElement("textarea");
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand("copy");
      ta.remove();
      toast(t("contacts.copy"));
    }
  }
  window.copyText = copyText;

  /* ── Mail (contact form) ──────────────────────────────────────────── */
  function renderMail(rec, data, body) {
    const M = t("mail");
    body.innerHTML = `
      <div class="mail-wrap">
        <div class="mail-card">
          <h2>${esc(M.title)}</h2>
          <div class="m-sub">${esc(M.subtitle)}</div>
          <form class="mail-form" novalidate>
            <div class="mail-row2">
              <div class="field"><label>${esc(M.name)}</label><input class="input" name="name" required autocomplete="name"></div>
              <div class="field"><label>${esc(M.email)}</label><input class="input" name="email" type="email" required autocomplete="email"></div>
            </div>
            <div class="field"><label>${esc(M.subject)}</label><input class="input" name="subject"></div>
            <div class="field"><label>${esc(M.body)}</label><textarea class="input" name="body" required></textarea></div>
            <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">
            <button class="btn primary" type="submit">${esc(M.send)}</button>
          </form>
        </div>
      </div>`;

    const form = $("form", body);
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const fd = new FormData(form);
      if (fd.get("website_hp")) return; // honeypot
      const name = (fd.get("name") || "").trim();
      const email = (fd.get("email") || "").trim();
      const subject = (fd.get("subject") || "").trim();
      const message = (fd.get("body") || "").trim();
      if (!name || !email || !message) { toast(M.fillAll); return; }
      if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) { toast(M.badEmail); return; }
      const btn = $("button[type=submit]", form);
      btn.disabled = true;
      btn.textContent = M.sending;
      try {
        // Trailing slash: a bare "/api" can be 301-redirected by Apache,
        // which would turn this POST into a body-less GET.
        const res = await fetch(url("api/"), {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "contact", name, email, subject, message }),
        });
        const json = await res.json().catch(() => null);
        if (!json || !json.ok) {
          const ex = new Error((json && json.error) || "error");
          ex.code = (json && json.error) || "";
          throw ex;
        }
        $(".mail-card", body).innerHTML = `
          <div class="mail-sent">
            <div class="m-ic"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M4 12.5 9.5 18 20 6.5"/></svg></div>
            <h2>${esc(M.sent)}</h2>
            <div class="m-sub">${esc(M.sentSub)}</div>
            <button class="btn">${esc(M.again)}</button>
          </div>`;
        $(".mail-sent .btn", body).addEventListener("click", () => renderMail(rec, data, body));
      } catch (ex) {
        const map = {
          "rate limited": M.rateLimited,
          "invalid email": M.badEmail,
          "missing fields": M.fillAll,
          "too long": M.tooLong,
        };
        toast((ex && ex.code && map[ex.code]) || M.err);
        btn.disabled = false;
        btn.textContent = M.send;
      }
    });
  }

  /* ── Resume ───────────────────────────────────────────────────────── */
  function renderResume(rec, data, body) {
    body.classList.add("column");
    const R = t("resume");
    const P = SITE.profile;
    body.innerHTML = `
      <div class="resume-wrap">
        <div class="resume-toolbar">
          <strong style="font-size:13.5px">${esc(P.name)} — ${esc(t("menu.resume"))}</strong>
          <span style="flex:1"></span>
          ${P.resumeUrl ? `
            <button class="btn" data-act="tab">${esc(R.openTab)}</button>
            <a class="btn primary" href="${esc(url(asset(P.resumeUrl)))}" download>${esc(R.download)}</a>` : ""}
        </div>
        <div class="resume-doc"></div>
      </div>`;
    const doc = $(".resume-doc", body);
    if (P.resumeUrl) {
      const frame = el("iframe", "resume-frame");
      frame.src = url(asset(P.resumeUrl));
      doc.appendChild(frame);
      $('[data-act="tab"]', body).addEventListener("click", () => window.open(url(asset(P.resumeUrl)), "_blank"));
    } else {
      doc.innerHTML = `<div class="resume-empty"><svg viewBox="0 0 24 24" width="42" height="42" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 3h9l5 5v13H6z"/><path d="M14 3v5h5"/></svg><p>${esc(R.empty)}</p></div>`;
    }
  }

  /* ── Settings ─────────────────────────────────────────────────────── */
  function renderSettings(rec, data, body) {
    const S = t("settings");
    body.innerHTML = `
      <div class="settings-wrap">
        <aside class="app-side">
          <div class="app-side-title">${esc(S.appearance)}</div>
          <button class="app-side-item active" data-pane="appearance">${esc(S.appearance)}</button>
          <div class="app-side-title">${esc(S.language)}</div>
          <button class="app-side-item" data-pane="language">${esc(S.language)}</button>
          <div class="app-side-title">${esc(S.about)}</div>
          <button class="app-side-item" data-pane="about">${esc(S.about)}</button>
        </aside>
        <div class="app-main"><div class="settings-main"><div class="settings-section"></div></div></div>
      </div>`;
    const pane = $(".settings-section", body);

    const drawAppearance = () => {
      pane.innerHTML = `
        <h2>${esc(S.appearance)}</h2>
        <div class="settings-card">
          <div class="s-row"><div><div class="s-label">${esc(S.theme)}</div></div>
            <div class="seg">
              <button data-mode="dark" class="${Theme.mode === "dark" ? "active" : ""}">${esc(S.themeDark)}</button>
              <button data-mode="light" class="${Theme.mode === "light" ? "active" : ""}">${esc(S.themeLight)}</button>
              <button data-mode="auto" class="${Theme.mode === "auto" ? "active" : ""}">${esc(S.themeAuto)}</button>
            </div>
          </div>
        </div>
        <div class="settings-card">
          <div class="s-label">${esc(S.wallpaper)}</div>
          <div class="wall-picker">
            ${Wallpaper.list.map((w) => {
              const img = Theme.isDark() ? w.dark : w.light;
              return `<button class="wall-option ${Wallpaper.id === w.id ? "active" : ""}" data-id="${esc(w.id)}" style="background-image:url('${esc(url(asset(img)))}')"><span>${esc(SITE.lang === "fa" ? w.name_fa : w.name_en)}</span></button>`;
            }).join("")}
          </div>
        </div>`;
      $$("[data-mode]", pane).forEach((b) => b.addEventListener("click", () => { Theme.set(b.dataset.mode); drawAppearance(); }));
      $$(".wall-option", pane).forEach((b) => b.addEventListener("click", () => { Wallpaper.set(b.dataset.id); drawAppearance(); toast(t("toasts.wallpaperChanged")); }));
    };

    const drawLanguage = () => {
      pane.innerHTML = `
        <h2>${esc(S.language)}</h2>
        <div class="settings-card">
          <div class="s-row"><div class="s-label">فارسی (RTL)</div>
            <div class="seg"><button class="${SITE.lang === "fa" ? "active" : ""}">${esc(S.current)} ✓</button></div>
          </div>
          <div class="s-row"><div class="s-label">English (LTR)</div>
            <div class="seg"><button data-lang="en">${esc(S.current !== "English" ? "Switch" : "Switch")}</button></div>
          </div>
        </div>`;
      $("[data-lang]", pane).addEventListener("click", () => switchLang());
    };

    const drawAbout = () => {
      pane.innerHTML = `
        <h2>${esc(S.about)}</h2>
        <div class="settings-card" style="text-align:center; justify-items:center">
          <div class="avatar" style="background-image:url('${SITE.profile.photo ? esc(url(asset(SITE.profile.photo))) : ""}')"></div>
          <div class="s-label" style="font-size:15px">${esc(SITE.profile.name)}</div>
          <div style="font-size:12px;color:var(--text-3)">macOS-style Portfolio · PHP + MySQL</div>
          <p style="font-size:12.5px;color:var(--text-2);line-height:1.9">${esc(S.aboutText)}</p>
        </div>`;
    };

    $$(".app-side-item", body).forEach((b) => b.addEventListener("click", () => {
      $$(".app-side-item", body).forEach((x) => x.classList.remove("active"));
      b.classList.add("active");
      const paneId = b.dataset.pane;
      ({ appearance: drawAppearance, language: drawLanguage, about: drawAbout })[paneId]();
    }));
    drawAppearance();
  }

  /* ── Text & Image viewer ──────────────────────────────────────────── */
  function renderText(rec, data, body) {
    const pre = el("div", "textviewer-wrap");
    pre.textContent = (data && data.text) || "";
    body.appendChild(pre);
  }

  function renderImage(rec, data, body) {
    const wrapEl = el("div", "imgviewer-wrap");
    const img = el("img");
    if (data && data.src) img.src = /^https?:/.test(data.src) ? data.src : url(asset(data.src));
    img.alt = "";
    wrapEl.appendChild(img);
    body.appendChild(wrapEl);
  }

  /* ── VS Code (Dark+ style: activity bar, tree, tabs, colored syntax) ─ */
  function renderVscode(rec, data, body) {
    rec.el.dir = "ltr"; // IDE mock: English UI, LTR, even in FA mode

    const escHtml = (s) => String(s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");

    /* tokenizers — line based so the gutter never desynchronizes */
    const JSON_RX = /("(?:[^"\\]|\\.)*")(\s*:)?|-?\b\d+(?:\.\d+)?(?:[eE][+-]?\d+)?\b|\b(?:true|false|null)\b|[{}\[\],]/g;
    function hlJSON(line) {
      let out = "", last = 0, m;
      JSON_RX.lastIndex = 0;
      while ((m = JSON_RX.exec(line))) {
        out += escHtml(line.slice(last, m.index));
        if (m[1] !== undefined) {
          out += m[2] !== undefined
            ? `<span class="tk-key">${escHtml(m[1])}</span>${m[2]}`
            : `<span class="tk-str">${escHtml(m[1])}</span>`;
        } else if (/^(true|false|null)$/.test(m[0])) out += `<span class="tk-kw">${m[0]}</span>`;
        else if (/^[-\d]/.test(m[0])) out += `<span class="tk-num">${m[0]}</span>`;
        else out += `<span class="tk-punc">${escHtml(m[0])}</span>`;
        last = m.index + m[0].length;
      }
      return out + escHtml(line.slice(last));
    }

    const JS_RX = /(\/\/[^\n]*)|('(?:[^'\\]|\\.)*'|"(?:[^"\\]|\\.)*"|`(?:[^`\\]|\\.)*`)|\b(const|let|var|function|return|if|else|for|of|in|new|class|extends|import|export|from|await|async|try|catch|throw|typeof|this|true|false|null|undefined)\b|\b(\d+(?:\.\d+)?)\b|([A-Za-z_$][\w$]*)(?=\s*\()/g;
    function hlJS(line) {
      let out = "", last = 0, m;
      JS_RX.lastIndex = 0;
      while ((m = JS_RX.exec(line))) {
        out += escHtml(line.slice(last, m.index));
        if (m[1]) out += `<span class="tk-com">${escHtml(m[1])}</span>`;
        else if (m[2]) out += `<span class="tk-str">${escHtml(m[2])}</span>`;
        else if (m[3]) out += `<span class="tk-kw">${m[3]}</span>`;
        else if (m[4]) out += `<span class="tk-num">${m[4]}</span>`;
        else if (m[5]) out += `<span class="tk-fn">${escHtml(m[5])}</span>`;
        last = m.index + m[0].length;
      }
      return out + escHtml(line.slice(last));
    }

    function hlMD(line) {
      const s = escHtml(line);
      if (/^#{1,6}\s/.test(line)) return `<span class="tk-md-h">${s}</span>`;
      if (/^\s*([-*]|\d+\.)\s/.test(line)) return `<span class="tk-md-li">${s}</span>`;
      return s
        .replace(/(`[^`]+`)/g, '<span class="tk-str">$1</span>')
        .replace(/(\*\*[^*]+\*\*)/g, '<span class="tk-md-b">$1</span>');
    }
    const LANGS = { json: hlJSON, js: hlJS, md: hlMD };

    /* virtual file system shown in the editor */
    const readme = [
      "# README",
      "",
      "This desktop **is** the portfolio — every window is a real page.",
      "",
      "## Files",
      "- `src/*.json` — live content served from MySQL",
      "- `welcome.js` — a tiny tour script",
      "",
      "> Edit everything from the admin panel.",
    ].join("\n");
    const welcomeJs = [
      "// welcome.js — a tiny tour of this desktop",
      "const owner = {",
      '  name: SITE.profile.name,',
      '  role: "Full-stack & Mobile Developer",',
      "  apps: 14,",
      "  coffee: Infinity,",
      "};",
      "",
      "function greet(visitor) {",
      "  // every window here is a real page of the portfolio",
      '  const tip = "Open Projects from the dock to see my work";',
      "  return `Hi ${visitor}! ${tip}.`;",
      "}",
      "",
      "export default greet;",
    ].join("\n");
    const files = {
      "src/profile.json":    { lang: "json", content: () => JSON.stringify({ profile: SITE.profile, socials: SITE.socials }, null, 2) },
      "src/skills.json":     { lang: "json", content: () => JSON.stringify(SITE.skills, null, 2) },
      "src/experience.json": { lang: "json", content: () => JSON.stringify(SITE.experience, null, 2) },
      "src/projects.json":   { lang: "json", content: () => JSON.stringify(SITE.projects.map((p) => ({ slug: p.slug, title: p.title, tags: p.tags, year: p.year, featured: p.featured })), null, 2) },
      "src/posts.json":      { lang: "json", content: () => JSON.stringify(SITE.posts.map((p) => ({ slug: p.slug, title: p.title, date: p.date })), null, 2) },
      "assets/welcome.js":   { lang: "js", content: () => welcomeJs },
      "README.md":           { lang: "md", content: () => readme },
    };
    const TREE = [
      { name: "src", kind: "folder", children: ["src/profile.json", "src/skills.json", "src/experience.json", "src/projects.json", "src/posts.json"] },
      { name: "assets", kind: "folder", children: ["assets/welcome.js"] },
      { name: "README.md", kind: "file", path: "README.md" },
    ];

    const pretty = {};
    Object.keys(files).forEach((k) => { pretty[k] = files[k].content(); });

    body.innerHTML = `
      <div class="vscode">
        <div class="vs-activity">
          <button class="vs-act active" title="Explorer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5h6l2 2h8v12H4z"/></svg></button>
          <button class="vs-act" title="Search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10.5" cy="10.5" r="6"/><path d="M15.5 15.5 20 20"/></svg></button>
          <button class="vs-act" title="Source Control"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="7" cy="6" r="2.4"/><circle cx="7" cy="18" r="2.4"/><circle cx="17" cy="10" r="2.4"/><path d="M7 8.4v7.2M9.3 6.7 14.8 9"/></svg></button>
          <button class="vs-act" title="Run and Debug"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 5v14l11-7z"/></svg></button>
          <button class="vs-act" title="Extensions"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><path d="M16.5 13v7M13 16.5h7"/></svg></button>
          <span class="vs-act-flex"></span>
          <button class="vs-act" title="Settings"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M12 4v2.5M12 17.5V20M4 12h2.5M17.5 12H20M6.3 6.3l1.8 1.8M15.9 15.9l1.8 1.8M17.7 6.3l-1.8 1.8M8.1 15.9l-1.8 1.8"/></svg></button>
        </div>
        <aside class="vs-side">
          <div class="vs-side-title">EXPLORER</div>
          <div class="vs-ws">PORTFOLIO</div>
          <div class="vs-tree"></div>
        </aside>
        <div class="vs-main">
          <div class="vs-tabs"></div>
          <div class="vs-bc"><span class="vs-bc-path"></span></div>
          <div class="vs-editor win-scroll"></div>
          <div class="vs-status">
            <span class="vs-st-l"><svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2"><circle cx="7" cy="6" r="2.4"/><circle cx="7" cy="18" r="2.4"/><circle cx="17" cy="10" r="2.4"/><path d="M7 8.4v7.2M9.3 6.7 14.8 9"/></svg> main*</span>
            <span class="vs-st-r">Ln 1, Col 1&nbsp;&nbsp;Spaces: 2&nbsp;&nbsp;UTF-8&nbsp;&nbsp;<span class="vs-st-lang">JSON</span></span>
          </div>
        </div>
      </div>`;

    const treeEl = $(".vs-tree", body);
    const tabsEl = $(".vs-tabs", body);
    const bcEl = $(".vs-bc-path", body);
    const editorEl = $(".vs-editor", body);
    const langEl = $(".vs-st-lang", body);
    let openTabs = ["src/profile.json"];
    let active = "src/profile.json";
    const expanded = { "src": true, "assets": true };

    const fileGlyph = (path) => {
      const lang = files[path] && files[path].lang;
      if (lang === "json") return '<span class="vs-fic vs-fic-json">{ }</span>';
      if (lang === "js") return '<span class="vs-fic vs-fic-js">JS</span>';
      return '<span class="vs-fic vs-fic-md">M↓</span>';
    };

    function drawTree() {
      treeEl.innerHTML = "";
      TREE.forEach((node) => {
        if (node.kind === "folder") {
          const row = el("div", "vs-trow vs-tfolder" + (expanded[node.name] ? " open" : ""));
          row.innerHTML = `<svg class="vs-chv" viewBox="0 0 16 16" width="14" height="14" fill="currentColor"><path d="M6 4l4 4-4 4"/></svg><span>${escHtml(node.name)}</span>`;
          row.addEventListener("click", () => { expanded[node.name] = !expanded[node.name]; drawTree(); });
          treeEl.appendChild(row);
          if (expanded[node.name]) {
            node.children.forEach((p) => {
              const f = el("div", "vs-trow vs-tfile" + (p === active ? " active" : ""));
              f.innerHTML = `${fileGlyph(p)}<span>${escHtml(p.split("/").pop())}</span>`;
              f.addEventListener("click", () => openFile(p));
              treeEl.appendChild(f);
            });
          }
        } else {
          const f = el("div", "vs-trow vs-tfile" + (node.path === active ? " active" : ""));
          f.innerHTML = `${fileGlyph(node.path)}<span>${escHtml(node.name)}</span>`;
          f.addEventListener("click", () => openFile(node.path));
          treeEl.appendChild(f);
        }
      });
    }

    function drawTabs() {
      tabsEl.innerHTML = "";
      openTabs.forEach((p) => {
        const tb = el("div", "vs-tab" + (p === active ? " active" : ""));
        tb.innerHTML = `${fileGlyph(p)}<span>${escHtml(p.split("/").pop())}</span><span class="vs-tab-x" title="Close">×</span>`;
        tb.addEventListener("click", (e) => {
          if (e.target.classList.contains("vs-tab-x")) {
            openTabs = openTabs.filter((x) => x !== p);
            if (active === p && openTabs.length) active = openTabs[openTabs.length - 1];
            drawTabs(); drawEditor(); drawTree();
            return;
          }
          active = p; drawTabs(); drawEditor(); drawTree();
        });
        tabsEl.appendChild(tb);
      });
    }

    function drawEditor() {
      const f = files[active];
      const lang = f ? f.lang : "json";
      const src = pretty[active] || "";
      const hl = LANGS[lang] || escHtml;
      editorEl.innerHTML = src.split("\n").map((line, i) =>
        `<div class="vs-cl"><span class="vs-ln">${i + 1}</span><span class="vs-code">${hl(line) || "&#8203;"}</span></div>`
      ).join("");
      bcEl.textContent = "portfolio  ›  " + active.split("/").join("  ›  ");
      langEl.textContent = lang === "json" ? "JSON" : lang === "js" ? "JavaScript" : "Markdown";
      editorEl.scrollTop = 0;
    }

    function openFile(p) {
      if (!openTabs.includes(p)) openTabs.push(p);
      active = p;
      drawTabs(); drawEditor(); drawTree();
    }

    // decorative activity-bar buttons
    $$(".vs-act", body).forEach((b) => b.addEventListener("click", () => {
      $$(".vs-act", body).forEach((x) => x.classList.remove("active"));
      b.classList.add("active");
    }));

    drawTree();
    drawTabs();
    drawEditor();
  }

  /* ── Registry ─────────────────────────────────────────────────────── */
  window.AppRender = {
    finder: renderFinder,
    safari: renderSafari,
    notes: renderNotes,
    blog: renderBlog,
    photos: renderPhotos,
    music: renderMusic,
    contact: renderContact,
    mail: renderMail,
    resume: renderResume,
    settings: renderSettings,
    txtfile: renderText,
    imgfile: renderImage,
    vscode: renderVscode,
    terminal: (rec, data, body) => window.Terminal && window.Terminal(rec, data, body),
  };
})();
