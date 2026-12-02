/* Generic data screen: list + search + filters + create/edit + detail with workflow actions and related records. */
import { api } from '../api.js';
import { state, can } from '../state.js';
import { html, raw, icon, fmtDate, fmtDateTime, cap, debounce, badge, todayIso } from '../util.js';
import { toast, modal, confirmDialog, formData, showErrors, clearErrors, withButton, pager, bindPager, skeletonRows, empty } from '../ui.js';

export const title = 'Records';
const optionCache = {};

async function refOptions(ref) {
  if (!optionCache[ref]) optionCache[ref] = (await api.get(`/r/${ref}/options`)).items;
  return optionCache[ref];
}
export const clearOptionCache = () => { Object.keys(optionCache).forEach((k) => delete optionCache[k]); };

const STATUS_FIELDS = new Set(['status', 'legal_status', 'priority', 'result_flag', 'stage']);
export function cell(f, item) {
  const v = item[f.name];
  if (v === null || v === undefined || v === '') return raw('<span class="muted">-</span>');
  if (f.type === 'ref') return item[`${f.name}_label`] || '-';
  if (f.type === 'bool') return v ? 'Yes' : 'No';
  if (f.type === 'date') return fmtDate(v);
  if (f.type === 'datetime') return fmtDateTime(v);
  if (f.type === 'select' && (STATUS_FIELDS.has(f.name) || f.badge)) return badge(String(v).replace(/\s+/g, '_'), cap(v));
  if (f.type === 'number' && f.name.match(/amount|balance|price|charge|cost/)) return Number(v).toLocaleString();
  return f.type === 'select' ? cap(String(v)) : String(v);
}

function inputFor(f, value, opts) {
  const id = `f_${f.name}`; const v = value ?? '';
  const req = f.required ? ' <span class="req">*</span>' : '';
  const help = f.help ? html`<span class="hint">${f.help}</span>` : '';
  let ctl;
  if (f.type === 'textarea') ctl = html`<textarea id="${id}" name="${f.name}" rows="3">${v}</textarea>`;
  else if (f.type === 'select') ctl = html`<select id="${id}" name="${f.name}"><option value="">Select…</option>${f.options.map((o) => html`<option value="${o}" ${String(v) === String(o) ? 'selected' : ''}>${cap(o)}</option>`)}</select>`;
  else if (f.type === 'ref') ctl = html`<select id="${id}" name="${f.name}" data-ref="${f.ref}"><option value="">Select…</option>${(opts[f.ref] || []).map((o) => html`<option value="${o.id}" ${String(v) === String(o.id) ? 'selected' : ''}>${o.label}</option>`)}</select>`;
  else if (f.type === 'bool') return html`<div class="field"><label class="check"><input type="checkbox" id="${id}" name="${f.name}" ${v === true || v === 1 || v === '1' ? 'checked' : ''}> ${f.label}</label>${help}</div>`;
  else if (f.type === 'date') ctl = html`<input id="${id}" name="${f.name}" type="date" value="${String(v).slice(0, 10)}">`;
  else if (f.type === 'datetime') ctl = html`<input id="${id}" name="${f.name}" type="datetime-local" value="${String(v).replace(' ', 'T').slice(0, 16)}">`;
  else if (f.type === 'number') ctl = html`<input id="${id}" name="${f.name}" type="number" step="any" value="${v}">`;
  else ctl = html`<input id="${id}" name="${f.name}" value="${v}" autocomplete="off">`;
  return html`<div class="field"><label for="${id}">${f.label}${raw(req)}</label>${ctl}${help}</div>`;
}

