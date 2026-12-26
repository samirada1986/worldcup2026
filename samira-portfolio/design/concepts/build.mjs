// Three homepage concepts as self-contained HTML files (fonts and photographs inlined).
//   node design/concepts/build.mjs   →   dist/concepts/{1-dark-gallery,2-artbook,3-archive}.html
// Fonts: npm i --no-save @fontsource/instrument-serif @fontsource-variable/instrument-sans
import { readFileSync, writeFileSync, mkdirSync } from "node:fs";
import sharp from "sharp";

const ROOT = new URL("../../", import.meta.url).pathname;
const OUT = ROOT + "dist/concepts";
mkdirSync(OUT, { recursive: true });
const project = JSON.parse(readFileSync(ROOT + "src/content/projects/documentary.json", "utf8"));

const plates = [];
for (const im of project.images) {
  const { data, info } = await sharp(ROOT + "public" + im.src).resize({ width: 1300, withoutEnlargement: true })
    .jpeg({ quality: 80, mozjpeg: true }).toBuffer({ resolveWithObject: true });
  plates.push({ src: "data:image/jpeg;base64," + data.toString("base64"), w: info.width, h: info.height, alt: im.alt });
}

const font = (family, file, extra = "") =>
  `@font-face{font-family:'${family}';src:url(data:font/woff2;base64,${readFileSync(ROOT + "node_modules/" + file).toString("base64")}) format('woff2');font-display:swap;${extra}}`;
const F = {
  newsreader: font("Newsreader", "@fontsource-variable/newsreader/files/newsreader-latin-wght-normal.woff2", "font-weight:200 800;"),
  dm: font("DM Sans", "@fontsource-variable/dm-sans/files/dm-sans-latin-wght-normal.woff2", "font-weight:100 1000;"),
  serif: font("Instrument Serif", "@fontsource/instrument-serif/files/instrument-serif-latin-400-normal.woff2"),
  sans: font("Instrument Sans", "@fontsource-variable/instrument-sans/files/instrument-sans-latin-standard-normal.woff2", "font-weight:400 700;font-stretch:75% 100%;"),
  fa: font("Vazirmatn", "@fontsource-variable/vazirmatn/files/vazirmatn-arabic-wght-normal.woff2", "font-weight:100 900;unicode-range:U+0600-06FF,U+200C-200E,U+FB50-FDFF,U+FE70-FEFF;"),
};

const text = {
  en: { name: "Samira Dadashi", role: "Visual artist & photographer", place: "Tehran, Iran", lede: "People and their surroundings; everyday moments and lived experience.",
    works: "Works", about: "About", journal: "Journal", contact: "Contact", single: "Single", index: "Index", prev: "Previous", next: "Next", plate: "Plate",
    project: "Documentary", medium: "Photography", mediumLabel: "Medium", contents: "Contents", record: "Photograph", series: "Series", other: "فارسی", skip: "Skip to photographs",
    soon: "This page is designed after you choose a concept.", view: "View mode" },
  fa: { name: "سمیرا داداشی", role: "هنرمند تجسمی و عکاس", place: "تهران، ایران", lede: "انسان و محیط پیرامونش؛ لحظه‌های روزمره و تجربه‌های زیسته.",
    works: "آثار", about: "درباره", journal: "یادداشت‌ها", contact: "تماس", single: "تک‌عکس", index: "فهرست", prev: "قبلی", next: "بعدی", plate: "تصویر",
    project: "مستند", medium: "عکاسی", mediumLabel: "شیوه", contents: "فهرست", record: "عکس", series: "مجموعه", other: "EN", skip: "رفتن به عکس‌ها",
    soon: "این صفحه بعد از انتخاب کانسپت طراحی می‌شود.", view: "حالت نمایش" },
};

