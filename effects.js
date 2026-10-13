/* Сайттың көрінісін жандандыру: жылжыту анимациялары, санақ, тақырып көлеңкесі */
(() => {
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Жоғарғы прогресс сызығы + тақырып көлеңкесі + "жоғары" батырмасы
  const progress = document.createElement('div');
  progress.className = 'scroll-progress';
  document.body.appendChild(progress);

  const toTop = document.createElement('button');
  toTop.type = 'button';
  toTop.className = 'to-top';
  toTop.setAttribute('aria-label', 'Жоғарыға');
  toTop.innerHTML = '&uarr;';
  toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }));
  document.body.appendChild(toTop);

  const header = document.querySelector('.site-header');
  const onScroll = () => {
    const h = document.documentElement;
    const max = h.scrollHeight - h.clientHeight;
    progress.style.transform = 'scaleX(' + (max > 0 ? h.scrollTop / max : 0) + ')';
    if (header) header.classList.toggle('is-scrolled', h.scrollTop > 8);
    toTop.classList.toggle('is-visible', h.scrollTop > 600);
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  if (reduce || !('IntersectionObserver' in window)) return;

  // Элементтер көрінгенде жайлап шығады
  const targets = document.querySelectorAll(
    '.section-inner > h2, .section-lead, .about-text, .about-cards > *, .drawer-card, .book-card, ' +
    '.service-list > *, .hours-card, .contact-card, .book-table-wrap, .reader-locked, .reader-info, .stat'
  );
  const io = new IntersectionObserver((entries) => {
    entries.forEach((en) => {
      if (en.isIntersecting) {
        const el = en.target;
        el.classList.add('is-visible');
        io.unobserve(el);
        setTimeout(() => { el.classList.remove('reveal', 'is-visible'); el.style.transitionDelay = ''; }, 1100);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  targets.forEach((el, i) => {
    el.classList.add('reveal');
    el.style.transitionDelay = Math.min((i % 4) * 70, 210) + 'ms';
    io.observe(el);
  });

  // Статистика сандары санап шығады
  document.querySelectorAll('.stat-num').forEach((el) => {
    const raw = el.textContent.trim();
    const digits = raw.replace(/\D/g, '');
    if (!digits) return;
    const target = parseInt(digits, 10);
    const suffix = raw.replace(/[\d\s]/g, '');
    const spaced = /\s/.test(raw);
    const fmt = (n) => (spaced ? n.toLocaleString('ru-RU').replace(/\u00a0/g, ' ') : String(n)) + suffix;
    const watcher = new IntersectionObserver((entries) => {
      if (!entries[0].isIntersecting) return;
      watcher.disconnect();
      const start = performance.now(), dur = 1400;
      const tick = (t) => {
        const p = Math.min((t - start) / dur, 1);
        el.textContent = fmt(Math.round(target * (1 - Math.pow(1 - p, 3))));
        if (p < 1) requestAnimationFrame(tick); else el.textContent = raw;
      };
      requestAnimationFrame(tick);
    }, { threshold: 0.6 });
    watcher.observe(el);
  });
})();
