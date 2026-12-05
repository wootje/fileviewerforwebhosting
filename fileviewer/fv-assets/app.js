(() => {
  'use strict';
  const status = document.getElementById('copy-status');
  const timers = new WeakMap();
  function legacyCopy(value) {
    const active = document.activeElement;
    const field = document.createElement('textarea');
    field.className = 'clipboard-buffer';
    field.value = value;
    field.readOnly = true;
    field.tabIndex = -1;
    document.body.append(field);
    try {
      field.focus({preventScroll: true});
      field.select();
      return document.execCommand('copy');
    } catch { return false; }
    finally { field.remove(); if (active instanceof HTMLElement) active.focus({preventScroll: true}); }
  }
  async function copy(value) {
    try {
      if (window.isSecureContext && navigator.clipboard) {
        await navigator.clipboard.writeText(value);
        return true;
      }
    } catch { /* Try the local fallback if permission was denied. */ }
    return legacyCopy(value);
  }
  function feedback(btn, ok) {
    const originalTitle = btn.dataset.originalTitle || btn.title;
    btn.dataset.originalTitle = originalTitle;
    clearTimeout(timers.get(btn));
    btn.classList.toggle('copied', ok);
    btn.classList.toggle('failed', !ok);
    btn.title = ok ? status.dataset.copied : status.dataset.manualCopy;
    status.textContent = ok ? status.dataset.success : status.dataset.failure;
    timers.set(btn, setTimeout(() => {
      btn.classList.remove('copied', 'failed');
      btn.title = originalTitle;
      status.textContent = '';
    }, 1800));
  }
  document.addEventListener('click', async event => {
    const btn = event.target.closest('.copy-btn');
    if (!btn || btn.disabled) return;
    const link = new URL(btn.dataset.copyUrl, document.baseURI);
    if (link.origin !== location.origin) return;
    btn.disabled = true;
    try {
      const ok = await copy(link.href);
      feedback(btn, ok);
      if (!ok) window.prompt(status.dataset.prompt, link.href);
    } finally { btn.disabled = false; }
  });
  document.querySelectorAll('.copy-btn').forEach(btn => { btn.hidden = false; });
})();
