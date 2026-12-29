// Builds the PHP edition of the site: a folder and a zip that can be uploaded to any ordinary PHP host
// (cPanel / DirectAdmin), with its own admin panel at /admin. No Node.js or database is needed on the host.
//
//   npm run build:host   →   dist/host/  and  dist/samira-site-upload.zip
//
// Content comes from the same JSON files the Next.js site uses (src/content), so both editions start
// identical. Once the site is live on the host, its admin panel is the place to edit; the zip ships the
// content as seed/, which the site copies to data/ only on the first visit, so uploading a newer zip
// later never overwrites edits made in the admin.
import { cpSync, existsSync, mkdirSync, readFileSync, readdirSync, rmSync, statSync, writeFileSync, copyFileSync } from "node:fs";
import { join, extname, basename, dirname } from "node:path";
import { execFileSync } from "node:child_process";
import { createHash } from "node:crypto";
import sharp from "sharp";
import createJiti from "jiti";

const ROOT = new URL("..", import.meta.url).pathname;
const OUT = join(ROOT, "dist/host");
const ZIP = join(ROOT, "dist/samira-site-upload.zip");
const SRC = join(ROOT, "host");
const CONTENT = join(ROOT, "src/content");
const PUBLIC = join(ROOT, "public");

// Conatus was released on 26 Dec 2026. PUBLISH_CONATUS=false builds a package without it, and then
// no file in the package may mention it (the guard in step 6).
const PUBLISH_CONATUS = process.env.PUBLISH_CONATUS !== "false";
const PRIVATE_TERMS = [/conatus/i, /کوناتوس/, /cancer/i, /سرطان/, /tumou?r/i, /تومور/, /chemotherap/i];
const mentionsPrivate = (v) => !PUBLISH_CONATUS && PRIVATE_TERMS.some((re) => re.test(JSON.stringify(v)));

const mentionsConatus = (v) => PRIVATE_TERMS.some((re) => re.test(JSON.stringify(v)));
const readJson = (p) => JSON.parse(readFileSync(p, "utf8"));
const writeJson = (p, v) => {
  mkdirSync(dirname(p), { recursive: true });
  writeFileSync(p, JSON.stringify(v, null, 2) + "\n");
};
const id = (s) => createHash("sha1").update(s).digest("hex").slice(0, 10);

rmSync(OUT, { recursive: true, force: true });
rmSync(ZIP, { force: true });
mkdirSync(OUT, { recursive: true });

// 1. Code: everything in host/ except build-only sources.
cpSync(SRC, OUT, {
  recursive: true,
  filter: (p) => {
    const rel = p.slice(SRC.length);
    if (/^\/(src|data|seed|media)(\/|$)/.test(rel) || rel === "/tailwind.config.ts") return false; // build sources, local test data
    if (rel.startsWith("/admin/_private/") && rel !== "/admin/_private/.htaccess") return false; // never ship passwords or messages
    return true;
  },
});

// 2. Stylesheet, built from the same design tokens as the Next.js site.
execFileSync(join(ROOT, "node_modules/.bin/tailwindcss"),
  ["-c", join(SRC, "tailwind.config.ts"), "-i", join(SRC, "src/site.css"), "-o", join(OUT, "assets/site.css"), "--minify"],
  { cwd: ROOT, stdio: ["ignore", "ignore", "inherit"] });

// 3. Fonts (self-hosted; SIL Open Font License).
const fonts = [
  ["newsreader", "newsreader-latin-opsz-normal.woff2", "newsreader-latin.woff2"],
  ["dm-sans", "dm-sans-latin-wght-normal.woff2", "dm-sans-latin.woff2"],
  ["instrument-serif", "instrument-serif-latin-400-normal.woff2", "instrument-serif-latin.woff2", "@fontsource"],
  ["vazirmatn", "vazirmatn-arabic-wght-normal.woff2", "vazirmatn-arabic.woff2"],
  ["vazirmatn", "vazirmatn-latin-wght-normal.woff2", "vazirmatn-latin.woff2"],
];
mkdirSync(join(OUT, "assets/fonts"), { recursive: true });
for (const [pkg, from, to, scope = "@fontsource-variable"] of fonts) {
  copyFileSync(join(ROOT, "node_modules", scope, pkg, "files", from), join(OUT, "assets/fonts", to));
}
writeFileSync(join(OUT, "assets/fonts/LICENSES.txt"),
  "Instrument Serif, Newsreader, DM Sans and Vazirmatn are licensed under the SIL Open Font License 1.1 (https://openfontlicense.org).\n" +
  "Files from the Fontsource packages.\n");
