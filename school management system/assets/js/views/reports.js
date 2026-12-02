import { api } from '../api.js';
import { state, setting } from '../state.js';
import { html, icon, fmtDateTime, printWith } from '../util.js';
import { skeletonRows, empty } from '../ui.js';
import { renderBlocks } from './dashboard.js';

export const title = 'Reports';

async function page(root, endpoint, heading, intro, printable) {
  root.innerHTML = String(html`<div class="page-head"><div><h1>${heading}</h1><p>${intro}</p></div><div class="row">${printable ? html`<button class="btn btn-primary" id="print">${icon('printer')} Print / Save PDF</button>` : ''}</div></div><div id="body">${skeletonRows(6)}</div>`);
  let d; try { d = await api.get(endpoint); } catch (e) { root.querySelector('#body').innerHTML = String(empty(e.message, 'alert')); return; }
  root.querySelector('#body').innerHTML = String(html`<div class="print-report-target"><div class="print-only print-sheet"><div class="flag-bar"></div><h1>${setting('org_name')}</h1><h2>${heading}</h2><p class="small">Academic demonstration data. Generated ${fmtDateTime(d.generated_at)}</p></div>${renderBlocks(d)}
    ${(d.tables || []).map((t) => html`<section class="card" style="margin-top:1rem"><div class="card-head"><h2>${t.title}</h2></div><div class="table-wrap"><table class="table"><thead><tr>${t.head.map((h) => html`<th>${h}</th>`)}</tr></thead><tbody>${t.rows.map((r) => html`<tr>${r.map((c) => html`<td>${c}</td>`)}</tr>`)}</tbody></table></div></section>`)}</div>`);
  root.querySelector('#print')?.addEventListener('click', () => printWith('print-report'));
}
export const mount = (root) => page(root, '/reports/summary', 'Reports', 'Management figures calculated live from the database.', true);
export const mountSystem = (root) => page(root, '/reports/system', 'Detailed system report', 'A complete management report - print it or save it as PDF for your supervisor.', true);
