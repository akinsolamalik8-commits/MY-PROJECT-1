/* UI toolkit: toasts, modals, confirm dialogs, forms, pagination, progress bar. */
import { html, esc, icon, raw } from './util.js';

// ------------------------------------------------------------------ toasts
export function toast(message, type = 'ok', ms = 4200) {
  let host = document.querySelector('.toast-host');
  if (!host) { host = document.createElement('div'); host.className = 'toast-host'; host.setAttribute('role', 'status'); host.setAttribute('aria-live', 'polite'); document.body.append(host); }
  const el = document.createElement('div');
  el.className = `toast ${type === 'ok' ? '' : type}`;
  el.innerHTML = `${icon(type === 'ok' ? 'checkCircle' : type === 'warn' ? 'alert' : 'xCircle')}<span>${esc(message)}</span>`;
  host.append(el);
  setTimeout(() => el.remove(), ms);
}

// ------------------------------------------------------------------ progress bar
let busy = 0;
export function progress(on) {
  let bar = document.querySelector('.progress-bar');
  if (!bar) { bar = document.createElement('div'); bar.className = 'progress-bar'; document.body.append(bar); }
  busy = Math.max(0, busy + (on ? 1 : -1)); bar.classList.toggle('on', busy > 0);
}

// ------------------------------------------------------------------ modal
export function modal({ title, body, footer = '', wide = false, onMount, dismissible = true }) {
  const dlg = document.createElement('dialog');
  dlg.className = `modal ${wide ? 'wide' : ''}`;
  dlg.innerHTML = `<div class="modal-head"><h2>${esc(title)}</h2>${dismissible ? `<button class="btn btn-ghost btn-icon btn-sm" data-close aria-label="Close">${icon('x')}</button>` : ''}</div>
    <div class="modal-body">${body}</div>${footer ? `<div class="modal-foot">${footer}</div>` : ''}`;
  document.body.append(dlg);
  let resolve; const closed = new Promise((r) => { resolve = r; });
  let value = null;
  const close = (v = null) => { value = v; if (dlg.open) dlg.close(); };
  dlg.addEventListener('close', () => { dlg.remove(); resolve(value); });
  dlg.addEventListener('cancel', (e) => { if (!dismissible) e.preventDefault(); });
  dlg.addEventListener('click', (e) => { if (dismissible && e.target === dlg) close(null); if (e.target.closest('[data-close]')) close(null); });
  dlg.showModal();
  if (onMount) onMount(dlg, close);
  return { el: dlg, close, closed };
}

/** Confirmation dialog. With `field` it also asks for a written reason. Resolves to the reason (or true) / null. */
export function confirmDialog({ title, message, confirmText = 'Confirm', tone = 'primary', field = null }) {
  const id = `cf${Math.random().toString(36).slice(2, 7)}`;
  const body = html`<p>${message}</p>${field ? html`<div class="field" style="margin-top:.8rem"><label for="${id}">${field.label}</label>
      ${field.options ? html`<select id="${id}">${field.options.map((o) => html`<option value="${o[0]}">${o[1]}</option>`)}</select>` : html`<textarea id="${id}" placeholder="${field.placeholder || ''}" rows="3"></textarea>`}
      <div class="field-error" data-err></div></div>` : ''}`;
  const footer = html`<button class="btn" data-close>Cancel</button><button class="btn btn-${tone}" data-ok>${confirmText}</button>`;
  return new Promise((resolve) => {
    const m = modal({
      title, body: String(body), footer: String(footer),
      onMount(dlg, close) {
        dlg.querySelector('[data-ok]').addEventListener('click', () => {
          if (!field) return close(true);
          const input = dlg.querySelector(`#${id}`), v = input.value.trim();
          if (field.minLength && v.length < field.minLength) { dlg.querySelector('[data-err]').textContent = `Please enter at least ${field.minLength} characters.`; input.focus(); return; }
          close(v || true);
        });
        dlg.querySelector(`#${id}`)?.focus();
      },
    });
    m.closed.then((v) => resolve(v));
  });
}

// ------------------------------------------------------------------ forms
export function formData(form) {
  const out = {};
  new FormData(form).forEach((v, k) => { out[k] = typeof v === 'string' ? v.trim() : v; });
  form.querySelectorAll('input[type=checkbox]').forEach((c) => { if (c.name) out[c.name] = c.checked; });
  return out;
}
export function clearErrors(root) {
  root.querySelectorAll('.has-error').forEach((f) => f.classList.remove('has-error'));
  root.querySelectorAll('.field-error[data-for]').forEach((e) => e.remove());
}
export function showErrors(root, errors) {
  clearErrors(root);
  let first = null;
  Object.entries(errors || {}).forEach(([name, msg]) => {
    if (!msg) return;
    const input = root.querySelector(`[name="${name}"]`);
    const field = input?.closest('.field');
    if (!field) return;
    field.classList.add('has-error');
    const e = document.createElement('div'); e.className = 'field-error'; e.dataset.for = name; e.textContent = msg; field.append(e);
    first ??= input;
  });
  first?.focus({ preventScroll: false });
  return first;
}
export function setLoading(btn, on) { if (!btn) return; btn.classList.toggle('is-loading', on); btn.disabled = on; }
/** Wraps an async click handler: shows spinner on the button, reports errors as toasts. */
export async function withButton(btn, fn) {
  setLoading(btn, true);
  try { return await fn(); } catch (e) { toast(e.message || 'Something went wrong.', 'error'); return undefined; } finally { setLoading(btn, false); }
}

// ------------------------------------------------------------------ pagination
export function pager(meta) {
  if (!meta) return '';
  const { page, pages, total, per_page } = meta;
  const from = total ? (page - 1) * per_page + 1 : 0, to = Math.min(total, page * per_page);
  const nums = []; const add = (n) => { if (!nums.includes(n) && n >= 1 && n <= pages) nums.push(n); };
  add(1); add(page - 1); add(page); add(page + 1); add(pages);
  nums.sort((a, b) => a - b);
  let btns = ''; let prev = 0;
  nums.forEach((n) => { if (n - prev > 1) btns += '<span class="muted">…</span>'; btns += `<button class="pg ${n === page ? 'current' : ''}" data-page="${n}" ${n === page ? 'aria-current="page"' : ''}>${n}</button>`; prev = n; });
  return raw(`<div class="pager no-print"><span class="muted small">${total ? `Showing ${from}-${to} of ${total.toLocaleString()}` : 'No results'}</span>
    <div class="pages"><button class="pg" data-page="${page - 1}" ${page <= 1 ? 'disabled' : ''} aria-label="Previous page">${icon('chevronLeft')}</button>${btns}
    <button class="pg" data-page="${page + 1}" ${page >= pages ? 'disabled' : ''} aria-label="Next page">${icon('chevronRight')}</button></div></div>`);
}
export function bindPager(root, onPage) {
  root.querySelectorAll('.pager [data-page]').forEach((b) => b.addEventListener('click', () => { if (!b.disabled) onPage(+b.dataset.page); }));
}

export const skeletonRows = (n = 6) => raw(Array.from({ length: n }, () => '<div class="skeleton" style="height:46px;margin:.55rem 1rem"></div>').join(''));
export const empty = (msg, ic = 'search') => html`<div class="empty">${icon(ic)}<p>${msg}</p></div>`;
export const alertBox = (type, text, ic = 'info') => html`<div class="alert alert-${type}">${icon(ic)}<div>${text}</div></div>`;