copyFileSync(join(ROOT, "src/app/favicon.ico"), join(OUT, "favicon.ico"));

// 4. Photographs: copy as they are (never re-cropped or enlarged) and add a 640px copy for phones.
async function photo(publicSrc, destRel) {
  const from = join(PUBLIC, publicSrc);
  const to = join(OUT, destRel);
  mkdirSync(dirname(to), { recursive: true });
  copyFileSync(from, to);
  const meta = await sharp(from).metadata();
  const out = { src: destRel, w: meta.width, h: meta.height, sm: null };
  if (meta.width > 640) {
    const smRel = destRel.replace(/\.(jpe?g|png|webp)$/i, "-640.jpg");
    await sharp(from).resize({ width: 640 }).jpeg({ quality: 84, mozjpeg: true }).toFile(join(OUT, smRel));
    out.sm = smRel;
  }
  return out;
}

// 5. Content → seed/.
const settings = readJson(join(CONTENT, "data/settings.json"));
const about = readJson(join(CONTENT, "data/about.json"));
const journal = readJson(join(CONTENT, "data/journal.json"));

const pickPair = (o) => ({ en: o?.en ?? "", fa: o?.fa ?? "" });
// Paragraphs about unreleased work are left out of the package entirely (not just hidden).
const keep = (list) => (list ?? []).filter((t) => !mentionsPrivate(t));

const portraitImg = await photo("about/portrait-samira.jpg", "media/about/portrait-samira.jpg");
const site = {
  name: { en: "Samira Dadashi", fa: "سمیرا داداشی" },
  role: { en: "Visual artist & photographer", fa: "هنرمند تجسمی و عکاس" },
  location: { en: "Tehran, Iran", fa: "تهران، ایران" },
  email: settings.email,
  instagram: settings.instagram,
  home_lede: { en: "People and their surroundings; everyday moments and lived experience.", fa: "انسان و محیط پیرامونش؛ لحظه‌های روزمره و تجربه‌های زیسته." },
  works_intro: PUBLISH_CONATUS
    ? { en: "Conatus, an ongoing project, and documentary and street photography.", fa: "کوناتوس، پروژه‌ای در جریان، و عکاسیِ مستند و خیابانی." }
    : {
        en: "Documentary and street photography: people and their surroundings, everyday moments and lived experience.",
        fa: "عکاسیِ مستند و خیابانی: انسان و محیط پیرامونش، لحظه‌های روزمره و تجربه‌های زیسته.",
      },
  contact_intro: {
    en: "For exhibitions, commissions, writing or studio enquiries, please get in touch.",
    fa: "برای نمایشگاه، سفارش اثر، نوشتن یا هر پرسشِ استودیویی، در تماس باشید.",
  },
  footer_tagline: { en: "Documentary and street photography.", fa: "عکاسیِ مستند و خیابانی." },
  meta_description: {
    en: "Portfolio of Samira Dadashi, Iranian visual artist and photographer. Documentary and street photography.",
    fa: "پورتفولیوی سمیرا داداشی، هنرمند تجسمی و عکاسِ ایرانی. آثار مستند و خیابانی.",
  },
  // "Now exhibiting" card: off and empty until the artist fills it in.
  announcement: { enabled: false, label: { en: "Now exhibiting", fa: "نمایشگاه جاری" }, title: { en: "", fa: "" }, detail: { en: "", fa: "" }, link: "" },
  biography: { en: keep(about.biography.en), fa: keep(about.biography.fa) },
  themes: { en: keep(about.themes.en), fa: keep(about.themes.fa) },
  education: { en: about.education.en, fa: about.education.fa },
  cv: {
    projects: PUBLISH_CONATUS
      ? { en: ["Conatus — ongoing (2025–)", "Documentary & street photography"], fa: ["کوناتوس — در حال انجام (۱۴۰۴–)", "عکاسیِ مستند و خیابانی"] }
      : { en: ["Documentary & street photography"], fa: ["عکاسیِ مستند و خیابانی"] },
    exhibitions: settings.cv.exhibitions,
    publications: settings.cv.publications,
    awards: settings.cv.awards,
  },
  portrait: {
    ...portraitImg,
    alt: { en: "Portrait of the artist Samira Dadashi against a dark ground.", fa: "پرتره‌ی سمیرا داداشی بر زمینه‌ای تیره." },
  },
};
writeJson(join(OUT, "seed/site.json"), site);