export async function openForm(res, item, { prefill = {}, onSaved } = {}) {
  const m = state.resources[res]; const editing = !!item;
  const fields = m.fields.filter((f) => !f.readonly && !f.form_hidden);
  const opts = {};
  await Promise.all([...new Set(fields.filter((f) => f.type === 'ref').map((f) => f.ref))].map(async (r) => { opts[r] = await refOptions(r); }));
  const vals = { ...prefill, ...(item || {}) };
  const photo = m.photo ? html`<div class="field"><label>Photograph</label><div class="row"><img id="phPrev" class="photo-prev" alt="" ${item?.has_photo ? raw(`src="api/index.php?r=/r/${res}/${item.id}/photo"`) : ''}><label class="btn btn-sm filebtn">Choose photo<input type="file" id="phFile" accept="image/*" hidden></label></div></div>` : '';
  let photoData = null;
  modal({
    title: editing ? `Edit ${m.single.toLowerCase()}` : `New ${m.single.toLowerCase()}`, wide: fields.length > 8,
    body: String(html`<form id="rf" class="form-grid" novalidate>${fields.map((f) => inputFor(f, vals[f.name], opts))}${photo}</form>`),
    footer: String(html`<button class="btn" data-close>Cancel</button><button class="btn btn-primary" id="rfSave">${editing ? 'Save changes' : 'Save'}</button>`),
    onMount(dlg, close) {
      const form = dlg.querySelector('#rf');
      dlg.querySelector('#phFile')?.addEventListener('change', (e) => {
        const file = e.target.files[0]; if (!file) return; const img = new Image();
        img.onload = () => { const cv = document.createElement('canvas'); const s = Math.min(1, 400 / Math.max(img.width, img.height)); cv.width = img.width * s; cv.height = img.height * s; cv.getContext('2d').drawImage(img, 0, 0, cv.width, cv.height); photoData = cv.toDataURL('image/jpeg', .85); dlg.querySelector('#phPrev').src = photoData; URL.revokeObjectURL(img.src); };
        img.src = URL.createObjectURL(file);
      });
      const save = () => withButton(dlg.querySelector('#rfSave'), async () => {
        clearErrors(form); const d = formData(form);
        fields.filter((f) => f.type === 'bool').forEach((f) => { d[f.name] = form.elements[f.name].checked; });
        if (photoData) d.photo = photoData;
        try { const r = editing ? await api.put(`/r/${res}/${item.id}`, d) : await api.post(`/r/${res}`, d); close(true); toast(`${m.single} saved.`); clearOptionCache(); onSaved && onSaved(r.item); }
        catch (e) { if (e.status === 422) { showErrors(form, e.errors); toast('Please fix the highlighted fields.', 'error'); } else toast(e.message, 'error'); }
      });
      dlg.querySelector('#rfSave').addEventListener('click', save);
      form.addEventListener('submit', (e) => { e.preventDefault(); save(); });
    },
  });
}

