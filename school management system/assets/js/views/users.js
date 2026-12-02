import { api } from '../api.js';
import { state } from '../state.js';
import { html, icon, fmtDateTime, badge, cap, ago, avatarColor, initials, copyText } from '../util.js';
import { modal, toast, formData, showErrors, clearErrors, withButton, confirmDialog, skeletonRows, empty, alertBox } from '../ui.js';

export const title = 'Users';

const ROLE_INFO = new Proxy({}, { get: (_, k) => state.meta.role_info?.[k] || '' });

export async function mount(root, { reload }) {
  root.innerHTML = String(html`<div class="page-head"><div><h1>Users</h1><p>Staff accounts and what each role is allowed to do.</p></div>
    <button class="btn btn-primary" id="add">${icon('plus')} Add user</button></div>
    <section class="card"><div id="list">${skeletonRows()}</div></section>
    <section class="card" style="margin-top:1rem"><div class="card-head"><h2>Roles</h2></div><div class="card-body"><dl class="kv">${state.meta.roles.map((r) => html`<dt>${cap(r)}</dt><dd>${ROLE_INFO[r]}</dd>`)}</dl></div></section>`);
  const list = root.querySelector('#list');
  let users = [];

  const showTemp = (title, u, pw) => modal({
    title, body: String(html`${alertBox('warn', html`<b>Copy this password now.</b> It is shown only once. The user must change it at first sign-in.`, 'key')}
      <dl class="kv" style="margin-top:1rem"><dt>Username</dt><dd class="mono">${u.username}</dd><dt>Temporary password</dt><dd class="mono" style="font-size:1.3rem;letter-spacing:.06em">${pw}</dd></dl>`),
    footer: String(html`<button class="btn" id="cp">${icon('copy')} Copy password</button><button class="btn btn-primary" data-close>Done</button>`),
    onMount: (dlg) => dlg.querySelector('#cp').addEventListener('click', async () => { if (await copyText(pw)) toast('Password copied.'); }),
  });

  function userForm(u) {
    const isNew = !u, me = u?.id === state.user.id;
    modal({
      title: isNew ? 'Add user' : `Edit ${u.username}`,
      body: String(html`<form id="uf" class="stack" novalidate>
        ${isNew ? html`<div class="field"><label for="u_un">Username <span class="req">*</span></label><input id="u_un" name="username" autocomplete="off" autocapitalize="none"><span class="hint">Letters, numbers, dot, dash, underscore.</span></div>` : ''}
        <div class="field"><label for="u_fn">Full name <span class="req">*</span></label><input id="u_fn" name="full_name" value="${u?.full_name || ''}" autocomplete="off"></div>
        <div class="field"><label for="u_em">Email <span class="req">*</span></label><input id="u_em" name="email" type="email" value="${u?.email || ''}" autocomplete="off"></div>
        <div class="field"><label for="u_ro">Role <span class="req">*</span></label><select id="u_ro" name="role" ${me ? 'disabled' : ''}>${state.meta.roles.map((r) => html`<option value="${r}" ${u?.role === r ? 'selected' : ''}>${cap(r)}</option>`)}</select><span class="hint" id="roleHint"></span></div>
        ${isNew ? '' : html`<label class="check"><input type="checkbox" name="is_active" ${u.is_active ? 'checked' : ''} ${me ? 'disabled' : ''}><span>Account is active</span></label>`}
        ${isNew ? html`<p class="muted small">A random temporary password is generated for the new user.</p>` : ''}</form>`),
      footer: String(html`<button class="btn" data-close>Cancel</button><button class="btn btn-primary" id="save">${isNew ? 'Create user' : 'Save changes'}</button>`),
      onMount(dlg, close) {
        const form = dlg.querySelector('#uf'), hint = dlg.querySelector('#roleHint');
        const showHint = () => { hint.textContent = ROLE_INFO[form.role.value]; }; showHint(); form.role.addEventListener('change', showHint);
        const save = () => withButton(dlg.querySelector('#save'), async () => {
          clearErrors(form); const d = formData(form);
          if (me) { d.role = u.role; d.is_active = true; }
          try {
            const r = isNew ? await api.post('/users', d) : await api.put(`/users/${u.id}`, { ...d, is_active: !!d.is_active });
            close(true); toast(isNew ? 'User created.' : 'User updated.'); await load();
            if (isNew) showTemp('User created', r.user, r.temporary_password);
          } catch (e) { if (e.status === 422) showErrors(form, e.errors); else throw e; }
        });
        dlg.querySelector('#save').addEventListener('click', save); form.addEventListener('submit', (e) => { e.preventDefault(); save(); });
        form.querySelector('input:not([type=checkbox])')?.focus();
      },
    });
  }

  async function load() {
    try { users = (await api.get('/users')).items; } catch (e) { list.innerHTML = String(empty(e.message, 'alert')); return; }
    list.innerHTML = String(html`<div class="table-wrap"><table class="table stack"><thead><tr><th>User</th><th>Role</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead><tbody>
      ${users.map((u) => html`<tr><td class="cell-main"><div class="person"><span class="avatar" style="background:${avatarColor(u.full_name)}">${initials(u.full_name)}</span><div><b>${u.full_name}</b><small>${u.username} · ${u.email}</small></div></div></td>
        <td data-label="Role"><span class="badge badge-role">${u.role}</span></td>
        <td data-label="Status">${!u.is_active ? badge('revoked', 'Disabled') : u.locked ? badge('warn', 'Locked') : u.must_change_password ? badge('pending', 'Temp password') : badge('active', 'Active')}</td>
        <td data-label="Last sign-in">${u.last_login_at ? ago(u.last_login_at) : html`<span class="muted">Never</span>`}</td>
        <td class="cell-actions right nowrap"><button class="btn btn-sm" data-edit="${u.id}">Edit</button>${u.locked ? html` <button class="btn btn-sm" data-unlock="${u.id}">Unlock</button>` : ''}
          <button class="btn btn-sm" data-reset="${u.id}">Reset password</button></td></tr>`)}</tbody></table></div>`);
    list.querySelectorAll('[data-edit]').forEach((b) => b.addEventListener('click', () => userForm(users.find((x) => x.id === +b.dataset.edit))));
    list.querySelectorAll('[data-unlock]').forEach((b) => b.addEventListener('click', () => withButton(b, async () => { await api.post(`/users/${b.dataset.unlock}/unlock`); toast('Account unlocked.'); await load(); })));
    list.querySelectorAll('[data-reset]').forEach((b) => b.addEventListener('click', async () => {
      const u = users.find((x) => x.id === +b.dataset.reset);
      if (!(await confirmDialog({ title: 'Reset password?', message: `Generate a new temporary password for ${u.full_name}? Their current password stops working.`, confirmText: 'Reset password', tone: 'danger' }))) return;
      await withButton(b, async () => { const r = await api.post(`/users/${u.id}/reset-password`); await load(); showTemp('Password reset', r.user, r.temporary_password); });
    }));
  }
  root.querySelector('#add').addEventListener('click', () => userForm(null));
  load();
}
