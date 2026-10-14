/* MY SHANYRAQ — шапкадағы кіру батырмасы және кіру терезесі */
(() => {
  const header = document.querySelector('.header-inner');
  if (!header || !header.querySelector('.main-nav')) return;

  const ICON =
    '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" ' +
    'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
    '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>';

  // ---- Батырма ----
  const btn = document.createElement('button');
  btn.type = 'button';
  btn.className = 'btn btn-outline btn-small my-shanyraq-btn';
  btn.setAttribute('aria-haspopup', 'dialog');
  btn.setAttribute('aria-label', 'MY SHANYRAQ');
  btn.innerHTML = ICON + '<span class="my-shanyraq-text">MY SHANYRAQ</span>';
  const burger = header.querySelector('.nav-toggle-label');
  header.insertBefore(btn, burger || null);

  // ---- Себет ----
  const CART_ICON =
    '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" ' +
    'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
    '<path d="M3 4h2.5l2 11h10l2-8H7"/><circle cx="9.5" cy="19.5" r="1.3"/><circle cx="16.5" cy="19.5" r="1.3"/></svg>';
  const cart = document.createElement('a');
  cart.href = 'cart.php';
  cart.className = 'btn btn-outline btn-small cart-link';
  cart.setAttribute('aria-label', 'Себет');
  cart.innerHTML = CART_ICON + '<span class="cart-badge" hidden>0</span>';
  header.insertBefore(cart, btn);
  const badge = cart.querySelector('.cart-badge');

  // ---- Терезе ----
  const dlg = document.createElement('dialog');
  dlg.className = 'account-dialog';
  dlg.setAttribute('aria-labelledby', 'account-dialog-title');
  dlg.innerHTML =
    '<form method="post" action="login.php" class="account-form" novalidate>' +
      '<button type="button" class="account-close" aria-label="Жабу">&times;</button>' +
      '<p class="account-brand">MY SHANYRAQ</p>' +
      '<h2 id="account-dialog-title">Аккаунтқа кіру</h2>' +
      '<ul class="form-errors account-errors" hidden></ul>' +
      '<input type="hidden" name="redirect" value="my-books.php">' +
      '<label class="field"><span>Телефон нөмірі</span>' +
        '<input type="tel" name="phone" required autocomplete="tel" inputmode="tel" placeholder="+7 7__ ___ __ __"></label>' +
      '<label class="field"><span>Құпия сөз</span>' +
        '<input type="password" name="password" required autocomplete="current-password"></label>' +
      '<button type="submit" class="btn btn-brass">Кіру</button>' +
      '<p class="form-note">Аккаунтыңыз жоқ па? <a href="index.html#join">Тіркеліңіз</a>.</p>' +
    '</form>';
  document.body.appendChild(dlg);

  const form = dlg.querySelector('form');
  const errBox = dlg.querySelector('.account-errors');
  const submit = form.querySelector('button[type="submit"]');

  const showErrors = (list) => {
    errBox.innerHTML = '';
    list.forEach((msg) => {
      const li = document.createElement('li');
      li.textContent = msg;
      errBox.appendChild(li);
    });
    errBox.hidden = list.length === 0;
  };

  let loggedIn = false;

  const openDialog = () => {
    if (loggedIn) { window.location.href = 'my-books.php'; return; }
    showErrors([]);
    form.elements.redirect.value = document.body.dataset.loginRedirect || 'my-books.php';
    if (typeof dlg.showModal === 'function') {
      dlg.showModal();
      form.elements.phone.focus();
    } else {
      window.location.href = 'login.php';   // ескі браузерлер үшін
    }
  };
  btn.addEventListener('click', openDialog);
  document.querySelectorAll('[data-open-login]').forEach((el) => el.addEventListener('click', openDialog));

  dlg.querySelector('.account-close').addEventListener('click', () => dlg.close());
  dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });  // фонға басу

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!form.elements.phone.value.trim() || !form.elements.password.value) {
      showErrors(['Телефон нөмірі мен құпия сөзді толтырыңыз.']);
      return;
    }
    submit.disabled = true;
    try {
      const res = await fetch('login.php', {
        method: 'POST',
        body: new FormData(form),
        headers: { 'X-Requested-With': 'fetch' },
        credentials: 'same-origin',
      });
      const data = await res.json();
      if (data.ok) {
        window.location.href = data.redirect || 'my-books.php';
        return;
      }
      showErrors(data.errors || ['Қате шықты. Қайталап көріңіз.']);
    } catch (err) {
      showErrors(['Қате шықты. Қайталап көріңіз.']);
    } finally {
      submit.disabled = false;
    }
  });

  // Егер қолданушы бұрын кірген болса — батырма тікелей кабинетке апарады.
  if (window.location.protocol !== 'file:') {
    fetch('auth-status.php', { credentials: 'same-origin' })
      .then((r) => r.json())
      .then((d) => {
        if (d && d.loggedIn) {
          loggedIn = true;
          btn.removeAttribute('aria-haspopup');
          fetch('cart-count.php', { credentials: 'same-origin' })
            .then((r) => r.json())
            .then((c) => { if (c && c.count > 0) { badge.textContent = c.count; badge.hidden = false; } })
            .catch(() => {});
        }
      })
      .catch(() => {});
  }
})();
