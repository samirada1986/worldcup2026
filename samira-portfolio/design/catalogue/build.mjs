// Mock-up of the "exhibition catalogue" direction, built from the site's own seed data (no new wording about the work).
// Run `npm run build:host` first, then `node design/catalogue/build.mjs` → dist/catalogue/*.html (self-contained).
import fs from 'node:fs';
const H = 'dist/host';
const j = (f) => JSON.parse(fs.readFileSync(`${H}/seed/${f}`, 'utf8'));
const site = j('site.json'), projects = ['documentary', 'conatus'].map((s) => j(`projects/${s}.json`));
const b64 = (f, type) => `data:${type};base64,${fs.readFileSync(`${H}/${f}`).toString('base64')}`;
const font = (name, file) => `@font-face{font-family:${name};src:url(${b64('assets/fonts/' + file, 'font/woff2')})}`;
const fonts = font('News', 'newsreader-latin.woff2') + font('DM', 'dm-sans-latin.woff2') + font('Vazir', 'vazirmatn-arabic.woff2');
const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');

for (const l of ['en', 'fa']) {
  const t = (o) => esc(o?.[l] || o?.en || '');
  const list = (o) => (o?.[l]?.length ? o[l] : o?.en ?? []);
  const fa = l === 'fa';
  const n = (i) => (fa ? String(i).padStart(2, '0').replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]) : String(i).padStart(2, '0'));
  const L = fa ? { works: 'آثار', about: 'درباره', cv: 'رزومه', contact: 'تماس', contents: 'فهرست', no: 'شماره', photos: 'عکس' }
               : { works: 'Works', about: 'About', cv: 'CV', contact: 'Contact', contents: 'Contents', no: 'No.', photos: 'photographs' };

  const css = `${fonts}
*{box-sizing:border-box;margin:0;padding:0}
:root{--paper:#f2f1ed;--ink:#101010;--stone:#55544f;--line:#c9c7c0}
body{background:var(--paper);color:var(--ink);font:15px/1.65 ${fa ? 'Vazir' : 'News'},serif}
.ui{font:12px/1.5 ${fa ? 'Vazir' : 'DM'},sans-serif;${fa ? '' : 'letter-spacing:.12em;text-transform:uppercase;'}color:var(--stone)}
a{color:inherit;text-decoration:none} img{display:block;width:100%;height:auto}
.wrap{max-width:1320px;margin:0 auto;padding:0 40px}
.g{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));column-gap:24px}
header{position:sticky;top:0;z-index:5;background:var(--paper);border-bottom:1px solid var(--ink)}
header .g{align-items:baseline;padding-top:16px;padding-bottom:16px}
header .who{grid-column:1/4;font-size:19px} header .where{grid-column:4/8} header nav{grid-column:8/13;display:flex;gap:28px;justify-content:flex-end}
.rule{border-top:1px solid var(--line);padding:28px 0 56px}
.strong{border-top:1px solid var(--ink)}
.no{font:300 88px/1 ${fa ? 'Vazir' : 'News'},serif}
h1,h2{font-weight:${fa ? 300 : 300};line-height:1.15}
h1{font-size:52px} h2{font-size:30px}
.side{grid-column:1/4}.main{grid-column:4/13}.text{grid-column:4/10}.facts{grid-column:10/13}
.text p+p{margin-top:12px}
dl div{border-top:1px solid var(--line);padding:10px 0} dd{margin-top:2px}
.toc a{display:grid;grid-template-columns:repeat(9,minmax(0,1fr));column-gap:24px;border-top:1px solid var(--line);padding:14px 0;align-items:baseline}
.toc a>:nth-child(1){grid-column:1}.toc a>:nth-child(2){grid-column:2/6;font-size:24px}.toc a>:nth-child(3){grid-column:6/10}
.plate{border-top:1px solid var(--line);padding:24px 0 72px}
.plate .entry{grid-column:1/4} .plate figure{grid-column:4/13}
.entry b{display:block;font:300 40px/1 ${fa ? 'Vazir' : 'News'},serif;margin-bottom:12px}
.sheet{grid-column:4/13;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));column-gap:24px;row-gap:40px;align-items:end}
.sheet figcaption{border-top:1px solid var(--line);margin-top:10px;padding-top:8px}
.sheet .box{display:flex;align-items:flex-end;justify-content:center}
footer{border-top:1px solid var(--ink);padding:24px 0 48px} footer .g{padding-top:0}
@media(max-width:760px){
 .wrap{padding:0 20px}
 header .who{grid-column:1/13} header .where{display:none} header nav{grid-column:1/13;justify-content:flex-start;gap:24px;margin-top:8px}
 .side,.main,.text,.facts,.plate .entry,.plate figure,.sheet{grid-column:1/13}
 .no{font-size:56px} h1{font-size:38px} .facts{margin-top:24px}
 .plate{padding-bottom:40px} .plate figure{order:-1;margin-bottom:14px} .entry b{font-size:28px;margin-bottom:4px}
 .sheet{grid-template-columns:repeat(2,minmax(0,1fr));column-gap:12px;margin-top:16px}
 .toc a{display:block}.toc a>*{display:block} .plate-label{margin-bottom:20px}
}`;

  const page = (body) => `<!doctype html><html lang="${l}" dir="${fa ? 'rtl' : 'ltr'}"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${t(site.name)}</title><style>${css}</style>
<header><div class="wrap g"><a class="who" href="home-${l}.html">${t(site.name)}</a><span class="ui where">${t(site.role)}</span><nav class="ui"><a href="home-${l}.html#contents">${L.works}</a><a href="#">${L.about}</a><a href="#">${L.cv}</a><a href="#">${L.contact}</a></nav></div></header>
<main class="wrap">${body}</main><footer><div class="wrap g ui"><span class="side">${t(site.name)}</span><span class="main">${t(site.location)}</span></div></footer></html>`;

  const img = (im) => `<img src="${b64(im.src, 'image/jpeg')}" alt="${t(im.alt)}" style="max-width:${im.w}px">`;
  const facts = (p) => `<dl class="ui">${[p.year, p.medium].map((v) => t(v)).filter(Boolean).map((v) => `<div>${v}</div>`).join('')}<div>${n(p.images.length).replace(/^[0۰]/, '')} ${L.photos}</div></dl>`;

  // Home: cover plate, then the table of contents and the artist.
  const lead = projects[0];
  fs.mkdirSync('dist/catalogue', { recursive: true });
  fs.writeFileSync(`dist/catalogue/home-${l}.html`, page(`
<section class="g" style="padding:32px 0 56px"><div class="side plate-label"><div class="no">${n(1)}</div><h2>${t(lead.title)}</h2><p class="ui">${t(lead.kicker)}</p></div><figure class="main">${img(lead.images[0])}</figure></section>
<section class="g rule strong" id="contents"><h2 class="side ui">${L.contents}</h2><div class="main toc">${projects.map((p, i) => `<a href="${p.title.en.toLowerCase()}-${l}.html"><span>${n(i + 1)}</span><span>${t(p.title)}</span><span class="ui">${[t(p.year), t(p.medium)].filter(Boolean).join(' · ')}</span></a>`).join('')}</div></section>
<section class="g rule strong"><h2 class="side ui">${L.about}</h2><div class="text"><p>${esc(list(site.biography)[0])}</p></div><div class="facts ui"><div>${t(site.location)}</div><div>${esc(site.email)}</div></div></section>`));

  projects.forEach((p, k) => {
    // Chapters start where a photograph carries a chapter note.
    const ch = [];
    p.images.forEach((im, i) => { const note = list(im.text); if (note.length || !ch.length) ch.push({ note, items: [] }); ch.at(-1).items.push({ im, no: i + 1 }); });
    const named = ch.filter((c) => c.note.length);
    const entry = (x) => `<div class="entry"><b>${n(x.no)}</b><p>${t(x.im.caption)}</p><p class="ui">${t(p.title)}</p></div>`;
    const single = (x) => `<article class="g plate">${entry(x)}<figure>${img(x.im)}</figure></article>`;
    const sheet = (xs) => `<div class="g plate"><div class="entry"><b>${n(xs[0].no)}–${n(xs.at(-1).no)}</b><p class="ui">${t(p.title)}</p></div><div class="sheet">${xs.map((x) => `<figure><div class="box">${img(x.im)}</div><figcaption class="ui">${n(x.no)}${x.im.caption?.[l] ? ' — ' + t(x.im.caption) : ''}</figcaption></figure>`).join('')}</div></div>`;
    // Upright studies are hung together on one sheet; wide works get a page each.
    const plates = (items) => { let out = '', run = []; const flush = () => { if (run.length > 1) out += sheet(run); else if (run.length) out += single(run[0]); run = []; };
      for (const x of items) { if (x.im.w / x.im.h < 1.05) run.push(x); else { flush(); out += single(x); } } flush(); return out; };
    fs.writeFileSync(`dist/catalogue/${p.title.en.toLowerCase()}-${l}.html`, page(`
<section class="g" style="padding:40px 0 48px"><div class="side no">${n(k + 1)}</div><div class="text"><h1>${t(p.title)}</h1>${list(p.intro).map((x) => `<p style="margin-top:16px">${esc(x)}</p>`).join('')}</div><div class="facts">${facts(p)}</div></section>
${named.length ? `<section class="g rule strong"><h2 class="side ui">${L.contents}</h2><div class="main toc">${named.map((c) => `<a href="#c${ch.indexOf(c)}"><span class="ui">${n(c.items[0].no)}–${n(c.items.at(-1).no)}</span><span>${esc(c.note[0])}</span><span></span></a>`).join('')}</div></section>` : ''}
${ch.map((c, i) => `${c.note.length ? `<section class="g rule strong" id="c${i}"><h2 class="side">${esc(c.note[0])}</h2><div class="text">${c.note.slice(1).map((x) => `<p>${esc(x)}</p>`).join('')}</div></section>` : ''}${plates(c.items)}`).join('')}`));
  });
}
console.log('ok');
