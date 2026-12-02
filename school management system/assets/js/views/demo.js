import { api } from '../api.js';
import { html, icon, copyText } from '../util.js';
import { toast, empty, alertBox, withButton } from '../ui.js';

export const title = 'Demo pack';

export async function mount(root) {
  const draw = async (ran) => {
    let r; try { r = await api.get('/demo/scenarios', ran ? { run: 1 } : {}); } catch (e) { root.innerHTML = String(html`<div class="card">${empty(e.message, 'alert')}</div>`); return; }
    const list = r.scenarios, groups = [...new Set(list.map((s) => s.group))];
    const ok = list.filter((s) => s.actual === s.expected).length;
    root.innerHTML = String(html`<div class="page-head"><div><h1>Defence demo pack</h1><p>Ready-made numbers to demonstrate to your HOD and supervisors. Each shows what the system should answer and <b>why</b>. "Run all" asks the live system and compares the answer with the prediction.</p></div>
      <div class="row"><button class="btn btn-primary" id="runAll">${icon('check')} Run all scenarios now</button><a class="btn" href="#/lab">${icon('calculator')} Open the Lab</a></div></div>
      ${alertBox('info', html`All people and numbers are invented demonstration data. This page exists only while <code>demo_mode</code> is <b>true</b>.`, 'info')}
      ${ran ? html`<div class="card score" style="margin:1rem 0;border-left:5px solid var(--primary)"><div class="card-body"><b style="font-size:1.4rem">${ok} / ${list.length}</b> scenarios behaved exactly as predicted ${ok === list.length ? '🎉' : '- check the red ones'}.</div></div>` : ''}
      ${groups.map((g) => html`<h2 style="margin:1.4rem 0 .6rem">${g}</h2><div class="grid grid-2">${list.filter((s) => s.group === g).map((s) => html`<section class="card scn"><div class="card-body">
        <div class="row" style="justify-content:space-between;align-items:flex-start"><h3>${s.title}</h3><span class="chip">expect: ${s.expected_label}</span></div>
        <div class="scn-num mono">${s.input}</div><p class="small" style="margin:.6rem 0">${s.why}</p>
        ${ran ? html`<div class="live small ${s.actual === s.expected ? 'ok' : 'bad'}">${icon(s.actual === s.expected ? 'checkCircle' : 'xCircle')} System answered: <b>${s.actual_label}</b> ${s.actual === s.expected ? '- as expected' : `(expected ${s.expected_label})`}</div>` : ''}
        <button class="btn btn-sm" data-copy="${s.copy}">${icon('copy')} Copy</button></div></section>`)}</div>`)}`);
    root.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', async () => { if (await copyText(b.dataset.copy)) toast('Copied.'); }));
    root.querySelector('#runAll').addEventListener('click', (e) => withButton(e.currentTarget, () => draw(true)));
  };
  await draw(false);
}
