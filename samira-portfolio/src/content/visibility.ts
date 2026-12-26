/**
 * Release switch for Conatus. Released 26 Dec 2026 at the artist's request: it is ON unless the
 * environment variable NEXT_PUBLIC_PUBLISH_CONATUS is set to "false". With it off, the project,
 * its journal notes and its biography/CV lines disappear, and scripts/check-private.mjs fails the
 * build if anything a visitor could receive still mentions it (images would then also need to be
 * moved out of /public/works/conatus).
 */
export const PUBLISH_CONATUS = process.env.NEXT_PUBLIC_PUBLISH_CONATUS !== "false";

/** True for any text that belongs to the unreleased project. */
export const isConatusSlug = (slug: string) => slug === "conatus";

/** Journal notes that discuss the unreleased project (hidden until release). */
export const CONATUS_NOTE_SLUGS = ["the-will-to-persist", "illness-is-not-a-metaphor"];
