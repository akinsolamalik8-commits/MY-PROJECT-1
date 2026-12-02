/* Generic number-checker used by the Lab screen: type a number, the server shows the check-digit working. */
import { api } from './api.js';
import { html, icon } from './util.js';

export function labHtml(check) {
  return html`<p class="muted small">${check.help}</p>
    <div class="row" style="gap:.6rem;flex-wrap:wrap"><input id="chkIn" class="mono" style="flex:1;min-width:220px" placeholder="${check.placeholder}" autocomplete="off"><button class="btn btn-primary" id="chkGo">Check</button></div>
    <div class="chips" style="margin:.7rem 0">${check.samples.map((s) => html`<button type="button" class="chip" data-s="${s.value}">${s.label}</button>`)}</div>
    <div id="chkOut"></div>`;
}

export function bindLab(root, check) {
  const out = root.querySelector('#chkOut'), input = root.querySelector('#chkIn');
  const run = async () => {
    try {
      const r = await api.get('/lab/check', { number: input.value.trim() });
      out.innerHTML = String(html`<div class="alert alert-${r.valid ? 'ok' : 'danger'}">${icon(r.valid ? 'checkCircle' : 'alert')}<div><b>${r.valid ? 'VALID' : 'INVALID'}</b> - ${r.message}</div></div>
        ${r.steps?.length ? html`<div class="table-wrap" style="margin-top:.6rem"><table class="table"><thead><tr><th>Step</th><th>Working</th><th>Value</th></tr></thead><tbody>${r.steps.map((s) => html`<tr><td>${s.label}</td><td class="mono small">${s.working}</td><td><b>${s.result}</b></td></tr>`)}</tbody></table></div>` : ''}`);
    } catch (e) { out.innerHTML = String(html`<div class="alert alert-danger">${e.message}</div>`); }
  };
  root.querySelector('#chkGo').addEventListener('click', run);
  input.addEventListener('keydown', (e) => { if (e.key === 'Enter') run(); });
  root.querySelectorAll('[data-s]').forEach((b) => b.addEventListener('click', () => { input.value = b.dataset.s; run(); }));
}
