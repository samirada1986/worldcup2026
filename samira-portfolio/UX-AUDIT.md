# UX audit — PHP edition

Expert review and automated checks on the built site (local PHP server, Chromium).
No real visitors were tested. Walkthroughs are simulated.

## Method
- 9 URLs (EN and FA) at 320, 375, 390, 430, 768, 1024, 1440, 1920px and 844×390 landscape
- axe (WCAG 2.0–2.2 A/AA rules), overflow, target size, text size, layout shift, internal links, script errors
- Scripted walkthroughs A–I, admin end-to-end test, screenshots before and after
- References: see `BENCHMARK.md`. laiaabril.com (bot check) and mariesjovold.no (rate limit) could not be fully inspected.

## Findings (Nielsen severity 0–4)

| Page | Problem | Principle | User impact | Sev | Fix | Acceptance | Status |
|---|---|---|---|---|---|---|---|
| Project, home | Gallery drawn stacked, then redrawn (CLS up to 1.7) | Visibility of status, stability | Page jumps on load | 3 | Layout decided before first paint (`assets/boot.js`) | No shift over 0.05 | Fixed |
| Viewer | Closing full screen returned to the image you started from | User control, recognition | Juror loses their place | 3 | Gallery follows the viewer | Same image after close | Fixed |
| Phone gallery | Tall empty band around landscape images | Proximity, figure–ground | Work and controls look unrelated | 3 | Stage height follows the images | Controls directly under the work | Fixed |
| Gallery | Counter, views and arrows in three far corners; order differed on phone | Proximity, Fitts, consistency | Hunting for controls | 2 | One bar: arrows around counter, views opposite | Same bar everywhere | Fixed |
| All inner pages | Five different heading layouts and widths | Consistency, continuity | Site feels untidy | 2 | One heading pattern and grid | Same position and rule | Fixed |
| Footer | Repeated the whole menu | Minimalism | Long, noisy page ends | 2 | Sentence, contact, © only | No second menu | Fixed |
| Project | "Read statement" floated far from the title | Proximity | Easily missed | 2 | Beside project details | Within the heading | Fixed |
| Works | Unequal gaps; long medium list mixed with year and count | Alignment, chunking | Hard to scan | 2 | 3:2 cells; medium on its own line | Aligned titles | Fixed |
| Contact | Form hidden behind plain text | Signifiers | Visitor may not see it | 2 | Bordered button | Visibly pressable | Fixed |
| About (phone) | Portrait after all text | Hierarchy | Artist not recognisable early | 1 | Portrait first | Visible on first screen | Fixed |
| Home | Two links named "About the artist" with different targets | Information scent | Confusion | 2 | Second is "Full biography" | Distinct labels | Fixed |
| 404 | Home links under 44px | Fitts | Hard to tap | 1 | Full-size targets | ≥44px | Fixed |
| Landscape phone | Project image only about two thirds visible before scrolling | Visibility | One short scroll | 1 | — | — | Open |
| Home | Only one project's images lead the site | Serial position | Conatus is one step away | 0 | Artist's choice (admin: featured project) | — | Not changed |
| About, CV | No exhibitions, publications or awards | Credibility | Committee finds little history | — | Artist adds real entries in admin | — | Content, not code |

## Heuristics, Norman, Gestalt, UX laws
Only the failures are listed above. Kept as they were: short familiar menu (Jakob, Hick), active page marked,
statement folded (progressive disclosure), image address `#plate-n` (deep links, Back), full screen with arrows,
Escape and swipe, form errors in place, no autoplay or scroll hijacking.

## Walkthroughs (simulated)
| | Scenario | Result |
|---|---|---|
| A | First visit | Work and name on first screen; "About the artist" one press |
| B | One complete project | Arrows or Index; counter always shown |
| C | Research | Intro on page, statement one press. Process material depends on content |
| D | CV | One press from any page; PDF button |
| E | Shared link | Opens on the shared image |
| F | Phone | Swipe, arrows, Index |
| G | Keyboard | Reaches controls with visible focus; focus restored after full screen |
| H | Language | Same project and image |
| I | Leave full screen | Same image (was broken) |

## Verified
- axe: no violations on the audited pages. No horizontal overflow, broken internal links, script errors, targets under 44px or text under 12px (the 11px role line was raised to 12px).
- Without JavaScript, or if the main script fails, every photograph is still shown.
- Admin end-to-end test: 0 failures. Video upload not tested (no sample file).

## Performance (lab, local server only)
LCP under 0.1s, no layout shift. This says nothing about the real host or real networks.
INP and field data: N/A.

## Not verified
Real host, Safari, Firefox, a physical phone, a screen reader, 200% text-only zoom, social share preview, users.

## Scores (self-assessment, not a measurement)
| Area | Before | After |
|---|---|---|
| Usability and navigation /20 | 14 | 17 |
| Artwork experience /20 | 14 | 17 |
| Visual design /15 | 9 | 12 |
| Information architecture /10 | 8 | 8 |
| Curator experience /10 | 7 | 7 |
| Mobile /10 | 6 | 8 |
| Accessibility /10 | 8 | 9 |
| Performance /5 (lab) | 3 | 4 |
| **Total /100** | **69** | **82** |

Curator experience is limited by content (exhibitions, research material), not layout.
