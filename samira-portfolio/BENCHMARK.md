# Benchmark — photography portfolios (26 Dec 2026)

**Method.** Each home page was loaded in Chromium at 1440×900 and at 375×812 (mobile user agent, touch). The run recorded load, requests, page weight, `lang`, image `alt`, horizontal overflow, the first Tab stop, and an axe-core scan against WCAG 2.0/2.1/2.2 A+AA (desktop only). One project page per site was checked where reachable, including ArrowRight on load. Notes are verified observations only. "N/A" means not testable from here. Scores (1–10) are expert assessments. N/A criteria are dropped and the remaining weights re-normalised.

Weights: artwork presentation 25 · usability & navigation 20 · visual design 15 · mobile 15 · information architecture 10 · accessibility 5 · performance 5 · artist identity 5.

**Caveats.**
- Load times are network-dependent; analytics and font hosts blocked by this test network are excluded.
- Desktop axe only: mobile accessibility was not scanned.
- The three award sites were picked from CSS Design Awards' photography category. Awwwards refused connections from this network (connection reset).

## Flagged / not evaluable

| Site | Finding |
|---|---|
| toddhido.com | HTTPS serves a certificate for `*.netlify.app`, not the domain; browsers show a security error. **Not evaluable.** |
| stephenshore.net | TLS failed here (self-signed certificate in chain). Could be the test network. **Not evaluable.** |
| gregorycrewdson.com | TLS failed here (unknown issuer). Could be the test network. **Not evaluable.** |
| sugimotohiroshi.com | Answered `429 Too Many Requests` to the mobile user agent on two runs; desktop loaded. Mobile **N/A**. |
| tarynsimon.com | Project page showed a bot-verification wall ("Please wait while your request is being verified"). Desktop home rendered partly unstyled because one of its own stylesheets failed to load. |
| giordanobetti.com | Content sits behind a "Media loading %" preloader; its media host was blocked here, so the images weren't seen. Low confidence. |

## Matrix (verified observations)

| Site | IA & navigation | Home / first impression | Artwork & sequencing | Accessibility (axe, desktop) | Weight / reqs |
|---|---|---|---|---|---|
| **Rinko Kawauchi** | 7 visible text links + EN/JP in a left column; mobile collapses to "Menu" | One large image, small serif name; generous margin | Works = list of ~20 series titles beside an image | `meta-viewport` (zoom blocked), `target-size` ×3; focus outline none | 70 KB / 21 |
| **Taryn Simon** | Every work listed as text on the home page (desktop) | Text index first, no image | Hash-numbered images (`#1`); project page blocked here | `link-name` ×14, `target-size` ×24; mobile overflows horizontally | 108 KB / 8 |
| **Alec Soth** | 4 large nav words + banner; mobile "Menu" | Orange text banner, no artwork above the fold | Project opens on the book cover; **Gallery / Index** toggle | `image-alt` ×33, no `lang`, `color-contrast` ×4, `frame-title` ×11 | 325 KB / 9 |
| **Hiroshi Sugimoto** | 8 centred uppercase items on grey | One large image under a centred nav | Artworks = uniform grid of series thumbnails | `color-contrast` ×11 | 1.37 MB / 40 |
| **Wolfgang Tillmans** | 9 text links in 3 columns, mixed with external campaigns | Installation photo; cookie notice covers the lower screen | Long scrolling page of mixed items | `image-alt` ×33, `target-size` ×7 | 376 KB / 46 |
| **Stephen Kent Johnson** | 2 items (Photography, Info): lowest choice load | Mosaic of ~280 thumbnails | Click opens a single image with a tiny caption line | `image-alt` ×138, `link-name` ×138, `meta-viewport`, contrast ×2 | 5.4 MB / 146 |
| **Angela Ricciardi** | 3 items, one line | One image, centred; counter **001 of 029**; thumbnail strip | Mobile shows Prev / counter / Next; ArrowRight on load did not advance (no focus) | `meta-viewport`, `scrollable-region-focusable` | 179 KB / 50 |
| **Kenny Bass** *(CSSDA Special Kudos, 7 Oct 2026)* | Skip link; 6 items; numbered index 01–06 | Large wordmark, line icons, rounded banner, navy ground | **All photographs / One at a time** toggle; counter **01 / 15**; captions | **0 violations**; 2px focus ring | 385 KB / 50 |
| **Kenichi Aikawa** *(CSSDA WOTD, 25 Jun 2026)* | Name only until the intro finishes | ~9 s intro, then "PORTFOLIO" in very large type over a 3D ring | Images are curved on the ring (not shown flat or in true proportion) | 0 violations (motion not assessed) | 921 KB / 37 |
| **Giordano Betti** *(CSSDA WOTD, 6 Nov 2026)* | Skip link; Works / About / contact | Preloader gate ("Media loading %") | N/A (media blocked here) | 0 violations | 51 KB+ / 35 |
| **Samira — before** | 5 items; **hamburger on phones** | Name, line, 3-plate hang, works index | Editorial sequence, no crop, viewer 01/08, plate numbers | 0 violations; CV links < 24 px tall | 334 KB / 8 (home) |
| **Samira — after** | 5 items, **always visible on phones** | unchanged composition | + "View full screen", "Index ↓", previous/next project, Back closes viewer | 0 violations at 375/768/1024/1440, light + dark; all targets ≥ 24 px | 334 KB / 8 (home) |