// Behaviour shared by all three: one current photograph, two views, keyboard, swipe, back button, two languages.
const runtime = `
const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>[...r.querySelectorAll(s)];
let lang='en', i=0;
const num=n=>{const s=String(n).padStart(2,'0');return lang==='fa'?s.replace(/\\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d]):s};
function paint(){
  const t=T[lang];
  $$('[data-t]').forEach(e=>e.textContent=t[e.dataset.t]);
  $$('[data-label]').forEach(e=>e.setAttribute('aria-label',t[e.dataset.label]));
  $$('[data-photo]').forEach(img=>{img.src=P[i].src;img.width=P[i].w;img.height=P[i].h;img.alt=P[i].alt[lang];
    img.classList.remove('in');void img.offsetWidth;img.classList.add('in');});
  $$('[data-desc]').forEach(e=>e.textContent=P[i].alt[lang]);
  $$('[data-count]').forEach(e=>e.textContent=num(i+1)+(lang==='fa'?' از ':' / ')+num(P.length));
  $$('[data-no]').forEach(e=>e.textContent=num(i+1));
  $$('[data-n]').forEach(e=>e.textContent=num(+e.dataset.n+1));
  $$('[data-alt]').forEach(e=>{const a=P[+e.dataset.alt].alt[lang];e.tagName==='IMG'?e.alt=a:e.textContent=a});
  $$('[data-go]').forEach(e=>e.setAttribute('aria-current',String(+e.dataset.go===i)));
}
const go=n=>{i=(n+P.length)%P.length;paint()};
function view(v){document.body.dataset.view=v;$$('[data-view-btn]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.viewBtn===v)))}
const setView=v=>{if(document.body.dataset.view===v)return;view(v);if(v==='index')history.pushState({v},'','#index');else history.pushState({v},'','#')};
addEventListener('popstate',()=>view(location.hash==='#index'?'index':'single'));
document.addEventListener('click',e=>{
  const b=e.target.closest('button,a');if(!b)return;
  if(b.dataset.go!==undefined){i=+b.dataset.go;paint();if(b.closest('[data-grid]')){setView('single');$('[data-view-btn="single"]').focus()}}
  else if(b.dataset.step)go(i+ +b.dataset.step);
  else if(b.dataset.viewBtn)setView(b.dataset.viewBtn);
  else if(b.hasAttribute('data-lang')){lang=lang==='en'?'fa':'en';document.documentElement.lang=lang;document.documentElement.dir=lang==='fa'?'rtl':'ltr';paint()}
  else if(b.hasAttribute('data-works')){e.preventDefault();setView('index')}
  else if(b.hasAttribute('data-soon')){e.preventDefault();const n=$('[data-note]');n.hidden=false;n.textContent=T[lang].soon;clearTimeout(n.t);n.t=setTimeout(()=>n.hidden=true,2600)}
});
addEventListener('keydown',e=>{
  if(e.altKey||e.ctrlKey||e.metaKey||document.body.dataset.view!=='single')return;
  const fwd=lang==='fa'?'ArrowLeft':'ArrowRight', back=lang==='fa'?'ArrowRight':'ArrowLeft';
  if(e.key===fwd){e.preventDefault();go(i+1)} else if(e.key===back){e.preventDefault();go(i-1)}
});
let x=null;const stage=$('[data-stage]');
stage.addEventListener('touchstart',e=>x=e.touches[0].clientX,{passive:true});
stage.addEventListener('touchend',e=>{if(x===null)return;const d=e.changedTouches[0].clientX-x;x=null;if(Math.abs(d)>40)go(i+((d<0)!==(lang==='fa')?1:-1))},{passive:true});
view(location.hash==='#index'?'index':'single');paint();`;

