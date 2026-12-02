import { api } from '../api.js';
import { html, icon } from '../util.js';
import { toast, withButton, empty } from '../ui.js';
import { labHtml, bindLab } from '../check-lab.js';

export const title = 'Lab';

export async function mount(root) {
  let meta; try { meta = await api.get('/lab/meta'); } catch (e) { root.innerHTML = String(html`<div class="card">${empty(e.message, 'alert')}</div>`); return; }
  root.innerHTML = String(html`<div class="page-head"><div><h1>${meta.title}</h1><p>${meta.intro}</p></div></div>
    ${meta.calculators.map((c) => html`<section class="card" style="margin-bottom:1rem" data-calc="${c.id}"><div class="card-head"><h2>${c.title}</h2></div><div class="card-body"><p class="muted small">${c.description}</p>
      <form class="form-grid" novalidate>${c.fields.map((f) => html`<div class="field"><label>${f.label}</label>${f.options ? html`<select name="${f.name}">${f.options.map((o) => html`<option value="${o}" ${String(f.default) === String(o) ? 'selected' : ''}>${o}</option>`)}</select>` : html`<input name="${f.name}" type="${f.type || 'text'}" step="any" value="${f.default ?? ''}">`}</div>`)}</form>
      <button class="btn btn-primary" data-run>Calculate</button><div class="calc-out" style="margin-top:1rem"></div></div></section>`)}
    <section class="card"><div class="card-head"><h2>${meta.check_title}</h2></div><div class="card-body">${labHtml(meta.check)}</div></section>`);
  root.querySelectorAll('[data-calc]').forEach((sec) => {
    const run = (btn) => withButton(btn, async () => {
      const d = Object.fromEntries(new FormData(sec.querySelector('form')).entries());
      try {
        const r = await api.get(`/lab/run/${sec.dataset.calc}`, d);
        sec.querySelector('.calc-out').innerHTML = String(html`<div class="table-wrap"><table class="table"><thead><tr><th>Step</th><th>Working</th><th>Result</th></tr></thead><tbody>${r.steps.map((s) => html`<tr><td><b>${s.label}</b></td><td class="mono small">${s.working}</td><td>${s.result}</td></tr>`)}</tbody></table></div><div class="live ok" style="margin-top:.6rem"><b>${r.summary}</b></div>`);
      } catch (e) { toast(e.message, 'error'); }
    });
    sec.querySelector('[data-run]').addEventListener('click', (e) => run(e.currentTarget));
    run(sec.querySelector('[data-run]'));
  });
  bindLab(root, meta.check);
}