export async function openDetail(res, id, { onChange } = {}) {
  const m = state.resources[res];
  const r = await api.get(`/r/${res}/${id}`); let item = r.item;
  const photoUrl = (i) => `api/index.php?r=/r/${res}/${i.id}/photo`;
  const body = () => html`<div class="detail-head">${m.photo ? html`<div class="detail-photo">${item.has_photo ? html`<img src="${photoUrl(item)}" alt="">` : html`<div class="ph">${icon('users')}</div>`}</div>` : ''}
    <div><h2 style="margin:0">${item._label}</h2>${m.badge && item[m.badge] ? badge(String(item[m.badge]).replace(/\s+/g, '_'), cap(item[m.badge])) : ''}</div></div>
    <dl class="kv">${m.fields.filter((f) => !f.detail_hidden && item[f.name] !== null && item[f.name] !== '' && item[f.name] !== undefined).map((f) => html`<div><dt>${f.label}</dt><dd>${cell(f, item)}</dd></div>`)}</dl>
    <div id="related"></div>`;
  const acts = () => m.actions.filter((a) => can(a.perm) && (!a.when || Object.entries(a.when).every(([k, vs]) => vs.includes(String(item[k])))));
  const mm = modal({
    title: m.single, wide: true, body: String(body()),
    footer: String(html`<button class="btn" data-close>Close</button>${can(m.perm.edit) ? html`<button class="btn" id="dEdit">${icon('edit')} Edit</button>` : ''}<span class="grow"></span><span id="dActs"></span>`),
    onMount(dlg, close) {
      const paintActs = () => { const box = dlg.querySelector('#dActs'); box.innerHTML = String(html`${acts().map((a) => html`<button class="btn btn-sm ${a.tone === 'danger' ? 'btn-danger' : 'btn-primary'}" data-act="${a.name}">${a.label}</button>`)}`); };
      const paintBody = () => { dlg.querySelector('.modal-body, .dialog-body, [data-body]')?.replaceChildren(); };
      paintActs();
      dlg.querySelector('#dEdit')?.addEventListener('click', async () => { close(); await openForm(res, item, { onSaved: () => { onChange && onChange(); openDetail(res, id, { onChange }); } }); });
      dlg.querySelector('#dActs').addEventListener('click', async (e) => {
        const b = e.target.closest('[data-act]'); if (!b) return; const a = m.actions.find((x) => x.name === b.dataset.act);
        await withButton(b, async () => {
          let payload = {};
          if (a.fields) { const out = await actionForm(a); if (!out) return; payload = out; }
          else if (a.prompt) { const note = await confirmDialog({ title: a.label, message: a.confirm || a.prompt, confirmText: a.label, tone: a.tone === 'danger' ? 'danger' : 'primary', field: { label: a.prompt, placeholder: '', minLength: 5 } }); if (!note) return; payload = { note }; }
          else if (a.confirm) { if (!(await confirmDialog({ title: a.label, message: a.confirm, confirmText: a.label, tone: a.tone === 'danger' ? 'danger' : 'primary' }))) return; }
          try { const r2 = await api.post(`/r/${res}/${id}/do/${a.name}`, payload); toast(`${a.label}: done.`); clearOptionCache(); close(true); onChange && onChange(); openDetail(res, id, { onChange }); }
          catch (er) { toast(er.message, 'error'); }
        });
      });
      loadRelated(dlg.querySelector('#related'), m, item, onChange);
    },
  });
  return mm;
}

async function actionForm(a) {
  return new Promise((resolve) => {
    modal({ title: a.label, body: String(html`<form id="af" class="stack" novalidate>${a.fields.map((f) => inputFor({ ...f, name: f.name, label: f.label, type: f.type || 'text', options: f.options || [], required: !!f.required }, f.default ?? '', {}))}</form>`),
      footer: '<button class="btn" data-close>Cancel</button><button class="btn btn-primary" id="afGo">Confirm</button>',
      onMount(dlg, close) { dlg.querySelector('#afGo').addEventListener('click', () => { const d = formData(dlg.querySelector('#af')); close(true); resolve(d); }); } }).closed.then(() => resolve(null));
  });
}

async function loadRelated(box, m, item, onChange) {
  for (const rel of m.related || []) {
    if (!can(state.resources[rel.resource].perm.view)) continue;
    const rm = state.resources[rel.resource];
    const sec = document.createElement('section'); sec.className = 'related'; box.append(sec);
    const render = async () => {
      let r; try { r = await api.get(`/r/${rel.resource}`, { [rel.fk]: item.id, per: 8 }); } catch { return; }
      const cols = rm.fields.filter((f) => f.list && f.name !== rel.fk).slice(0, 4);
      sec.innerHTML = String(html`<div class="row between" style="margin:1rem 0 .4rem"><h3 style="margin:0;font-size:1rem">${rel.title} <span class="muted small">(${r.total})</span></h3>${can(rm.perm.create) ? html`<button class="btn btn-sm" data-add>${icon('plus')} Add</button>` : ''}</div>
        ${r.items.length ? html`<div class="table-wrap"><table class="table stack"><thead><tr>${cols.map((c) => html`<th>${c.label}</th>`)}</tr></thead><tbody>${r.items.map((i) => html`<tr>${cols.map((c, k) => html`<td ${k ? raw(`data-label="${c.label}"`) : raw('class="cell-main"')}>${cell(c, i)}</td>`)}</tr>`)}</tbody></table></div>` : html`<p class="muted small">None recorded.</p>`}`);
      sec.querySelector('[data-add]')?.addEventListener('click', () => openForm(rel.resource, null, { prefill: { [rel.fk]: item.id }, onSaved: () => { render(); onChange && onChange(); } }));
    };
    render();
  }
}