const base = `
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%}
body{-webkit-font-smoothing:antialiased;line-height:1.5}
button,a{font:inherit;color:inherit;background:none;border:0;cursor:pointer;text-decoration:none}
button,nav a{min-height:44px;min-width:44px;display:inline-flex;align-items:center;justify-content:center}
:focus-visible{outline:2px solid currentColor;outline-offset:3px}
img{display:block}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}
.sr:focus{width:auto;height:auto;clip-path:none;z-index:9;top:8px;inset-inline-start:8px;padding:8px 12px;background:Canvas;color:CanvasText}
body[data-view=single] [data-grid]{display:none!important}
body[data-view=index] [data-single]{display:none!important}
.in{animation:in .45s ease both}@keyframes in{from{opacity:0}}
@media (prefers-reduced-motion:reduce){.in{animation:none}}
.note{position:fixed;bottom:12px;left:50%;transform:translateX(-50%);padding:10px 16px;width:max-content;max-width:92vw;font-size:13px;z-index:8}
html[lang=fa] body,html[lang=fa] body *{font-family:'Vazirmatn',sans-serif!important;letter-spacing:0!important;font-stretch:100%!important}
[hidden]{display:none!important}`;

const nav = (cls, numbered = false) => `<nav class="${cls}" aria-label="Main">${["works", "about", "journal", "contact"]
  .map((k, n) => `<a href="#${k}" ${k === "works" ? "data-works" : "data-soon"}>${numbered ? `<i data-n="${n}">0${n + 1}</i>` : ""}<span data-t="${k}"></span></a>`).join("")}<button type="button" data-lang data-t="other"></button></nav>`;
const toggle = (cls) => `<div class="${cls}" role="group" data-label="view">${["single", "index"].map((v) => `<button type="button" data-view-btn="${v}" data-t="${v}"></button>`).join("")}</div>`;
const thumb = (k) => `<img src="${plates[k].src}" width="${plates[k].w}" height="${plates[k].h}" alt="" data-alt="${k}">`;

function page(file, title, fonts, css, body) {
  const html = `<!DOCTYPE html><html lang="en" dir="ltr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${title}</title><style>${fonts}${base}${css}</style></head>
<body data-view="single"><a class="sr" href="#photos" data-t="skip"></a>${body}<p class="note" data-note role="status" hidden></p>
<script>const P=${JSON.stringify(plates.map((p) => ({ src: p.src, w: p.w, h: p.h, alt: p.alt })))},T=${JSON.stringify(text)};${runtime}</script></body></html>`;
  writeFileSync(`${OUT}/${file}.html`, html);
}

/* ── 01  Dark gallery: one work on a charcoal wall ── */
page("1-dark-gallery", "01 Dark Gallery — Samira Dadashi", F.newsreader + F.dm + F.fa, `
:root{--bg:#101010;--ink:#F2F1ED;--mute:#9b9a96;--line:#2c2c2b}
body{background:var(--bg);color:var(--ink);font-family:'DM Sans',sans-serif;font-size:13px;display:grid;grid-template-rows:auto 1fr auto;height:100dvh;padding:0 40px}
header{display:flex;justify-content:space-between;align-items:center;min-height:88px;gap:24px}
h1{font:400 21px/1.2 'Newsreader',serif}h1 small{display:block;font:400 11px/1.6 'DM Sans';color:var(--mute);letter-spacing:.14em;text-transform:uppercase}
nav{display:flex;gap:28px;color:var(--mute)}nav a:hover,nav button:hover{color:var(--ink)}
main{min-height:0;position:relative}
[data-single]{position:absolute;inset:4vh 12%;display:flex;align-items:center;justify-content:center}
[data-single] img{max-width:100%;max-height:100%;width:auto;height:100%;object-fit:contain}
footer{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;min-height:88px;gap:12px}
[data-count]{font-variant-numeric:tabular-nums;letter-spacing:.14em;color:var(--mute)}
.toggle{display:flex;gap:4px}.toggle button{padding:0 14px;color:var(--mute);border-bottom:1px solid transparent}
.toggle button[aria-pressed=true]{color:var(--ink);border-color:var(--ink)}
.step{display:flex;justify-content:flex-end;gap:16px}
body[data-view=index] .step,body[data-view=index] [data-count]{visibility:hidden}
[data-grid]{height:100%;overflow:auto;display:grid;grid-template-columns:repeat(4,1fr);gap:32px;align-content:center;padding:8px}
[data-grid] button{display:block;aspect-ratio:1;position:relative}
[data-grid] img{position:absolute;inset:0;width:100%;height:calc(100% - 28px);object-fit:contain}
[data-grid] b{position:absolute;bottom:0;inset-inline:0;font-weight:400;color:var(--mute);letter-spacing:.14em}
.note{background:var(--ink);color:var(--bg)}
@media (max-width:760px){body{padding:0 20px}header{flex-direction:column;align-items:stretch;gap:0;padding-top:16px}nav{justify-content:space-between;gap:0;border-bottom:1px solid var(--line)}
[data-single]{inset:16px 0}[data-single] img{width:100%;height:auto}
footer{grid-template-columns:1fr 1fr;min-height:120px;row-gap:4px}.toggle{grid-column:1/-1;grid-row:1;justify-content:center}
[data-grid]{grid-template-columns:repeat(2,1fr);gap:16px;align-content:start}[data-grid] button{aspect-ratio:5/4}}`,
`<header><h1><span data-t="name"></span><small data-t="role"></small></h1>${nav("")}</header>
<main id="photos" data-stage><div data-single><img data-photo></div>
<div data-grid>${plates.map((_, k) => `<button type="button" data-go="${k}">${thumb(k)}<b data-n="${k}"></b></button>`).join("")}</div></main>
<footer><span data-count aria-live="polite"></span>${toggle("toggle")}<div class="step"><button type="button" data-step="-1" data-t="prev"></button><button type="button" data-step="1" data-t="next"></button></div></footer>`);

