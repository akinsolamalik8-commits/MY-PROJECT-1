/* Single-page application: bootstrap, login, shell, routing. */
import { api, setCsrf } from './api.js';
import { state, can } from './state.js';
import { html, icon, raw, esc, avatar, initials, avatarColor, storage, cap } from './util.js';
import { toast, modal, formData, showErrors, clearErrors, withButton, progress } from './ui.js';

const app = document.getElementById('app');

// ------------------------------------------------------------------ theme
function applyTheme(t) { document.documentElement.dataset.theme = t; }
applyTheme(storage('nims-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));
const toggleTheme = () => { const t = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark'; applyTheme(t); storage('nims-theme', t); refreshThemeIcon(); };
const refreshThemeIcon = () => { const b = document.getElementById('themeBtn'); if (b) b.innerHTML = String(icon(document.documentElement.dataset.theme === 'dark' ? 'sun' : 'moon')); };

// ------------------------------------------------------------------ routes
let NAV = [];
const ROUTES = [
  [/^\/dashboard$/, 'dashboard.view', () => import('./views/dashboard.js'), 'dashboard'],
  [/^\/r\/(\w+)$/, (m_) => state.resources[m_[1]]?.perm.view || 'never', () => import('./views/resource.js'), (m_) => `r:${m_[1]}`],
  [/^\/reports$/, 'reports.view', () => import('./views/reports.js'), 'reports'],
  [/^\/system-report$/, 'reports.view', () => import('./views/system-report.js'), 'system-report'],
  [/^\/lab$/, 'dashboard.view', () => import('./views/lab.js'), 'lab'],
  [/^\/demo$/, 'dashboard.view', () => import('./views/demo.js'), 'demo'],
  [/^\/admin$/, 'settings.manage', () => import('./views/admin.js'), 'admin'],
  [/^\/audit$/, 'audit.view', () => import('./views/audit.js'), 'audit'],
  [/^\/users$/, 'users.manage', () => import('./views/users.js'), 'users'],
  [/^\/settings$/, 'settings.manage', () => import('./views/settings.js'), 'settings'],
];

let navToken = 0, cleanup = null;
export const navigate = (path) => { if (location.hash.slice(1) === path) route(); else location.hash = path; };

async function route() {
  const page = document.getElementById('page');
  if (!page) return;
  const raw_ = location.hash.slice(1) || '/dashboard';
  const [path, qs] = raw_.split('?');
  const query = Object.fromEntries(new URLSearchParams(qs || ''));
  let match = null, def = null;
  for (const r of ROUTES) { const m = path.match(r[0]); if (m) { match = m; def = r; break; } }
  const token = ++navToken;
  if (typeof cleanup === 'function') { try { cleanup(); } catch { /* ignore */ } cleanup = null; }
  closeSidebar();

  if (!def) { page.innerHTML = String(html`<div class="card"><div class="empty">${icon('search')}<h2>Page not found</h2><p>The page you asked for does not exist.</p><a class="btn btn-primary" href="#/dashboard">Go to dashboard</a></div></div>`); return; }
  if (!can(typeof def[1] === 'function' ? def[1](match.slice(0)) : def[1])) { page.innerHTML = String(html`<div class="card"><div class="empty">${icon('lock')}<h2>Access restricted</h2><p>Your role (${cap(state.user.role)}) does not include this area.</p><a class="btn btn-primary" href="#/dashboard">Back to dashboard</a></div></div>`); return; }

  document.querySelectorAll('.nav a').forEach((a) => a.classList.toggle('active', a.dataset.nav === (typeof def[3] === 'function' ? def[3](match.slice(0)) : def[3])));
  page.innerHTML = '<div class="skeleton" style="height:42px;width:40%;margin-bottom:1rem"></div><div class="grid grid-4"><div class="skeleton" style="height:90px"></div><div class="skeleton" style="height:90px"></div><div class="skeleton" style="height:90px"></div><div class="skeleton" style="height:90px"></div></div>';
  progress(true);
  try {
    const mod = await def[2]();
    if (token !== navToken) return;
    document.title = `${(mod.title === 'Records' && state.resources?.[match[1]]?.title) || mod.title || 'App'} · ${state.config?.app_name || ''}`;
    page.innerHTML = '';
    const c = await mod.mount(page, { params: match.slice(1), query, navigate, reload: route });
    if (token === navToken) cleanup = c; else if (typeof c === 'function') c();
    window.scrollTo({ top: 0 });
  } catch (e) {
    if (token !== navToken) return;
    if (e.status === 401) return;
    page.innerHTML = String(html`<div class="card"><div class="empty">${icon('alert')}<h2>Could not load this page</h2><p>${e.message}</p><button class="btn btn-primary" id="retry">Try again</button></div></div>`);
    document.getElementById('retry')?.addEventListener('click', route);
    console.error(e);
  } finally { progress(false); }
  refreshPendingBadge();
}

async function refreshPendingBadge() {
  try {
    const r = await api.get('/queues');
    document.querySelectorAll('.nav a .count').forEach((n) => n.remove());
    r.items.filter((q) => q.nav && q.value > 0).forEach((q) => {
      const a = document.querySelector(`.nav a[data-nav="${q.nav}"]`);
      if (a) a.insertAdjacentHTML('beforeend', `<span class="count">${q.value}</span>`);
    });
  } catch { /* non-critical */ }
}

// ------------------------------------------------------------------ shell
function openSidebar() { document.getElementById('sidebar').classList.add('open'); document.getElementById('scrim').classList.add('show'); }
function closeSidebar() { document.getElementById('sidebar')?.classList.remove('open'); document.getElementById('scrim')?.classList.remove('show'); }

function renderShell() {
  const u = state.user, org = state.meta?.settings?.org_name || state.config.app_name;
  NAV = state.meta.nav;
  const nav = NAV.map(([label, items]) => {
    const vis = items.filter((i) => can(i[4]));
    return vis.length ? html`<div class="nav-label">${label}</div>${vis.map((i) => html`<a href="#${i[1]}" data-nav="${i[0]}">${icon(i[3])}<span>${i[2]}</span></a>`)}` : '';
  });
  app.innerHTML = String(html`<div class="app">
    <aside class="sidebar" id="sidebar" aria-label="Main navigation">
      <div class="brand"><div class="brand-mark">${icon('shieldCheck', 'x')}</div><div><b>${state.meta.brand}</b><small>${org}</small></div></div>
      <nav class="nav">${nav}</nav>
      <div class="side-foot">${raw(state.meta.footer)}</div>
    </aside>
    <div class="scrim" id="scrim"></div>
    <div class="main">
      <header class="topbar">
        <button class="btn btn-ghost btn-icon menu-btn" id="menuBtn" aria-label="Open menu">${icon('menu')}</button>
        <form class="search" id="globalSearch" role="search">${icon('search')}<input type="search" name="q" placeholder="${state.meta.search?.placeholder || 'Search…'}" aria-label="Search" ${state.meta.search && can(state.resources[state.meta.search.resource].perm.view) ? '' : 'disabled'}></form>
        <div class="grow"></div>
        <button class="btn btn-ghost btn-icon" id="themeBtn" aria-label="Toggle dark mode"></button>
        <div class="account">
          <button class="account-btn" id="accountBtn" aria-haspopup="true" aria-expanded="false">
            <span class="avatar sm" style="background:${avatarColor(u.full_name)}">${initials(u.full_name)}</span>
            <span class="who"><b>${u.full_name}</b><small>${u.role}</small></span>${icon('chevronDown')}
          </button>
        </div>
      </header>
      <main class="page" id="page" tabindex="-1"></main>
    </div></div>`);
  refreshThemeIcon();
  document.getElementById('menuBtn').addEventListener('click', openSidebar);
  document.getElementById('scrim').addEventListener('click', closeSidebar);
  document.getElementById('themeBtn').addEventListener('click', toggleTheme);
  document.getElementById('globalSearch').addEventListener('submit', (e) => { e.preventDefault(); const q = new FormData(e.target).get('q').toString().trim(); navigate(`/r/${state.meta.search.resource}${q ? `?q=${encodeURIComponent(q)}` : ''}`); });
  document.getElementById('accountBtn').addEventListener('click', toggleAccountMenu);
}

function toggleAccountMenu(e) {
  e.stopPropagation();
  const existing = document.querySelector('.popover');
  if (existing) { existing.remove(); return; }
  const u = state.user, btn = document.getElementById('accountBtn');
  const pop = document.createElement('div'); pop.className = 'popover'; pop.setAttribute('role', 'menu');
  pop.innerHTML = String(html`<div class="who-full"><b>${u.full_name}</b><div class="muted small">${u.email}</div><span class="badge badge-role" style="margin-top:.4rem">${u.role}</span></div>
    <button data-act="pw" role="menuitem">${icon('key')} Change password</button><button data-act="out" role="menuitem">${icon('logout')} Sign out</button>`);
  btn.parentElement.append(pop); btn.setAttribute('aria-expanded', 'true');
  const off = () => { pop.remove(); btn.setAttribute('aria-expanded', 'false'); document.removeEventListener('click', off); };
  setTimeout(() => document.addEventListener('click', off), 0);
  pop.addEventListener('click', (ev) => { const a = ev.target.closest('[data-act]')?.dataset.act; if (a === 'pw') passwordDialog(false); if (a === 'out') signOut(); });
}

// ------------------------------------------------------------------ password dialog
function passwordDialog(forced) {
  const body = html`${forced ? html`<div class="alert alert-warn" style="margin-bottom:1rem">${icon('lock')}<div><b>Choose a new password.</b> Your account is using a temporary password. You must change it before you can continue.</div></div>` : ''}
    <form id="pwForm" class="stack" novalidate>
      <div class="field"><label for="cp">Current password</label><input id="cp" name="current_password" type="password" autocomplete="current-password" required></div>
      <div class="field"><label for="np">New password</label><input id="np" name="new_password" type="password" autocomplete="new-password" required><span class="hint">At least 8 characters with a letter and a number.</span></div>
      <div class="field"><label for="np2">Repeat new password</label><input id="np2" name="confirm" type="password" autocomplete="new-password" required></div>
    </form>`;
  const m = modal({
    title: forced ? 'Password change required' : 'Change password', body: String(body), dismissible: !forced,
    footer: String(html`${forced ? html`<button class="btn" id="pwOut">Sign out</button>` : html`<button class="btn" data-close>Cancel</button>`}<button class="btn btn-primary" id="pwSave">Save password</button>`),
    onMount(dlg, close) {
      const form = dlg.querySelector('#pwForm');
      dlg.querySelector('#pwOut')?.addEventListener('click', () => { close(); signOut(); });
      const save = () => withButton(dlg.querySelector('#pwSave'), async () => {
        clearErrors(form); const d = formData(form);
        if (d.new_password !== d.confirm) return showErrors(form, { confirm: 'The two passwords do not match.' });
        try { await api.post('/auth/change-password', { current_password: d.current_password, new_password: d.new_password }); }
        catch (e) { if (e.status === 422) return showErrors(form, e.errors); throw e; }
        state.user.must_change_password = false; toast('Password changed successfully.'); close(true);
      });
      dlg.querySelector('#pwSave').addEventListener('click', save);
      form.addEventListener('submit', (e) => { e.preventDefault(); save(); });
      form.querySelector('input').focus();
    },
  });
  return m.closed;
}

async function signOut() {
  try { const r = await api.post('/auth/logout'); setCsrf(r.csrf); } catch { /* ignore */ }
  state.user = null; location.hash = ''; renderLogin(); toast('You have been signed out.');
}

// ------------------------------------------------------------------ login
function renderLogin(message) {
  const cfg = state.config, L = cfg.login;
  const demo = cfg.demo_mode ? html`<div class="demo-box"><b class="small">Demo accounts</b><span class="muted small"> · password for all: <code>${L.demo_password}</code></span>
    <div class="chips">${L.demo_users.map((u) => html`<button type="button" class="chip" data-demo="${u}">${u}</button>`)}</div></div>` : '';
  app.innerHTML = String(html`<div class="login">
    <section class="login-art" aria-hidden="true">
      <div class="row"><div class="brand-mark">${icon('shieldCheck')}</div><b style="letter-spacing:.08em">${L.brand}</b></div>
      <h1>${L.headline}</h1>
      <p>${L.blurb}</p>
      <ul>${L.bullets.map((b) => html`<li>${icon(b[0])}<span>${b[1]}</span></li>`)}</ul>
    </section>
    <section class="login-panel"><div class="login-box">
      <div class="brand-mark" style="color:#fff">${icon('shieldCheck')}</div>
      <h1>Sign in</h1><p class="muted">${cfg.app_name}</p>
      ${message ? html`<div class="alert alert-info" style="margin:1rem 0">${icon('info')}<div>${message}</div></div>` : ''}
      <div id="loginErr"></div>
      <form id="loginForm" class="stack" style="margin-top:1.2rem" novalidate>
        <div class="field"><label for="lu">Username</label><input id="lu" name="username" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus></div>
        <div class="field"><label for="lp">Password</label><div class="pw-field"><input id="lp" name="password" type="password" autocomplete="current-password" required>
          <button type="button" class="btn btn-ghost btn-icon btn-sm" id="pwToggle" aria-label="Show password">${icon('eye')}</button></div></div>
        <button class="btn btn-primary" style="width:100%" type="submit">Sign in</button>
      </form>
      ${demo}
      <p class="small muted center" style="margin-top:1rem">${icon('info')} ${L.disclaimer}</p>
    </div></section></div>`);
  const form = document.getElementById('loginForm');
  document.getElementById('pwToggle').addEventListener('click', (e) => { const i = form.password; const show = i.type === 'password'; i.type = show ? 'text' : 'password'; e.currentTarget.innerHTML = String(icon(show ? 'eyeOff' : 'eye')); });
  app.querySelectorAll('[data-demo]').forEach((b) => b.addEventListener('click', () => { form.username.value = b.dataset.demo; form.password.value = L.demo_password; form.querySelector('button[type=submit]').focus(); }));
  form.addEventListener('submit', async (e) => {
    e.preventDefault(); clearErrors(form); document.getElementById('loginErr').innerHTML = '';
    const btn = form.querySelector('button[type=submit]');
    await withButton(btn, async () => {
      try {
        const r = await api.post('/auth/login', { username: form.username.value, password: form.password.value });
        setCsrf(r.csrf); state.user = { ...r.user, settings: r.settings };
        await startApp();
      } catch (err) {
        if (err.status === 422) showErrors(form, err.errors);
        else document.getElementById('loginErr').innerHTML = String(html`<div class="alert alert-danger" role="alert" style="margin-top:1rem">${icon('alert')}<div>${err.message}</div></div>`);
        if (err.status === 419) { const c = await api.get('/auth/config'); setCsrf(c.csrf); }
      }
    });
  });
}

// ------------------------------------------------------------------ start
async function startApp() {
  state.meta = await api.get('/meta');
  state.resources = state.meta.resources;
  renderShell();
  if (state.user.must_change_password) await passwordDialog(true);
  if (!location.hash || location.hash === '#') location.hash = '/dashboard'; else route();
}

function fatal(err) {
  app.innerHTML = String(html`<div class="public-wrap"><div class="public-box"><div class="brand-mark" style="color:#fff;background:var(--danger)">${icon('alert')}</div>
    <h1 class="center" style="font-size:1.3rem">The system could not start</h1>
    <p class="center muted">${err.message}</p>
    <div class="alert alert-warn">${icon('info')}<div><b>Administrator checklist</b><ol style="margin:.4rem 0 0;padding-left:1.1rem"><li>Is MySQL / Apache running?</li><li>Did you import <code>01_schema.sql</code> and <code>02_base_data.sql</code>?</li><li>Are the database details in <code>api/config/config.local.php</code> correct?</li></ol></div></div>
    <button class="btn btn-primary" id="reload" style="width:100%;margin-top:1rem">Try again</button></div></div>`);
  document.getElementById('reload').addEventListener('click', () => location.reload());
}

window.addEventListener('hashchange', () => { if (state.user) route(); });
window.addEventListener('nims:unauthorized', () => { if (state.user) { state.user = null; renderLogin('Your session has ended. Please sign in again.'); } });
window.addEventListener('nims:password-change', () => { if (state.user && !document.querySelector('dialog[open]')) passwordDialog(true); });

(async function boot() {
  try {
    state.config = await api.get('/auth/config'); setCsrf(state.config.csrf);
    try {
      const me = await api.get('/auth/me');
      setCsrf(me.csrf); state.user = { ...me.user, settings: me.settings };
      await startApp();
    } catch (e) { if (e.status === 401) renderLogin(); else throw e; }
  } catch (e) { fatal(e); }
})();
