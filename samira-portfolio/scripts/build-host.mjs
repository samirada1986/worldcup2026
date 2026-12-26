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

const ROOT = new URL("..", import.meta.url).pathname;
const OUT = join(ROOT, "dist/host");
const ZIP = join(ROOT, "dist/samira-site-upload.zip");
const SRC = join(ROOT, "host");
const CONTENT = join(ROOT, "src/content");
const PUBLIC = join(ROOT, "public");

// Words that belong to unreleased work. Nothing in the package may contain them.
const PRIVATE_TERMS = [/conatus/i, /کوناتوس/, /cancer/i, /سرطان/, /tumou?r/i, /تومور/, /chemotherap/i];
const mentionsPrivate = (v) => PRIVATE_TERMS.some((re) => re.test(JSON.stringify(v)));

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
  ["vazirmatn", "vazirmatn-arabic-wght-normal.woff2", "vazirmatn-arabic.woff2"],
  ["vazirmatn", "vazirmatn-latin-wght-normal.woff2", "vazirmatn-latin.woff2"],
];
mkdirSync(join(OUT, "assets/fonts"), { recursive: true });
for (const [pkg, from, to] of fonts) {
  copyFileSync(join(ROOT, "node_modules/@fontsource-variable", pkg, "files", from), join(OUT, "assets/fonts", to));
}
writeFileSync(join(OUT, "assets/fonts/LICENSES.txt"),
  "Newsreader, Inter and Vazirmatn are licensed under the SIL Open Font License 1.1 (https://openfontlicense.org).\n" +
  "Files from the @fontsource-variable packages.\n");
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
  works_intro: {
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
    projects: { en: ["Documentary & street photography"], fa: ["عکاسیِ مستند و خیابانی"] },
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

const notes = (journal.notes ?? []).filter((n) => !mentionsPrivate(n)).map((n) => ({ ...n, published: true }));
writeJson(join(OUT, "seed/notes.json"), notes);

// Social preview card.
mkdirSync(join(OUT, "media/og"), { recursive: true });
copyFileSync(join(PUBLIC, "og/default.jpg"), join(OUT, "media/og/default.jpg"));

// Short installation guide inside the package (served pages never link to it; .htaccess denies *.md).
copyFileSync(join(ROOT, "docs/host/README.fa.md"), join(OUT, "README.fa.md"));

// 6. Guard: no file in the package may mention unreleased work.
const TEXT = new Set([".php", ".json", ".js", ".css", ".md", ".txt", ".html", ".xml", ".svg", ".ini", ""]);
const hits = [];
(function walk(dir) {
  for (const name of readdirSync(dir)) {
    const p = join(dir, name);
    if (statSync(p).isDirectory()) { walk(p); continue; }
    if (!TEXT.has(extname(p)) && !name.startsWith(".")) continue;
    const body = readFileSync(p, "utf8");
    const re = PRIVATE_TERMS.find((r) => r.test(body));
    if (re) hits.push(`  ${p.slice(OUT.length + 1)}  (${re})`);
  }
})(OUT);
if (hits.length) {
  console.error(`\n[build-host] STOPPED: ${hits.length} file(s) mention unreleased work:\n${hits.join("\n")}\n`);
  process.exit(1);
}

// 7. Zip with the site files at the top level, ready to extract into public_html.
execFileSync("zip", ["-q", "-r", "-X", ZIP, "."], { cwd: OUT });
const mb = (statSync(ZIP).size / 1048576).toFixed(1);
console.log(`[build-host] ok: ${projectFiles.length} project file(s), ${photos} photographs, ${notes.length} note(s); nothing unreleased in the package`);
console.log(`[build-host] ${ZIP.slice(ROOT.length)}  (${mb} MB)`);
