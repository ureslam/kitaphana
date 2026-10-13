/* Оқу бөлімі: әріп өлшемі, тема, бөлімдер, прогресс, соңғы орын */
(() => {
  const shell = document.querySelector('.reader-shell');
  if (!shell) return;
  const id = shell.dataset.book;
  const text = document.getElementById('reader-text');
  const bar = shell.querySelector('.reader-progress span');
  const store = {
    get(k) { try { return localStorage.getItem('shanyraq:reader:' + k); } catch (e) { return null; } },
    set(k, v) { try { localStorage.setItem('shanyraq:reader:' + k, v); } catch (e) {} },
  };

  // Тема
  const setTheme = (t) => {
    shell.dataset.theme = t;
    store.set('theme', t);
    shell.querySelectorAll('[data-theme-set]').forEach((b) => b.classList.toggle('is-active', b.dataset.themeSet === t));
  };
  setTheme(store.get('theme') || 'paper');
  shell.querySelectorAll('[data-theme-set]').forEach((b) => b.addEventListener('click', () => setTheme(b.dataset.themeSet)));

  // Әріп өлшемі
  let size = parseInt(store.get('size') || '20', 10);
  const applySize = () => { text.style.setProperty('--reader-fs', size + 'px'); store.set('size', String(size)); };
  applySize();
  shell.querySelectorAll('[data-size]').forEach((b) => b.addEventListener('click', () => {
    size = Math.min(30, Math.max(15, size + parseInt(b.dataset.size, 10) * 2));
    applySize();
  }));

  // Бөлімдер
  const toc = document.getElementById('reader-toc');
  if (toc) toc.addEventListener('change', () => {
    const el = toc.value && document.getElementById(toc.value);
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });

  // Прогресс және соңғы орын
  let ticking = false;
  const update = () => {
    const r = text.getBoundingClientRect();
    const total = Math.max(1, r.height - window.innerHeight * 0.4);
    const done = Math.min(Math.max(window.innerHeight * 0.2 - r.top, 0), total);
    const pct = Math.round((done / total) * 100);
    bar.style.width = pct + '%';
    if (pct > 2) store.set('pos:' + id, String(pct));
    ticking = false;
  };
  window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  update();

  const saved = parseFloat(store.get('pos:' + id) || '0');
  const resume = document.getElementById('reader-resume');
  if (resume && saved > 5 && saved < 98) {
    resume.hidden = false;
    resume.title = saved + '%';
    resume.addEventListener('click', () => {
      const y = window.scrollY + text.getBoundingClientRect().top + (text.offsetHeight * saved) / 100 - 140;
      window.scrollTo({ top: y, behavior: 'smooth' });
      resume.hidden = true;
    });
  }
})();
