/* ============================================================================
   macportfo — terminal.js
   An interactive mini-shell: help, whoami, about, skills, projects, contact…
============================================================================ */
(function () {
  "use strict";

  const { SITE, t, esc, url } = window;

  window.Terminal = function Terminal(rec, data, body) {
    // The terminal is always English & LTR — even when the site language is FA.
    rec.el.dir = "ltr";
    body.classList.add("column");
    body.innerHTML = "";
    const term = document.createElement("div");
    term.className = "terminal";
    body.appendChild(term);

    const print = (html, cls = "") => {
      const line = document.createElement("div");
      line.className = "t-line " + cls;
      line.innerHTML = html;
      term.appendChild(line);
      term.scrollTop = term.scrollHeight;
    };
    const printText = (s, cls) => print(esc(s), cls);

    const inputRow = document.createElement("div");
    inputRow.className = "t-line terminal-input-row";
    inputRow.innerHTML = `<span class="t-prompt">visitor@desktop:~$</span><input class="terminal-input" autocomplete="off" spellcheck="false" autocapitalize="off">`;
    body.appendChild(inputRow);
    const input = $(".terminal-input", inputRow);

    // Robust banner: no figlet art — it renders identically in every font/OS.
    print(`<span class="t-ok">▟█▙</span> <span class="t-accent">macportfo-sh 1.2</span> <span class="t-muted">— interactive desktop shell</span>`);
    printText("Interactive terminal — type «help» to see commands.", "t-muted");
    print("&nbsp;");

    const commands = {
      help() {
        printText("Available commands:");
        [
          ["help", "— this list"],
          ["whoami", "— profile summary"],
          ["about", "— long bio"],
          ["skills", "— categories & items"],
          ["projects", "— list projects"],
          ["project <slug>", "— project detail"],
          ["posts", "— blog posts"],
          ["contact", "— how to reach me"],
          ["social", "— social links"],
          ["resume", "— resume link"],
          ["date", "— current date/time"],
          ["lang", "fa|en — switch language"],
          ["theme", "dark|light — switch theme"],
          ["ls", "— list files"],
          ["cat <file>", "— read a file"],
          ["echo <text>", "— print text"],
          ["clear", "— clear screen"],
          ["neofetch", "— system info (fun)"],
        ].forEach(([c, d]) => print(`  <span class="t-accent">${esc(c.padEnd(18, " "))}</span><span class="t-muted">${esc(d)}</span>`));
      },
      whoami() {
        const P = SITE.profile;
        printText(`${P.name} — ${P.role}`);
        printText(P.headline, "t-muted");
        printText(P.location, "t-muted");
        printText(P.availability, "t-ok");
      },
      about() {
        SITE.profile.summary.forEach((p) => printText(p));
        if (SITE.profile.motto) printText("“" + SITE.profile.motto + "”", "t-accent");
      },
      skills() {
        SITE.skills.forEach((c) => {
          print(`<span class="t-ok">${esc(c.category)}</span> <span class="t-muted">(${esc(c.items.join(", "))})</span>`);
        });
      },
      projects() {
        if (!SITE.projects.length) { printText("No projects yet.", "t-muted"); return; }
        SITE.projects.forEach((p, i) => {
          print(`  [<span class="t-muted">${i + 1}</span>] <span class="t-accent">${esc(p.slug.padEnd(24, " "))}</span> ${esc(p.title)} <span class="t-muted">(${esc(p.year || "")})</span>`);
        });
        printText("open one: project <slug>", "t-muted");
      },
      project(arg) {
        const p = SITE.projects.find((x) => x.slug === arg);
        if (!p) { printText("No such project: " + arg, "t-err"); return; }
        printText(p.title, "t-ok");
        printText(p.summary, "t-muted");
        if (p.tags.length) printText("tags: " + p.tags.join(", "));
        if (p.liveUrl) print(`  <span class="t-accent">${esc(p.liveUrl)}</span>`);
        if (p.repoUrl) print(`  <span class="t-accent">${esc(p.repoUrl)}</span>`);
        printText("…opening in Safari", "t-muted");
        setTimeout(() => window.Win.open("safari", { project: p.slug }), 600);
      },
      posts() {
        if (!SITE.posts.length) { printText("No posts yet.", "t-muted"); return; }
        SITE.posts.forEach((p) => print(`  <span class="t-accent">${esc(p.slug.padEnd(22, " "))}</span> ${esc(p.title)}`));
      },
      contact() {
        const P = SITE.profile;
        printText("email: " + P.email, "t-ok");
        if (P.phone) printText("phone: " + P.phone);
        if (P.website) printText("web:   " + P.website);
      },
      social() {
        SITE.socials.forEach((s) => print(`  <span class="t-ok">${esc(s.label.padEnd(10, " "))}</span> <span class="t-accent">${esc(s.href)}</span>`));
      },
      resume() {
        const u = SITE.profile.resumeUrl;
        if (!u) { printText("No resume uploaded yet.", "t-warn"); return; }
        const abs = url(u);
        print(`<span class="t-accent">${esc(abs)}</span>`);
        printText("opening…", "t-muted");
        setTimeout(() => window.open(abs, "_blank"), 500);
      },
      date() { printText(new Date().toLocaleString("en-US")); },
      lang(arg) {
        if (arg === SITE.lang) { printText("already " + arg); return; }
        if (arg === "fa" || arg === "en") {
          printText("switching to " + arg + " …", "t-muted");
          setTimeout(() => { const u2 = new URL(location.href); u2.searchParams.set("lang", arg); location.href = u2.toString(); }, 400);
        } else printText("usage: lang fa|en", "t-warn");
      },
      theme(arg) {
        if (arg === "dark" || arg === "light") { window.Theme.set(arg); printText("theme → " + arg, "t-ok"); }
        else printText("usage: theme dark|light", "t-warn");
      },
      ls() {
        printText(SITE.projects.map((p) => p.slug + "/").join("  "));
        printText("about-me.txt  resume.pdf", "t-muted");
      },
      cat(arg) {
        if (arg === "about-me.txt") { SITE.profile.summary.forEach((p) => printText(p)); return; }
        if (arg === "resume.pdf") { printText("binary file — use «resume» to open", "t-muted"); return; }
        const p = SITE.projects.find((x) => x.slug === arg.replace(/\/$/, ""));
        if (p) { printText(p.title, "t-ok"); printText(p.summary); return; }
        printText("No such file: " + arg, "t-err");
      },
      echo(...args) { printText(args.join(" ")); },
      clear() { term.innerHTML = ""; },
      neofetch() {
        const P = SITE.profile;
        const logo = [
          "        ,dPYb,",
          "        IP'`Yb",
          "        I8  8I",
          "        I8  8'",
          " ,gggg, I8 dP   ,gggggg,",
          "dP'  'YbI8dP   dP''''8I",
          "Yb,   ,gI8P   ,8'    8I",
          " 'Yggg,'I8,   ,8P     Y8",
          "        I8P    8b      8",
          "        ,8'    Y8      8",
          "        8P     'Yb,_,dP",
          "                  'YbP'",
        ];
        const info = [
          `${P.name}`,
          `${P.role}`,
          "",
          "OS:     macOS (web) · PHP + MySQL",
          "Host:   cPanel shared hosting",
          "Uptime: " + Math.floor(performance.now() / 1000) + "s",
          "Shell:  macportfo-sh 1.0",
          "Theme:  " + (document.documentElement.classList.contains("dark") ? "dark" : "light"),
          "Lang:   " + SITE.lang.toUpperCase(),
        ];
        const lines = Math.max(logo.length, info.length);
        for (let i = 0; i < lines; i++) {
          const l = (logo[i] || "").padEnd(30, " ");
          print(`<span class="ascii-art">${esc(l)}</span>  <span class="t-ok">${esc(info[i] || "")}</span>`);
        }
      },
    };

    const history = [];
    let hIndex = -1;

    async function exec(raw) {
      const cmdline = raw.trim();
      print(`<span class="t-prompt">visitor@desktop:~$</span> <span class="t-cmd">${esc(cmdline)}</span>`);
      if (!cmdline) return;
      history.push(cmdline);
      hIndex = history.length;
      const [cmd, ...args] = cmdline.split(/\s+/);
      const fn = commands[cmd.toLowerCase()];
      if (fn) {
        try { fn(...args); } catch (err) { printText("error: " + err.message, "t-err"); }
      } else {
        printText(`Command not found: ${cmd}. Type «help» for help.`, "t-err");
      }
    }

    input.addEventListener("keydown", (e) => {
      if (e.key === "Enter") {
        const v = input.value;
        input.value = "";
        exec(v);
        input.scrollIntoView({ block: "nearest" });
      } else if (e.key === "ArrowUp") {
        if (hIndex > 0) { hIndex--; input.value = history[hIndex] || ""; }
        e.preventDefault();
      } else if (e.key === "ArrowDown") {
        if (hIndex < history.length) { hIndex++; input.value = history[hIndex] || ""; }
        e.preventDefault();
      }
    });

    term.addEventListener("click", () => input.focus());
    setTimeout(() => input.focus(), 60);
    rec.cleanup = () => {};
  };
})();
