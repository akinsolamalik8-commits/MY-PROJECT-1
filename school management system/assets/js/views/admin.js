import { api } from '../api.js';
import { html, icon, fmtDateTime, cap, num, badge, copyText } from '../util.js';
import { toast, empty, alertBox } from '../ui.js';
import { actionLabel } from './dashboard.js';

export const title = 'Admin panel';

export async function mount(root) {
  let r; try { r = await api.get('/admin/overview'); } catch (e) { root.innerHTML = String(html`<div class="card">${empty(e.message, 'alert')}</div>`); return; }
  const s = r.system, u = r.users;
  const tile = (ic, label, val, href) => html`<a class="kpi card" ${href ? html`href="#${href}"` : ''} style="text-decoration:none;color:inherit"><div class="ico">${icon(ic)}</div><div><div class="kpi-val">${num(val)}</div><div class="muted small">${label}</div></div></a>`;
  const yn = (ok, label) => html`<li class="row" style="gap:.5rem">${icon(ok ? 'checkCircle' : 'xCircle')}<span>${label}</span>${ok ? badge('active', 'OK') : badge('rejected', 'Missing')}</li>`;
  root.innerHTML = String(html`<div class="page-head"><div><h1>Admin panel</h1><p>System health, work queues, user overview and showcase numbers - everything an administrator needs on one screen.</p></div>
    <div class="row"><a class="btn" href="#/users">${icon('key')} Manage users</a><a class="btn" href="#/settings">${icon('settings')} Settings</a><a class="btn btn-primary" href="#/system-report">${icon('chart')} Detailed report</a></div></div>
    ${s.demo_mode ? alertBox('warn', html`<b>Demo mode is ON.</b> Demo accounts and the Demo pack are visible. Set <code>demo_mode</code> to <b>false</b> in <code>config.local.php</code> before any real use.`, 'alert') : alertBox('ok', 'Demo mode is off - production configuration.', 'checkCircle')}
    <div class="grid grid-4" style="margin-top:1rem">${r.queues.map((q) => tile(q.icon || 'clock', q.label, q.value, q.href))}</div>
    <div class="grid grid-2" style="margin-top:1rem">
      <section class="card"><div class="card-head"><h2>System health</h2></div><div class="card-body"><dl class="kv"><dt>Application</dt><dd>${s.app}</dd><dt>PHP version</dt><dd>${s.php}</dd><dt>Database driver</dt><dd>${s.driver}</dd><dt>Server time</dt><dd>${fmtDateTime(s.server_time)}</dd></dl>
        <ul class="stack" style="list-style:none;padding:0;margin:.8rem 0 0">${yn(s.pdo_mysql || s.driver !== 'mysql', 'PDO database extension')}${yn(s.gd, 'GD image extension (photos)')}${yn(s.mbstring, 'mbstring extension')}</ul></div></section>
      <section class="card"><div class="card-head"><h2>Users</h2></div><div class="card-body"><div class="chips"><span class="chip">Total <b>${u.total}</b></span><span class="chip">Active <b>${u.active}</b></span><span class="chip">Locked <b>${u.locked}</b></span><span class="chip">Must change password <b>${u.must_change}</b></span></div>
        <div class="chips" style="margin-top:.6rem">${Object.entries(u.by_role).map(([k, v]) => html`<span class="chip">${cap(k)}: <b>${v}</b></span>`)}</div>
        <h3 style="margin:1rem 0 .4rem;font-size:.95rem">Latest sign-ins</h3><ul class="timeline">${u.recent_logins.map((l) => html`<li><b>${l.full_name}</b> <span class="muted small">(${l.username}, ${l.role})</span><div class="muted small">${fmtDateTime(l.last_login_at)}</div></li>`)}</ul></div></section></div>
    <section class="card" style="margin-top:1rem"><div class="card-head"><h2>Showcase numbers</h2></div><div class="card-body"><p class="small muted">Invented records whose numbers pass the check-digit test. Copy one during your presentation.</p>
      <div class="table-wrap"><table class="table stack"><thead><tr><th>Name</th><th>Number</th><th>Detail</th><th>Check digit</th><th></th></tr></thead><tbody>${r.showcase.map((c) => html`<tr><td class="cell-main"><a href="#/r/${c.resource}">${c.name}</a></td><td data-label="Number" class="mono nowrap"><b>${c.number}</b></td><td data-label="Detail">${c.detail}</td><td data-label="Check digit">${c.valid ? badge('active', 'Valid') : badge('rejected', 'Invalid')}</td><td class="cell-actions right"><button class="btn btn-sm" data-copy="${c.number}">${icon('copy')} Copy</button></td></tr>`)}</tbody></table></div>
      <a class="btn" href="#/demo" style="margin-top:.8rem">${icon('presentation')} Open full demo pack</a></div></section>
    <div class="grid grid-2" style="margin-top:1rem">
      <section class="card"><div class="card-head"><h2>Recent activity</h2><span class="muted small">${num(r.activity.audit_24h)} events in 24 h · ${num(r.activity.failed_logins_7d)} failed logins in 7 days</span></div><div class="card-body"><ul class="timeline">${r.activity.recent.map((a) => html`<li><b>${actionLabel(a.action)}</b><div class="muted small">${a.username || 'system'} · ${fmtDateTime(a.created_at)}</div></li>`)}</ul><a href="#/audit">Open full audit log</a></div></section>
      <section class="card"><div class="card-head"><h2>Database tables</h2></div><div class="table-wrap"><table class="table"><thead><tr><th>Table</th><th class="right">Rows</th></tr></thead><tbody>${r.tables.map((t) => html`<tr><td class="mono">${t.table}</td><td class="right">${num(t.rows)}</td></tr>`)}</tbody></table></div></section></div>`);
  root.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', async () => { if (await copyText(b.dataset.copy)) toast('Number copied.'); }));
}