/* ── 02  Artbook: a spread — text on the left page, one plate on the right ── */
page("2-artbook", "02 Contemporary Artbook — Samira Dadashi", F.serif + F.dm + F.fa, `
:root{--bg:#F2F1ED;--ink:#141413;--mute:#5f5e59;--line:#cfcdc5}
body{background:var(--bg);color:var(--ink);font-family:'DM Sans',sans-serif;font-size:13px}
.book{display:grid;grid-template-columns:repeat(12,1fr);column-gap:24px;height:100dvh;padding:0 48px}
.verso{grid-column:1/5;display:flex;flex-direction:column;padding:40px 24px 28px 0;border-inline-end:1px solid var(--line);min-height:0}
.recto{grid-column:5/13;display:flex;flex-direction:column;min-height:0;padding:40px 0 28px 40px}
html[dir=rtl] .recto{padding:40px 40px 28px 0}html[dir=rtl] .verso{padding:40px 0 28px 24px}
h1{font:400 40px/1.05 'Instrument Serif',serif}.role{color:var(--mute);margin-top:8px}
.lede{font:400 22px/1.4 'Instrument Serif',serif;margin-top:40px;max-width:20em}
nav{display:flex;flex-direction:column;align-items:stretch;margin-top:auto;border-top:1px solid var(--ink)}
nav a,nav button{justify-content:flex-start;border-bottom:1px solid var(--line);font:400 20px 'Instrument Serif',serif}
.plate{flex:1;min-height:0;position:relative}
.plate img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain}
.cap{display:grid;grid-template-columns:auto 1fr auto;gap:24px;align-items:center;padding-top:20px}
.cap em{font:400 17px/1.35 'Instrument Serif',serif;font-style:normal;max-width:34em}
.cap b{font-weight:400;font-variant-numeric:tabular-nums;color:var(--mute)}
.turn{display:flex;gap:8px}
.bar{display:flex;justify-content:flex-end;gap:4px;margin-bottom:16px}.bar button{padding:0 12px;color:var(--mute)}
.bar button[aria-pressed=true]{color:var(--ink);text-decoration:underline;text-underline-offset:6px}
[data-single]{flex:1;display:flex;flex-direction:column;min-height:0}
[data-grid]{flex:1;overflow:auto;list-style:none;border-top:1px solid var(--ink)}
[data-grid] button{width:100%;display:grid;grid-template-columns:48px 112px 1fr;gap:24px;text-align:start;padding:10px 0;border-bottom:1px solid var(--line)}
[data-grid] img{width:112px;height:76px;object-fit:contain}
[data-grid] b{font-weight:400;color:var(--mute)}[data-grid] span{font:400 17px/1.35 'Instrument Serif',serif}
.note{background:var(--ink);color:var(--bg)}
@media (max-width:760px){html,body{height:auto}.book{display:flex;flex-direction:column;height:auto;min-height:100dvh;padding:0 20px}
.verso,.recto{display:contents}header{order:1;padding-top:24px}h1{font-size:34px}
.recto>*{order:2}.lede{order:3;margin-top:28px}nav{order:4;margin:28px 0 24px}
.bar{margin:16px 0 0;justify-content:flex-start}[data-single]{flex:none}.plate{flex:none;height:auto}.plate img{position:static;height:auto}
.cap{grid-template-columns:1fr auto;gap:8px 16px}.cap em{grid-column:1/-1;grid-row:1;min-height:3em}
[data-grid] button{grid-template-columns:28px 88px 1fr;gap:12px}[data-grid] img{width:88px;height:60px}}`,
`<div class="book"><div class="verso"><header><h1 data-t="name"></h1><p class="role"><span data-t="role"></span> · <span data-t="place"></span></p></header>
<p class="lede" data-t="lede"></p>${nav("")}</div>
<main class="recto" id="photos" data-stage>${toggle("bar")}
<div data-single><div class="plate"><img data-photo></div><div class="cap"><b><span data-t="plate"></span> <span data-no></span></b><em data-desc aria-live="polite"></em>
<div class="turn"><button type="button" data-step="-1" data-t="prev"></button><button type="button" data-step="1" data-t="next"></button></div></div></div>
<ul data-grid>${plates.map((_, k) => `<li><button type="button" data-go="${k}"><b data-n="${k}"></b>${thumb(k)}<span data-alt="${k}"></span></button></li>`).join("")}</ul></main></div>`);