export async function mount(root, { params, query }) {
  const res = params[0]; const m = state.resources[res];
  if (!m) { root.innerHTML = String(html`<div class="card">${empty('Unknown section.')}</div>`); return; }
  const filters = m.fields.filter((f) => (f.type === 'select' || f.filter) && f.type !== 'ref').slice(0, 3);
  const refFilters = m.fields.filter((f) => f.type === 'ref' && f.list).slice(0, 2);
  const st = { q: query.q || '', page: 1, f: {} };
  const cols = m.fields.filter((f) => f.list).slice(0, 6);
  root.innerHTML = String(html`<div class="page-head"><div><h1>${m.title}</h1><p>${m.intro || ''}</p></div>
    <div class="row">${can(m.perm.view) ? html`<button class="btn" id="csv">${icon('download')} CSV</button>` : ''}${can(m.perm.create) ? html`<button class="btn btn-primary" id="addBtn">${icon('plus')} New ${m.single.toLowerCase()}</button>` : ''}</div></div>
    <section class="card"><div class="filters" id="flt"><div class="field grow"><label class="sr-only" for="q">Search</label><input id="q" type="search" placeholder="Search ${m.title.toLowerCase()}…" value="${st.q}"></div>
      ${filters.map((f) => html`<div class="field"><select data-f="${f.name}" aria-label="${f.label}"><option value="">All ${f.label.toLowerCase()}</option>${(f.options || []).map((o) => html`<option value="${o}">${cap(o)}</option>`)}</select></div>`)}
      ${refFilters.map((f) => html`<div class="field"><select data-f="${f.name}" data-ref="${f.ref}" aria-label="${f.label}"><option value="">All ${f.label.toLowerCase()}</option></select></div>`)}</div>
      <div id="tbl">${skeletonRows(6)}</div></section>`);
  for (const f of refFilters) { const sel = root.querySelector(`[data-ref="${f.ref}"]`); (await refOptions(f.ref)).forEach((o) => sel.insertAdjacentHTML('beforeend', `<option value="${o.id}">${String(o.label).replace(/[<&]/g, '')}</option>`)); }
  const load = async () => {
    const box = root.querySelector('#tbl');
    try {
      const r = await api.get(`/r/${res}`, { q: st.q, page: st.page, ...st.f });
      if (!r.items.length) { box.innerHTML = String(empty(`No ${m.title.toLowerCase()} found.`, 'search')); return; }
      box.innerHTML = String(html`<div class="table-wrap"><table class="table stack"><thead><tr>${cols.map((c) => html`<th>${c.label}</th>`)}<th></th></tr></thead><tbody>
        ${r.items.map((i) => html`<tr data-id="${i.id}" class="clickable">${cols.map((c, k) => html`<td ${k ? raw(`data-label="${c.label}"`) : raw('class="cell-main"')}>${k === 0 && m.photo ? html`<span class="mini-av">${i.has_photo ? html`<img src="api/index.php?r=/r/${res}/${i.id}/photo" alt="">` : html`<i>${icon('users')}</i>`}</span>` : ''}${cell(c, i)}</td>`)}<td class="cell-actions right"><button class="btn btn-sm">Open</button></td></tr>`)}</tbody></table></div>${pager(r)}`);
      bindPager(box, (p) => { st.page = p; load(); });
      box.querySelectorAll('tr[data-id]').forEach((tr) => tr.addEventListener('click', () => openDetail(res, +tr.dataset.id, { onChange: load })));
    } catch (e) { box.innerHTML = String(empty(e.message, 'alert')); }
  };
  root.querySelector('#q').addEventListener('input', debounce((e) => { st.q = e.target.value.trim(); st.page = 1; load(); }));
  root.querySelectorAll('[data-f]').forEach((s) => s.addEventListener('change', () => { st.f[s.dataset.f] = s.value; st.page = 1; load(); }));
  root.querySelector('#addBtn')?.addEventListener('click', () => openForm(res, null, { onSaved: load }));
  root.querySelector('#csv')?.addEventListener('click', () => api.download(`/r/${res}`, { q: st.q, ...st.f }));
  await load();
  if (query.open) openDetail(res, +query.open, { onChange: load });
}
