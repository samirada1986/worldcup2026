import fs from "node:fs";
import path from "node:path";
import type { Artwork, Project } from "@/lib/types";
import { enrich } from "@/lib/imagemeta";
import { withFallback } from "@/lib/localized";
import { PUBLISH_CONATUS } from "./visibility";
import { conatus } from "./conatus";

/**
 * Source of truth: the artist's own portfolio (Summer 1405 / 2026).
 * Persian texts are hers; English is a faithful translation.
 * No exhibitions, awards or biographical facts are invented.
 */


/* ───────────────────────── Loader ─────────────────────────
 * Projects live in two places:
 *  - src/content/projects/*.json   ← edited by the artist in the admin panel (/admin)
 *  - ./conatus.ts                    ← the essay-form project (chapters); on unless PUBLISH_CONATUS is off
 * Image width/height and blur placeholders are read from the files at build time.
 */

interface RawProject extends Omit<Project, "cover" | "images"> {
  layout?: Project["mode"];
  cover: string;
  images?: (Partial<Artwork> & { src: string })[];
}

function readJsonProjects(): RawProject[] {
  const dir = path.join(process.cwd(), "src/content/projects");
  if (!fs.existsSync(dir)) return [];
  return fs
    .readdirSync(dir)
    .filter((f) => f.endsWith(".json"))
    .map((f) => withFallback(JSON.parse(fs.readFileSync(path.join(dir, f), "utf8")) as RawProject));
}

const emptyAlt = { en: "", fa: "" };

async function fromRaw(r: RawProject): Promise<Project> {
  const images = await Promise.all(
    (r.images ?? []).map((im) => enrich({ alt: emptyAlt, ...im }) as Promise<Artwork>)
  );
  const cover = images.find((im) => im.src === r.cover) ?? images[0] ?? (await enrich({ src: r.cover, alt: emptyAlt }));
  const { layout, ...rest } = r;
  return { ...rest, mode: layout ?? rest.mode ?? "editorial", cover, images, published: r.published !== false };
}

async function withMeta(p: Project): Promise<Project> {
  // The hand-written project (Conatus) gets the same build-time metadata pass.
  const fix = (a: Artwork) => enrich(a) as Promise<Artwork>;
  return {
    ...p,
    cover: await fix(p.cover),
    images: p.images ? await Promise.all(p.images.map(fix)) : undefined,
    chapters: p.chapters
      ? await Promise.all(p.chapters.map(async (c) => ({ ...c, images: await Promise.all(c.images.map(fix)) })))
      : undefined,
  };
}

let cached: Promise<Project[]> | null = null;

/** Published projects only, in the artist's order. Drafts never reach a page, list or sitemap. */
export function getProjects(): Promise<Project[]> {
  cached ??= (async () => {
    const json = await Promise.all(readJsonProjects().map(fromRaw));
    const all = [...json, ...(PUBLISH_CONATUS ? [await withMeta(conatus)] : [])];
    return all.filter((p) => p.published).sort((a, b) => a.order - b.order);
  })();
  return cached;
}

export async function getProject(slug: string): Promise<Project | undefined> {
  return (await getProjects()).find((p) => p.slug === slug);
}

/** The project shown first on the home page: the one marked featured, else the first. */
export async function getFeaturedProject(): Promise<Project | undefined> {
  const all = await getProjects();
  return all.find((p) => p.featured) ?? all[0];
}