/* ── 03  Archive: a ruled catalogue — choose a record, the photograph answers ── */
page("3-archive", "03 Avant-Garde Archive — Samira Dadashi", F.sans + F.fa, `
:root{--bg:#101010;--ink:#F2F1ED;--mute:#a3a29d;--line:#3a3a38}
body{background:var(--bg);color:var(--ink);font-family:'Instrument Sans',sans-serif;font-size:13px}
.sheet{display:grid;grid-template-columns:repeat(12,1fr);grid-template-rows:auto 1fr;height:100dvh}
header{grid-column:1/-1;display:grid;grid-template-columns:repeat(12,1fr);border-bottom:2px solid var(--ink)}
h1{grid-column:1/5;padding:18px 24px;font:600 34px/1 'Instrument Sans';font-stretch:75%;text-transform:uppercase;letter-spacing:.01em;border-inline-end:1px solid var(--line)}
h1 small{display:block;font:400 12px/1.6 'Instrument Sans';color:var(--mute);text-transform:none;margin-top:6px}
nav{grid-column:5/13;display:grid;grid-template-columns:repeat(4,1fr) auto}
nav a,nav button{justify-content:flex-start;align-items:flex-end;padding:0 16px 14px;gap:10px;border-inline-end:1px solid var(--line);text-transform:uppercase;font-stretch:75%;font-size:17px;font-weight:600}
nav button{border:0}nav a:hover,nav button:hover{background:var(--ink);color:var(--bg)}
nav i{font:400 11px 'Instrument Sans';font-style:normal;align-self:flex-start;padding-top:14px}
.list{grid-column:1/5;overflow:auto;border-inline-end:1px solid var(--line);list-style:none}
.list button{width:100%;display:grid;grid-template-columns:40px 1fr;gap:12px;align-items:center;text-align:start;padding:10px 24px;min-height:56px;height:12.5%;border-bottom:1px solid var(--line);color:var(--mute)}
.list li{display:contents}.list button[aria-current=true]{background:var(--ink);color:var(--bg)}
.list span{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
main{grid-column:5/13;display:flex;flex-direction:column;min-height:0}
.tools{display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--line);padding:0 16px;gap:12px}
.tools button{padding:0 12px;text-transform:uppercase;font-stretch:75%;font-weight:600;letter-spacing:.04em}
.tools button[aria-pressed=true]{background:var(--ink);color:var(--bg)}
[data-single]{flex:1;min-height:0;display:flex;flex-direction:column}
.plate{flex:1;position:relative;margin:32px}
.plate img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain}
.meta{display:grid;grid-template-columns:1fr 1fr 1fr auto;border-top:1px solid var(--line)}
.meta>dl{padding:12px 16px;border-inline-end:1px solid var(--line)}.meta dt{color:var(--mute);font-size:11px;text-transform:uppercase;letter-spacing:.08em}
.meta .step{display:flex;border:0;padding:0}.step button{padding:0 20px;font-size:20px}.step button+button{border-inline-start:1px solid var(--line)}
html[dir=rtl] .step span{display:inline-block;transform:scaleX(-1)}
[data-grid]{flex:1;overflow:auto;display:grid;grid-template-columns:repeat(3,1fr);align-content:start}
[data-grid] button{display:block;position:relative;aspect-ratio:4/3;border-bottom:1px solid var(--line);border-inline-end:1px solid var(--line)}
[data-grid] img{position:absolute;inset:36px 16px 16px;width:calc(100% - 32px);height:calc(100% - 52px);object-fit:contain}
[data-grid] b{position:absolute;top:10px;inset-inline-start:16px;font-weight:600}
body[data-view=index] .list{display:none}body[data-view=index] main{grid-column:1/-1}body[data-view=index] [data-grid]{grid-template-columns:repeat(4,1fr)}
.note{background:var(--ink);color:var(--bg)}
@media (max-width:760px){html,body{height:auto}.sheet{display:flex;flex-direction:column;height:auto}
header{display:block}h1{border:0;border-bottom:1px solid var(--line);padding:16px 20px;font-size:40px}
nav{grid-template-columns:repeat(5,1fr)}nav a,nav button{justify-content:center;padding:0 2px 10px;font-size:14px}nav i{display:none}nav button{align-items:flex-end}
main{order:2}.list{order:3}.plate{flex:none;margin:16px 20px}.plate img{position:static;height:auto}
.meta{grid-template-columns:1fr 1fr auto}.meta .series{display:none}.list button{padding:10px 20px;height:auto}
[data-grid],body[data-view=index] [data-grid]{grid-template-columns:repeat(2,1fr)}}`,
`<div class="sheet"><header><h1><span data-t="name"></span><small><span data-t="role"></span> — <span data-t="place"></span></small></h1>${nav("", true)}</header>
<ol class="list" data-single>${plates.map((_, k) => `<li><button type="button" data-go="${k}"><b data-n="${k}"></b><span data-alt="${k}"></span></button></li>`).join("")}</ol>
<main id="photos" data-stage><div class="tools">${toggle("")}<span data-count aria-live="polite"></span></div>
<div data-single><div class="plate"><img data-photo></div><div class="meta"><dl><dt data-t="record"></dt><dd data-no></dd></dl><dl class="series"><dt data-t="series"></dt><dd data-t="project"></dd></dl><dl><dt data-t="mediumLabel"></dt><dd data-t="medium"></dd></dl>
<div class="step"><button type="button" data-step="-1" data-label="prev"><span aria-hidden="true">←</span></button><button type="button" data-step="1" data-label="next"><span aria-hidden="true">→</span></button></div></div></div>
<div data-grid>${plates.map((_, k) => `<button type="button" data-go="${k}">${thumb(k)}<b data-n="${k}"></b></button>`).join("")}</div></main></div>`);

console.log("concepts written to dist/concepts");
