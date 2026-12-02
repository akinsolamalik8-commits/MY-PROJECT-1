/* Dependency-free SVG charts. */
import { raw, esc, num } from './util.js';

const COLORS = ['var(--c1)', 'var(--c2)', 'var(--c3)', 'var(--c4)', 'var(--c5)'];

/** Vertical bars. data: [{label, count}] */
export function barChart(data, { height = 220 } = {}) {
  const W = 620, H = height, padL = 34, padB = 26, padT = 18, padR = 8;
  const max = Math.max(1, ...data.map((d) => d.count));
  const nice = Math.ceil(max / 4) * 4 || 4;
  const bw = (W - padL - padR) / data.length;
  let g = '';
  for (let i = 0; i <= 4; i++) {
    const y = padT + (H - padT - padB) * (1 - i / 4);
    g += `<line class="grid-line" x1="${padL}" x2="${W - padR}" y1="${y}" y2="${y}"/><text x="${padL - 6}" y="${y + 4}" text-anchor="end">${Math.round((nice * i) / 4)}</text>`;
  }
  data.forEach((d, i) => {
    const h = ((H - padT - padB) * d.count) / nice, x = padL + i * bw + bw * 0.18, w = bw * 0.64, y = H - padB - h;
    g += `<rect class="bar" x="${x}" y="${y}" width="${w}" height="${Math.max(h, 0)}" rx="4"><title>${esc(d.label)}: ${d.count}</title></rect>`;
    if (d.count > 0 && data.length <= 12) g += `<text class="val" x="${x + w / 2}" y="${y - 5}" text-anchor="middle">${d.count}</text>`;
    g += `<text x="${x + w / 2}" y="${H - 8}" text-anchor="middle">${esc(d.label)}</text>`;
  });
  return raw(`<svg class="chart" viewBox="0 0 ${W} ${H}" role="img" aria-label="Bar chart">${g}</svg>`);
}

/** Donut + legend. data: [{label, value}] */
export function donut(data, { centerLabel = 'Total' } = {}) {
  const total = data.reduce((s, d) => s + d.value, 0), R = 52, C = 2 * Math.PI * R;
  let off = 0, seg = '';
  data.forEach((d, i) => {
    const len = total ? (d.value / total) * C : 0;
    seg += `<circle r="${R}" cx="70" cy="70" fill="none" stroke="${COLORS[i % COLORS.length]}" stroke-width="20" stroke-dasharray="${len} ${C - len}" stroke-dashoffset="${-off}" transform="rotate(-90 70 70)"><title>${esc(d.label)}: ${d.value}</title></circle>`;
    off += len;
  });
  const legend = data.map((d, i) => `<li><i style="background:${COLORS[i % COLORS.length]}"></i>${esc(d.label)}<b>${num(d.value)}${total ? ` <span class="muted small">(${Math.round((d.value / total) * 100)}%)</span>` : ''}</b></li>`).join('');
  return raw(`<div class="donut-wrap"><svg viewBox="0 0 140 140" width="150" height="150" role="img" aria-label="Donut chart">
    <circle r="${R}" cx="70" cy="70" fill="none" stroke="var(--line)" stroke-width="20"/>${seg}
    <text x="70" y="68" text-anchor="middle" style="font-size:20px;font-weight:800;fill:var(--ink)">${num(total)}</text>
    <text x="70" y="84" text-anchor="middle" style="font-size:10px;fill:var(--muted)">${esc(centerLabel)}</text></svg><ul class="legend">${legend}</ul></div>`);
}

/** Horizontal bars (HTML). data: [{label, count}] */
export function hbars(data) {
  const max = Math.max(1, ...data.map((d) => d.count));
  if (!data.length) return raw('<p class="muted">No data yet.</p>');
  return raw(data.map((d) => `<div class="hbar"><span title="${esc(d.label)}" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${esc(d.label)}</span><div class="track"><i style="width:${(d.count / max) * 100}%"></i></div><b>${num(d.count)}</b></div>`).join(''));
}
