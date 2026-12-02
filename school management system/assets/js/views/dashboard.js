import { api } from '../api.js';
import { state } from '../state.js';
import { html, icon, fmtDateTime, ago, num, cap } from '../util.js';
import { skeletonRows, empty } from '../ui.js';
import { donut, hbars, barChart } from '../charts.js';

export const title = 'Dashboard';

export const actionLabel = (a) => cap(String(a).replace('.', ' - '));

export function renderBlocks(d) {
  const kpis = d.kpis || [];
  return html`<div class="grid grid-4">${kpis.map((k) => html`<a class="kpi card" ${k.href ? html`href="#${k.href}"` : ''} style="text-decoration:none;color:inherit"><div class="ico">${icon(k.icon || 'chart')}</div><div><div class="kpi-val">${typeof k.value === 'number' ? num(k.value) : k.value}</div><div class="muted small">${k.label}</div>${k.sub ? html`<div class="small ${k.tone === 'bad' ? 'text-danger' : 'muted'}">${k.sub}</div>` : ''}</div></a>`)}</div>
  <div class="grid grid-3" style="margin-top:1rem">${(d.charts || []).map((c) => html`<section class="card"><div class="card-head"><h2>${c.title}</h2></div><div class="card-body">${
    c.type === 'donut' ? donut(c.data.map((x) => ({ label: cap(x.label), value: x.count })), { centerLabel: c.center || 'Total' })
      : c.type === 'bars' ? barChart(c.data.map((x) => ({ label: x.label, count: x.count })))
        : (c.data.length ? hbars(c.data.map((x) => ({ label: cap(x.label), count: x.count }))) : html`<p class="muted">No data.</p>`)}</div></section>`)}</div>
  <div class="grid grid-2" style="margin-top:1rem">${(d.lists || []).map((l) => html`<section class="card"><div class="card-head"><h2>${l.title}</h2>${l.href ? html`<a class="small" href="#${l.href}">View all</a>` : ''}</div><div class="card-body">${l.items.length ? html`<ul class="timeline">${l.items.map((i) => html`<li><b>${i.title}</b><div class="muted small">${i.sub || ''}</div></li>`)}</ul>` : html`<p class="muted">${l.empty || 'Nothing to show.'}</p>`}</div></section>`)}</div>`;
}

export async function mount(root) {
  root.innerHTML = String(html`<div class="page-head"><div><h1>Dashboard</h1><p>Welcome, ${state.user.full_name}. ${state.config.tagline || ''}</p></div></div><div id="dash">${skeletonRows(5)}</div>`);
  let d; try { d = await api.get('/dashboard'); } catch (e) { root.querySelector('#dash').innerHTML = String(empty(e.message, 'alert')); return; }
  root.querySelector('#dash').innerHTML = String(renderBlocks(d));
}
