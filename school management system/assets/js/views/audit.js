import { api } from '../api.js';
import { state } from '../state.js';
import { html, icon, fmtDateTime, debounce, cap, esc } from '../util.js';
import { pager, bindPager, skeletonRows, empty } from '../ui.js';
import { actionLabel } from './dashboard.js';

export const title = 'Audit log';

const GROUPS = () => state.meta.audit_groups;

function summarize(a) {
  const d = a.details || {};
  const bits = [];
  if (d.name) bits.push(d.name);
  if (d.from && d.to) bits.push(`${d.from} → ${d.to}`);
  if (d.reason) bits.push(`“${d.reason}”`);
  if (d.username) bits.push(d.username);
  if (d.role) bits.push(`role ${d.role}`);
  if (d.rows !== undefined) bits.push(`${d.rows} rows`);
  if (d.changes && !Array.isArray(d.changes)) bits.push(`changed ${Object.keys(d.changes).join(', ')}`);
  return bits.join(' · ');
}

export async function mount(root) {
  const f = { q: '', group: '', from: '', to: '', page: 1 };
  root.innerHTML = String(html`<div class="page-head"><div><h1>Audit log</h1><p>A permanent record of who did what, when and from where.</p></div>
    <button class="btn" id="csv">${icon('download')} Export CSV</button></div>
    <section class="card"><form class="filters" id="af" style="grid-template-columns:repeat(2,1fr)">
      <div class="field wide"><label for="a_q">Search</label><input id="a_q" type="search" name="q" placeholder="User, action or detail" autocomplete="off"></div>
      <div class="field"><label for="a_g">Category</label><select id="a_g" name="group">${GROUPS().map((g) => html`<option value="${g[0]}">${g[1]}</option>`)}</select></div>
      <div class="field"><label for="a_f">From</label><input id="a_f" type="date" name="from"></div><div class="field"><label for="a_t">To</label><input id="a_t" type="date" name="to"></div></form>
      <div id="list">${skeletonRows()}</div></section>`);
  const list = root.querySelector('#list'), form = root.querySelector('#af');

  async function load() {
    list.innerHTML = String(skeletonRows());
    let r; try { r = await api.get('/audit', { ...f, per_page: 20 }); } catch (e) { list.innerHTML = String(empty(e.message, 'alert')); return; }
    if (!r.items.length) { list.innerHTML = String(empty('No activity matches your filters.', 'clipboard')); return; }
    list.innerHTML = String(html`<div class="table-wrap"><table class="table stack"><thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP address</th></tr></thead><tbody>
      ${r.items.map((a) => html`<tr><td class="cell-main nowrap">${fmtDateTime(a.created_at)}</td><td data-label="User">${a.username || html`<span class="muted">system</span>`}</td>
        <td data-label="Action"><b>${actionLabel(a.action)}</b><div class="muted small mono">${a.action}</div></td><td data-label="Details" style="max-width:340px">${summarize(a) || html`<span class="muted">-</span>`}</td><td data-label="IP" class="mono small">${a.ip_address || '-'}</td></tr>`)}</tbody></table></div>${pager(r.meta)}`);
    bindPager(list, (p) => { f.page = p; load(); });
  }
  const apply = () => { Object.assign(f, { q: form.q.value, group: form.group.value, from: form.from.value, to: form.to.value, page: 1 }); load(); };
  form.addEventListener('input', debounce(apply, 300)); form.addEventListener('submit', (e) => e.preventDefault());
  root.querySelector('#csv').addEventListener('click', () => api.download('/audit', { q: f.q, group: f.group, from: f.from, to: f.to }));
  load();
}