const projectFiles = readdirSync(join(CONTENT, "projects")).filter((f) => f.endsWith(".json"));
let photos = 0;
for (const f of projectFiles) {
  const p = readJson(join(CONTENT, "projects", f));
  if (mentionsPrivate(p)) {
    console.log(`[build-host] left out (unreleased): ${f}`);
    continue;
  }
  const images = [];
  for (const im of p.images ?? []) {
    const stored = await photo(im.src.replace(/^\//, ""), "media" + im.src);
    images.push({
      id: id(im.src), ...stored, hint: im.hint ?? "auto", alt: pickPair(im.alt),
      caption: pickPair(im.caption), ...(im.text ? { text: im.text } : {}),
    });
    photos++;
  }
  writeJson(join(OUT, "seed/projects", `${p.slug}.json`), {
    slug: p.slug, published: !!p.published, featured: !!p.featured, order: p.order ?? 1, layout: p.layout ?? "editorial",
    status: p.status ?? "complete", title: pickPair(p.title), kicker: pickPair(p.kicker), year: pickPair(p.year),
    medium: pickPair(p.medium), intro: { en: p.intro?.en ?? [], fa: p.intro?.fa ?? [] },
    cover: "media" + p.cover, images,
    seo: { title: pickPair(p.seo?.title), description: pickPair(p.seo?.description) },
  });
}

// Conatus lives in src/content/conatus.ts (an essay in chapters). The PHP site shows it in the
// "archive" layout: each chapter's own text sits beside its first photograph, in her order.
if (PUBLISH_CONATUS) {
  const { conatus: c } = createJiti(import.meta.url, { interopDefault: true })(join(CONTENT, "conatus.ts"));
  // The cover opens the project (as on the Next.js page), so it is plate 01 here.
  // The artist's chosen cover for the PHP site.
  const chosen = {
    src: "/works/conatus/cover-poppies.jpg",
    alt: {
      en: "Red poppies and a citrus tree seen through a hazy layer crossed by dark, root-like lines.",
      fa: "شقایق‌های سرخ و درخت مرکبات از پشتِ لایه‌ای مه‌آلود با خط‌هایی تیره و ریشه‌مانند.",
    },
    caption: { en: "", fa: "" },
  };
  // Her choice: the ink root studies stay out for now; this double exposure stands for the Root movement.
  const second = {
    src: "/works/conatus/pond-shadow.jpg",
    alt: {
      en: "A pond, field and yellow flowers overlaid with the dark shadows of long leaves.",
      fa: "برکه، دشت و گل‌های زرد زیر سایه‌های تیره‌ی برگ‌های کشیده.",
    },
    caption: { en: "", fa: "" },
  };
  const images = [{ im: chosen, ch: null }];
  for (const ch of c.chapters) {
    const plates = ch.id === "root" ? [second] : ch.images;
    plates.forEach((im, k) => images.push({ im, ch: k === 0 ? ch : null }));
  }
  // Two ink works added at her request; they close the series until she orders them in the admin.
  const extra = [
    ["ink-paper", "A dense black ink bloom spreading into grey washes on white paper.", "لکه‌ای پرمایه از مرکب سیاه که در سایه‌های خاکستری روی کاغذ سفید پخش شده است."],
    ["ink-sepia", "A dark stain and fine ink strokes on a brown surface.", "لکه‌ای تیره و رگه‌های ظریف مرکب بر سطحی قهوه‌ای."],
  ];
  for (const [name, en, fa] of extra) {
    images.push({ im: { src: `/works/conatus/${name}.jpg`, alt: { en, fa }, caption: { en: "", fa: "" } }, ch: null });
  }
  const out = [];
  for (const { im, ch } of images) {
    const stored = await photo(im.src.replace(/^\//, ""), "media" + im.src);
    const text = ch && {
      en: [ch.kicker?.en ?? ch.title.en, ...(ch.quote ? [`“${ch.quote.text.en}” — ${ch.quote.source.en}`] : []), ...ch.text.en],
      fa: [ch.kicker?.fa ?? ch.title.fa, ...(ch.quote ? [`«${ch.quote.text.fa}» — ${ch.quote.source.fa}`] : []), ...ch.text.fa],
    };
    out.push({ id: id(im.src), ...stored, hint: "auto", alt: pickPair(im.alt), caption: pickPair(im.caption), ...(text ? { text } : {}) });
    photos++;
  }
  writeJson(join(OUT, "seed/projects/conatus.json"), {
    slug: "conatus", published: true, featured: true, order: 1, layout: "archive", status: c.status ?? "ongoing",
    title: pickPair(c.title), kicker: pickPair(c.kicker), year: pickPair(c.year), medium: pickPair(c.medium),
    intro: { en: c.intro.en, fa: c.intro.fa }, cover: "media" + chosen.src, images: out,
    statement: { en: [...c.statement.en, ...c.context.en], fa: [...c.statement.fa, ...c.context.fa] },
    seo: { title: { en: "", fa: "" }, description: { en: c.intro.en[0], fa: c.intro.fa[0] } },
  });
}

const notes = (journal.notes ?? []).filter((n) => !mentionsPrivate(n)).map((n) => ({ ...n, published: true }));
writeJson(join(OUT, "seed/notes.json"), notes);
// Content added after the first release, imported once into sites that are already installed.
const addedPhotos = ["camel-wall", "herd-road", "beach-picnic", "beach-jump", "road-goats", "market-mural", "mountain-tent", "ferris-wheel", "shore-sitting", "park-rocks", "lakeside-bench", "field-motion", "hill-door", "leaning-chair"];
writeJson(join(OUT, "seed/additions.json"), {
  projects: PUBLISH_CONATUS ? ["conatus"] : [],
  notes: PUBLISH_CONATUS ? notes.filter((n) => mentionsConatus(n)).map((n) => n.slug) : [],
  photos: {
    documentary: addedPhotos.map((name) => id(`/works/documentary/${name}.jpg`)),
    ...(PUBLISH_CONATUS ? { conatus: ["cover-poppies", "pond-shadow", "ink-paper", "ink-sepia"].map((n) => id(`/works/conatus/${n}.jpg`)) } : {}),
  },
});

// Social preview card.
mkdirSync(join(OUT, "media/og"), { recursive: true });
copyFileSync(join(PUBLIC, "og/default.jpg"), join(OUT, "media/og/default.jpg"));

// Short installation guide inside the package (served pages never link to it; .htaccess denies *.md).
copyFileSync(join(ROOT, "docs/host/README.fa.md"), join(OUT, "README.fa.md"));

// 6. Guard (only when Conatus is switched off): no file in the package may mention it.
const TEXT = new Set([".php", ".json", ".js", ".css", ".md", ".txt", ".html", ".xml", ".svg", ".ini", ""]);
const hits = [];
(function walk(dir) {
  for (const name of readdirSync(dir)) {
    const p = join(dir, name);
    if (PUBLISH_CONATUS) return;
    if (statSync(p).isDirectory()) { walk(p); continue; }
    if (!TEXT.has(extname(p)) && !name.startsWith(".")) continue;
    const body = readFileSync(p, "utf8");
    const re = PRIVATE_TERMS.find((r) => r.test(body));
    if (re) hits.push(`  ${p.slice(OUT.length + 1)}  (${re})`);
  }
})(OUT);
if (!PUBLISH_CONATUS && hits.length) {
  console.error(`\n[build-host] STOPPED: ${hits.length} file(s) mention unreleased work:\n${hits.join("\n")}\n`);
  process.exit(1);
}

// 7. Zip with the site files at the top level, ready to extract into public_html.
execFileSync("zip", ["-q", "-r", "-X", ZIP, "."], { cwd: OUT });
const mb = (statSync(ZIP).size / 1048576).toFixed(1);
console.log(`[build-host] ok: ${projectFiles.length + (PUBLISH_CONATUS ? 1 : 0)} project(s), ${photos} photographs, ${notes.length} note(s)${PUBLISH_CONATUS ? "; Conatus included" : "; Conatus left out"}`);
console.log(`[build-host] ${ZIP.slice(ROOT.length)}  (${mb} MB)`);
