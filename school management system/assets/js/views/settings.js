import { api } from '../api.js';
import { state } from '../state.js';
import { html, icon } from '../util.js';
import { toast, formData, showErrors, clearErrors, withButton, empty } from '../ui.js';

export const title = 'Settings';

export async function mount(root) {
  let r; try { r = await api.get('/settings'); } catch (e) { root.innerHTML = String(html`<div class="card">${empty(e.message, 'alert')}</div>`); return; }
  root.innerHTML = String(html`<div class="page-head"><div><h1>Settings</h1><p>Organisation details and business rules. Every change is written to the audit log.</p></div></div>
    <section class="card"><form id="sf" class="form-grid card-body" novalidate>${r.schema.map((s) => html`<div class="field"><label for="s_${s.key}">${s.label}</label><input id="s_${s.key}" name="${s.key}" value="${r.settings[s.key]}">${s.help ? html`<span class="hint">${s.help}</span>` : ''}</div>`)}
      <div class="field wide"><button class="btn btn-primary" type="submit">${icon('check')} Save settings</button></div></form></section>`);
  const form = root.querySelector('#sf');
  form.addEventListener('submit', (e) => { e.preventDefault(); withButton(form.querySelector('button'), async () => {
    clearErrors(form);
    try { const x = await api.put('/settings', formData(form)); state.meta.settings = x.settings; toast('Settings saved.'); }
    catch (er) { if (er.status === 422) showErrors(form, er.errors); else toast(er.message, 'error'); }
  }); });
}