## Scores

| Site | Art 25 | Usab 20 | Visual 15 | Mobile 15 | IA 10 | A11y 5 | Perf 5 | Identity 5 | **Weighted** |
|---|---|---|---|---|---|---|---|---|---|
| Angela Ricciardi | 9 | 7 | 9 | 8 | 8 | 6 | 9 | 6 | **8.1** |
| Rinko Kawauchi | 8 | 7 | 9 | 6 | 8 | 5 | 7 | 9 | **7.5** |
| Kenny Bass | 7 | 8 | 6 | 7 | 8 | 9 | 7 | 7 | **7.3** |
| Taryn Simon | N/A | 6 | 7 | 6 | 9 | 5 | 8 | 8 | **6.8** |
| Hiroshi Sugimoto | 7 | 7 | 7 | N/A | 8 | 4 | 5 | 7 | **6.8** |
| Wolfgang Tillmans | 6 | 6 | 7 | 7 | 6 | 4 | 7 | 8 | **6.4** |
| Alec Soth | 6 | 7 | 6 | 6 | 7 | 3 | 7 | 8 | **6.3** |
| Stephen Kent Johnson | 6 | 6 | 8 | 6 | 7 | 2 | 4 | 6 | **6.1** |
| Giordano Betti | N/A | 5 | N/A | N/A | 7 | 8 | N/A | 7 | **6.1** (low confidence) |
| Kenichi Aikawa | 4 | 5 | 7 | 5 | 5 | 7 | 4 | 6 | **5.2** |
| Shore / Hido / Crewdson | N/A | N/A | N/A | N/A | N/A | N/A | N/A | N/A | — |
| **Samira — before** | 8 | 7 | 8 | 6 | 8 | 8 | 9 | 7 | **7.5** |
| **Samira — after** | 8.5 | 9 | 8 | 8 | 9 | 9 | 9 | 7 | **8.5** |

Samira's identity stays at 7. That's a content limit, not a design one: the site-wide artist statement is optional and still empty. (Scores were taken with one series published; Conatus was released afterwards, on the same day, with its statement and two journal notes.)

## Strengths, failures, transferable patterns

| Pattern seen | Where | Verdict for Samira |
|---|---|---|
| Visible text navigation, ≤ 5 items (Hick) | Ricciardi, SKJ, Rinko (desktop) | **Adopted**: phones now show the nav row; no hamburger |
| Collapsing nav to "Menu" on phones | Rinko, Soth, Tillmans | Avoided: hides the IA behind a tap |
| Image counter "n of N" | Ricciardi, Bass | Already in viewer; kept, announced politely to screen readers |
| Sequence ↔ index toggle | Soth (Gallery / Index), Bass | **Adopted** as "Index ↓" (jump to the plate index) + "View full screen" |
| One artwork, true colour, lots of margin | Ricciardi, Rinko | Kept: never cropped or enlarged; monochrome UI |
| Numbered index of works | Bass, Taryn Simon | Kept on home and works pages |
| Preloaders, intro animations, 3D carousels | Aikawa, Betti | Avoided: they delay artwork and distort proportions |
| Zoom blocked (`maximum-scale`) | Rinko, SKJ, Ricciardi | Avoided: our viewport allows zoom |
| Missing `alt` on artwork | Soth, Tillmans, SKJ | Avoided: alt is a field per photo in the admin |
| Thumbnail walls (280 images, 5.4 MB) | SKJ | Avoided: home uses three plates |
| Keyboard viewer that needs a click first | Ricciardi (ArrowRight on load did nothing) | Ours: focus moves into the viewer; Back, Escape and arrows work, RTL-aware |

## Curator / residency pass (checked 26 Dec 2026)

Verified from the source:
- Circulation(s), 2026 edition call (closed 15 Jul 2025): biography of about 10 lines, one series only, text of about 20 lines, max 20 images, optional supplement of up to 10 pages (scenography, past exhibition views); video, installation and sound accepted; AI use must be declared.
- Jan van Eyck: selection on project plans, motivation and documentation of work; the call for 2028 residencies ran 5 Oct – 1 Dec 2026. The detailed upload list was not reached.

Not verified: laiaabril.com (bot check) and mariesjovold.no (rate limited); claims about their structure come from the brief.

Design decisions (opinion, not requirements): Works / Practice / About / Contact; project pages carry statement, technical information, installation views and PDF, each hidden until filled in.
