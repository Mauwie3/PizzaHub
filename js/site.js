(() => {
  const menu = document.querySelector('.main-nav');
  const toggle = document.querySelector('.mobile-toggle');
  function closeMenu() {
    menu?.classList.remove('open');
    toggle?.setAttribute('aria-expanded', 'false');
    toggle?.setAttribute('aria-label', 'Open navigation');
  }
  toggle?.addEventListener('click', () => {
    const open = menu.classList.toggle('open');
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
  });
  document.addEventListener('keydown', event => { if (event.key === 'Escape') { closeMenu(); } });
  document.addEventListener('click', event => { if (!event.target.closest('.site-header')) closeMenu(); });
  menu?.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
  document.querySelectorAll('.flash-close').forEach(button => button.addEventListener('click', () => button.closest('.flash-wrap').remove()));
  document.querySelectorAll('[data-password]').forEach(button => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.password);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Hide' : 'Show';
    button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  }));
  document.querySelectorAll('form[data-submit-lock]').forEach(form => form.addEventListener('submit', event => {
    if (form.dataset.busy) { event.preventDefault(); return; }
    form.dataset.busy = 'true';
    form.querySelectorAll('button[type="submit"]').forEach(button => { button.disabled = true; button.dataset.originalText = button.textContent; button.textContent = 'Please wait…'; });
  }));
  window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submit-lock]').forEach(form => {
      delete form.dataset.busy;
      form.querySelectorAll('button[type="submit"]').forEach(button => { button.disabled = false; if (button.dataset.originalText) button.textContent = button.dataset.originalText; });
    });
  });
})();
