/* macportfo — i18n UI strings (window chrome, menus, apps) */
window.I18N = {
  fa: {
    dir: "rtl",
    menu: {
      about: "درباره من", projects: "پروژه‌ها", blog: "بلاگ", resume: "رزومه", contact: "تماس",
    },
    appleMenu: {
      aboutMac: "درباره این مک", settings: "تنظیمات سیستم…", terminal: "ترمینال",
      sleep: "خواب", restart: "راه‌اندازی مجدد…", lock: "قفل صفحه",
    },
    apps: {
      finder: "فایندر", safari: "پروژه‌ها", notes: "یادداشت‌ها", blog: "بلاگ", music: "موسیقی",
      photos: "عکس‌ها", terminal: "ترمینال", vscode: "VS Code", contact: "مخاطبین", resume: "رزومه",
      settings: "تنظیمات", mail: "ایمیل", github: "GitHub", telegram: "تلگرام", trash: "سطل زباله",
    },
    ccDarkMode: "حالت تیره", ccWallpaper: "تصویر پس‌زمینه",
    unlock: "ورود", lockHint: "هر رمزی را وارد کنید (نمایشی)",
    spotlight: { placeholder: "جستجوی برنامه‌ها و پروژه‌ها", empty: "نتیجه‌ای پیدا نشد", kindApp: "برنامه", kindProject: "پروژه", kindPost: "نوشته" },
    windows: {
      finder: "فایندر", safari: "سافاری", notes: "یادداشت‌ها", blog: "بلاگ", music: "موسیقی",
      photos: "عکس‌ها", terminal: "ترمینال", vscode: "کد", contact: "مخاطبین", resume: "پیش‌نمایش",
      settings: "تنظیمات سیستم", mail: "ایمیل", imgfile: "پیش‌نمایش", txtfile: "TextEdit",
    },
    finder: {
      favorites: "موارد دلخواه", locations: "مکان‌ها", projects: "پروژه‌ها", photos: "عکس‌ها",
      music: "موسیقی", documents: "اسناد", resume: "رزومه.pdf", trash: "سطل زباله",
      home: "خانه", emptyTrash: "سطل خالی است — اینجا فقط خاطرات قدیمی می‌ماند 🙂",
      emptyProjects: "پروژه‌ای یافت نشد", aboutFile: "درباره-من.txt",
      back: "بازگشت", emptyFolder: "این پوشه خالی است.",
    },
    safari: { all: "همه", featured: "ویژه", empty: "پروژه‌ای برای نمایش نیست. از پنل مدیریت اضافه کنید.", viewLive: "مشاهده سایت", viewRepo: "سورس‌کد" },
    notes: {
      about: "درباره من", skills: "مهارت‌ها", experience: "تجربه‌ها", facts: "حقایق جالب",
      focus: "فعلاً روی این‌ها تمرکز دارم", stack: "جعبه‌ابزار", contactQuick: "راه‌های ارتباطی", mottoTitle: "شعار",
    },
    mail: {
      title: "پیام جدید", subtitle: "فرم زیر را پر کنید؛ پیام مستقیم در صندوق ورودی من می‌رسد.",
      name: "نام شما", email: "ایمیل شما", subject: "موضوع", body: "متن پیام",
      send: "ارسال پیام", sending: "در حال ارسال…", sent: "پیام شما با موفقیت ارسال شد!",
      sentSub: "خیلی ممنون که وقت گذاشتید؛ به‌زودی جواب می‌دهم.",
      again: "ارسال پیام دیگر", err: "ارسال نشد. لطفاً دوباره تلاش کنید.",
      fillAll: "همه فیلدها را پر کنید.", badEmail: "ایمیل معتبر نیست.",
      rateLimited: "پیام‌های زیادی فرستاده‌اید؛ لطفاً کمی بعد دوباره تلاش کنید.", tooLong: "متن پیام بیش از حد طولانی است.",
    },
    contacts: {
      call: "تماس", copy: "کپی شد!", email: "ایمیل", phone: "تلفن", website: "وب‌سایت", location: "موقعیت",
    },
    music: { nowPlaying: "در حال پخش", playlist: "فهرست آهنگ‌ها", empty: "آهنگی اضافه نشده است." },
    blog: { empty: "هنوز نوشته‌ای منتشر نشده است.", readingTime: "دقیقه مطالعه", back: "همه نوشته‌ها" },
    photos: { empty: "عکسی اضافه نشده است." },
    resume: { download: "دانلود PDF", openTab: "نمایش در تب جدید", empty: "فایل رزومه هنوز آپلود نشده است. از پنل مدیریت بخش «درباره من» می‌توانید PDF رزومه را بارگذاری کنید.", downloadAnyway: "دانلود" },
    settings: {
      appearance: "ظاهر", theme: "حالت نمایش", themeDark: "تیره", themeLight: "روشن", themeAuto: "خودکار",
      wallpaper: "تصویر پس‌زمینه", language: "زبان", about: "درباره", aboutText: "این یک وب‌سایت پورتفولیو به سبک macOS است که با PHP و MySQL ساخته شده و همه محتوایش از پنل مدیریت کنترل می‌شود.",
      current: "فعلی",
    },
    trash: { title: "سطل زباله" },
    vscode: { explorer: "EXPLORER" },
    toasts: { copied: "کپی شد", themeChanged: "تم عوض شد", wallpaperChanged: "والپایپ عوض شد", langSwitchHint: "برای تغییر زبان دوباره کلیک کنید" },
    terminal: {
      welcome: "ترمینال تعاملی — برای دیدن دستورها «help» را بنویسید.",
      unknown: "دستور پیدا نشد: {cmd}. برای راهنما «help» را بنویسید.",
      help: "دستورهای موجود:",
      path: "بازدیدکننده@دسکتاپ",
    },
    widgets: { hello: "سلام 👋", helloText: "به دسکتاپ من خوش آمدید! از داک یکی از برنامه‌ها را باز کنید یا دکمه ⌘K/جستجو را امتحان کنید.", motto: "شعار من",
      projectsTitle: "پروژه‌های منتخب", projectsEmpty: "هنوز پروژه‌ای منتشر نشده است.",
      postsTitle: "آخرین نوشته‌ها", postsEmpty: "هنوز نوشته‌ای منتشر نشده است.",
      skillsTitle: "مهارت‌ها", skillsEmpty: "مهارتی ثبت نشده است.",
      contactTitle: "ارتباط با من", contactText: "برای همکاری و پروژه‌های جدید در دسترس هستم." },
    desktopIcons: { projects: "پروژه‌ها", readme: "راهنما.txt", resume: "رزومه.pdf" },
    ctx: {
      newWindow: "پنجره جدید", changeWallpaper: "تغییر تصویر پس‌زمینه…", darkMode: "حالت تیره/روشن",
      openTerminal: "باز کردن ترمینال", about: "درباره این مک", cleanUp: "مرتب‌سازی",
    },
    readmeTxt: "به پورتفولیو من خوش آمدید!\n\nاین دسکتاپ یک سایت واقعی است:\n- از داک پایین صفحه، برنامه‌ها را باز کنید\n- دوبار کلیک روی فایل‌ها برای باز کردن\n- برای جستجو، آیکن ذره‌بین در منوبار (یا Ctrl+K)\n- تم و والپایپ را از Settings عوض کنید\n\nهمه محتواها از پنل مدیریت قابل تغییر است.",
    dateLocale: "fa-IR",
  },
  en: {
    dir: "ltr",
    menu: { about: "About", projects: "Projects", blog: "Blog", resume: "Resume", contact: "Contact" },
    appleMenu: { aboutMac: "About This Mac", settings: "System Settings…", terminal: "Terminal", sleep: "Sleep", restart: "Restart…", lock: "Lock Screen" },
    apps: {
      finder: "Finder", safari: "Projects", notes: "Notes", blog: "Blog", music: "Music",
      photos: "Photos", terminal: "Terminal", vscode: "VS Code", contact: "Contacts", resume: "Resume",
      settings: "Settings", mail: "Mail", github: "GitHub", telegram: "Telegram", trash: "Trash",
    },
    ccDarkMode: "Dark Mode", ccWallpaper: "Wallpaper",
    unlock: "Unlock", lockHint: "Type anything (demo)",
    spotlight: { placeholder: "Search apps & projects", empty: "No results", kindApp: "App", kindProject: "Project", kindPost: "Post" },
    windows: {
      finder: "Finder", safari: "Safari", notes: "Notes", blog: "Blog", music: "Music",
      photos: "Photos", terminal: "Terminal", vscode: "Code", contact: "Contacts", resume: "Preview",
      settings: "System Settings", mail: "Mail", imgfile: "Preview", txtfile: "TextEdit",
    },
    finder: {
      favorites: "Favorites", locations: "Locations", projects: "Projects", photos: "Photos",
      music: "Music", documents: "Documents", resume: "Resume.pdf", trash: "Trash",
      home: "Home", emptyTrash: "Trash is empty — only old memories live here 🙂",
      emptyProjects: "No projects found", aboutFile: "about-me.txt",
      back: "Back", emptyFolder: "This folder is empty.",
    },
    safari: { all: "All", featured: "Featured", empty: "No projects yet. Add some from the admin panel.", viewLive: "Visit site", viewRepo: "Source code" },
    notes: {
      about: "About me", skills: "Skills", experience: "Experience", facts: "Fun facts",
      focus: "Currently focused on", stack: "Toolbox", contactQuick: "Get in touch", mottoTitle: "Motto",
    },
    mail: {
      title: "New message", subtitle: "Fill the form below; the message lands straight in my inbox panel.",
      name: "Your name", email: "Your email", subject: "Subject", body: "Message",
      send: "Send message", sending: "Sending…", sent: "Your message was sent!",
      sentSub: "Thanks for taking the time — I'll reply soon.",
      again: "Send another", err: "Sending failed. Please try again.",
      fillAll: "Please fill in all fields.", badEmail: "The email address is not valid.",
      rateLimited: "You have already sent several messages — please try again a bit later.", tooLong: "The message is too long.",
    },
    contacts: { call: "Call", copy: "Copied!", email: "Email", phone: "Phone", website: "Website", location: "Location" },
    music: { nowPlaying: "Now playing", playlist: "Playlist", empty: "No tracks added yet." },
    blog: { empty: "No posts published yet.", readingTime: "min read", back: "All posts" },
    photos: { empty: "No photos added yet." },
    resume: { download: "Download PDF", openTab: "Open in new tab", empty: "No resume uploaded yet. You can upload a PDF from the admin panel (About me section).", downloadAnyway: "Download" },
    settings: {
      appearance: "Appearance", theme: "Appearance mode", themeDark: "Dark", themeLight: "Light", themeAuto: "Auto",
      wallpaper: "Wallpaper", language: "Language", about: "About", aboutText: "This is a macOS-style portfolio website built with PHP and MySQL; all content is managed from the admin panel.",
      current: "Current",
    },
    trash: { title: "Trash" },
    vscode: { explorer: "EXPLORER" },
    toasts: { copied: "Copied", themeChanged: "Theme changed", wallpaperChanged: "Wallpaper changed", langSwitchHint: "Click again to switch language" },
    terminal: {
      welcome: "Interactive terminal — type «help» to see commands.",
      unknown: "Command not found: {cmd}. Type «help» for help.",
      help: "Available commands:",
      path: "visitor@desktop",
    },
    widgets: { hello: "Hi there 👋", helloText: "Welcome to my desktop! Open an app from the dock or try search (Ctrl+K).", motto: "My motto",
      projectsTitle: "Featured projects", projectsEmpty: "No projects published yet.",
      postsTitle: "Latest posts", postsEmpty: "No posts published yet.",
      skillsTitle: "Skills", skillsEmpty: "No skills recorded yet.",
      contactTitle: "Get in touch", contactText: "Available for new projects and collaborations." },
    desktopIcons: { projects: "Projects", readme: "Readme.txt", resume: "Resume.pdf" },
    ctx: {
      newWindow: "New window", changeWallpaper: "Change wallpaper…", darkMode: "Toggle dark mode",
      openTerminal: "Open Terminal", about: "About This Mac", cleanUp: "Clean up",
    },
    readmeTxt: "Welcome to my portfolio!\n\nThis desktop is a real website:\n- Open apps from the dock below\n- Double-click files to open them\n- Press the search icon in the menu bar (or Ctrl+K)\n- Change theme & wallpaper in Settings\n\nAll content is editable from the admin panel.",
    dateLocale: "en-US",
  },
};

window.t = function t(key) {
  const lang = window.OS_LANG || "fa";
  const parts = key.split(".");
  let node = window.I18N[lang];
  for (const p of parts) {
    if (node == null) break;
    node = node[p];
  }
  if (node == null) {
    node = window.I18N.fa;
    for (const p of parts) { if (node == null) break; node = node[p]; }
  }
  if (node == null) return key;
  return node; // may be a string or a nested object
};
