---
name: unslop-ui
description: "Audits AI-generated UI for slop signs, then fixes spacing, color, icons, copy, type, layout, details, visuals and motion in nine ordered passes. Use when the user asks to unslop, de-AI, polish, clean up or redesign a dashboard, app screen or landing page so it stops looking vibecoded."
---

# Unslop UI

Turn a vibecoded screen into one that looks designed for this specific product. Keep the product: features, content and section order stay. Change the craft: every size, color, word and image becomes a deliberate choice.

Two ideas drive every decision:

- **Quiet chrome, rich moments.** Backgrounds, borders, buttons and labels stay calm and neutral. Color, material and detail go into one or two content moments (a well-drawn chart, a rendered object, an image from the product's world).
- **Clean is not finished.** A tidy screen that could belong to any product is just a newer template. The result must only fit this product.

Reference files (read when the step says so):

- `references/signs.md` — the full list of AI-UI signs, each paired with its fix
- `references/tokens.md` — starting values for spacing, color ramps, type, radius, depth and motion
- `references/visuals.md` — choosing a visual, the image prompt recipe, placing images

## Step 1 — Get the screen in front of you

1. Find the files that render the screen. Note the stack, the styling method and any existing design tokens or component library.
2. If the app can be run or the file opened in a browser, look at a rendered view (screenshot or browser preview) as well as the code. Judge what people see, not only the markup. Using the preview, browser or screenshot tools already available in your environment, and the project's own dev server, is fine. This skill ships no scripts and asks you to install nothing.
3. Handle the other starting points:
   - **Live site, no code.** Do not fetch or scrape it with tools you were not given. Ask the user to save the page as HTML (browser "Save page as", complete) and share the file, plus a screenshot of how it looks live. Work on a copy of that file. Tell the user the output is a redesigned page they can hand to whoever owns the site.
   - **Screenshot only.** Rebuild it as one static HTML file that matches closely, treat that as the original, and say so in the report.
4. Keep rendering cheap: at most three render-and-look cycles per run (one now, one mid-way if needed, one at the check).

## Step 2 — Audit

Open `references/signs.md` and walk every group. Write one line per sign found:

```
- [Color] Violet-to-blue gradient on primary button — Header.tsx:42
- [Copy] Greeting headline "Welcome back, Sam! 👋" — Dashboard.tsx:18
```

Be specific about location. Do not fix anything yet.

## Step 3 — Decide the scope

Read the audit honestly and pick one mode:

| Mode | When | What to do |
| --- | --- | --- |
| Full | Many signs across color, type, icons and copy | Run every step below |
| Polish | Mostly designed, a few signs left | Fix only audited items. Take the direction from the existing brand; keep palette, type, layout and visuals. Put bigger ideas in the report as suggestions |
| Clean | No real signs | Say so. Offer at most three small refinements with exact values. Apply only if the user agrees, then stop |

Never redesign a good screen just to make it different.

## Step 4 — Write the direction, then STOP

Derive five short lines from what the page says the product does and who it serves. Never from trends.

1. **Product** — what it does and for whom, one plain sentence.
2. **Character** — two or three concrete words (e.g. `steady, exact, slightly warm`). Banned because they fit every template: clean, modern, sleek, minimal, premium.
3. **World** — the place or material the product belongs to (a journaling app near paper and pencil, an on-call tool near control rooms at night). The world tints the neutrals, picks the accent and suggests the visual.
4. **Moments** — the one or two spots that get rich color and detail, named concretely (e.g. "the revenue chart, one hue per plan").
5. **Signature** — one small recurring detail only this product would have (e.g. keycaps in a developer tool, a route line in a delivery app). One, not several.

These examples show shape only; derive your own from the product.

If the product has a real brand (logo, color, typeface that is not slop), keep it and build around it. Gradients, sparkles and glows in a logo are slop, not brand, unless the user says otherwise.

**STOP here.** Show the user the audit and the direction and ask for approval or changes. Do not edit files until they answer; a direction change later means redoing every pass. Skip the wait only if the user already said to proceed without review.

## Step 5 — Fix in nine passes, in order

Finish each pass across the whole screen before starting the next. If almost every line will change, plan all passes first and then write the new screen in one go, but make sure every pass is applied. Exact values are in `references/tokens.md`; if the project already has a sound token system, keep its values and fix only how they are used.

Why this order: spacing sets the rhythm everything else is judged against; copy comes before type and layout because headline length decides its size and position; visuals and motion come last so they fit a screen that already works without them.

### Pass 1 — Spacing

- Put every margin, padding, gap and fixed height on a 4px grid. Replace one-off values (`mt-[13px]`, `py-[11px]`). 2px nudges inside small controls and exact-centering values are fine.
- Equal things get equal sizes: one row height and gap per list, one padding per card row.
- Gaps inside a group are smaller than gaps between groups.
- Align to columns: icons in one column, labels on one start line, numbers right-aligned.
- Sidebars break first. Nav rows 32–36px with 2–4px between; section labels closer to their own items than to the group above. Re-check the sidebar after this pass.

### Pass 2 — Color

- Build from one neutral ramp tinted toward the world (graphite, warm or ink in tokens, or your own at very low saturation). Surfaces, borders and text all come from it.
- Apps and dashboards keep surfaces near-grey; the world shows in the accent, charts and moments. Landing pages may tint surfaces further.
- Three text roles only: primary, secondary, muted.
- One accent in the chrome, used sparingly: primary action, selection, the one figure that matters. A real brand color becomes the accent and leaves the surfaces.
- Text on the accent, and accent used as text, must reach 4.5:1 contrast. Darken the accent or switch text color if not.
- Remove hue-to-hue gradients, gradient text, colored glows and shadows, radial washes, blobs and neon borders. Borders become hairlines (primary text color at 6–10% opacity).
- Depth on dark themes comes from surface steps and hairlines; on light themes from small neutral shadows.
- Semantic colors (positive/negative) carry meaning only and are toned to sit in the palette.

### Pass 3 — Icons

- Replace every emoji used as an icon or decoration with a line icon from one set (the project's existing set, otherwise Lucide).
- One size (16 or 18px), one stroke (1.5), colored by the text role it sits beside.
- Fixed icon box width and fixed 8–10px gap to the label.
- Delete icons that add nothing. Categories that need color get a small dot.

### Pass 4 — Copy

- Headlines state what the product does for whom, using facts already on the page. Invent nothing.
- No exclamation marks in UI text. No greeting headlines; title the context instead (page name or period, e.g. `March 2026`).
- Short labels (`Search`, not `Search anything...`).
- Punctuation: headings, labels, buttons, captions and other short UI strings have no trailing period. Full sentences (body text, descriptions, help text) keep normal punctuation, periods included.
- Changes name their baseline (`+8% vs last week`).
- Cut hype words (supercharge, seamless, unlock, magic, revolutionize) and blanket "AI-powered".
- Unverifiable claims (`Trusted by 10,000+ teams`, `10x faster`): ask the user. Keep them quiet and specific if real, remove them if not, and list them in the report.
- Mock data looks plausible. Drop decorative badges (`PRO`, `New ✨`, `Beta 🚀`) unless genuinely needed, then as quiet text.

### Pass 5 — Type

- Pick families for the character (table in tokens). Keep a real brand font; a default nobody chose may be swapped. One interface family plus at most one partner (a mono for figures, or a display face for big headlines).
- Use the project's existing fonts or system fallbacks. Ask before adding a web font (new dependency or network request); until approved, use the fallback stack from tokens.
- Few sizes, weights 400 and 500, 600 only for rare emphasis. No 700–900 headings, no gradient text, no italic for emphasis.
- Hierarchy comes from size and color, not weight.
- Sentence case everywhere; remove uppercase wide-tracked labels.
- No negative letter spacing below 16px. Tight tracking is for large display text only.
- Numbers use tabular figures and one format across the screen.

### Pass 6 — Layout

- Keep sections and their order; inside a section, alignment and proportions may change.
- Apps keep real proportions: full-viewport shell, 240–280px sidebar, fluid content capped around 1440–1600px. Never squeeze an app into a narrow centered column.
- Landing heroes: prefer a full-bleed scene with the headline on its calm area, or an asymmetric split with the visual taking at least half the width. Centered stacks only for a short hero with no visual. Long headlines align left.
- One primary and at most one secondary action in a hero. Removing or demoting a call to action changes the product, so list the extra CTAs in the direction and ask the user before removing, demoting or moving any of them.
- Nav stays quiet: logo, existing links, one button; "Log in" as a text link.
- Compose the first screen as a whole, with no dead empty band.
- Mobile: stack in reading order, visual after actions, simplify dense previews instead of shrinking them; no text under 11px.

### Pass 7 — Details

- Nested radius: inner = outer − padding, minimum 4. Not everything is a pill.
- Counts and meta become quiet (often mono, muted) text, not glowing pills. Shortcuts become keycaps.
- Charts: muted grid and labels, one accent on the thing that matters, other series in neutral steps. Choose the chart type for the data. One main chart dominates; secondary data uses a different form (ranked list, small table).
- Stat cards hold a label, a figure and a referenced change. No decorative sparklines or icons.
- Vary card widths so the grid has rhythm.
- Active state = small surface step plus hairline. Hover and visible focus states exist and stay in the palette.
- Logo = product name in the main family plus a simple flat mark if one exists.
- Apply the signature detail where it belongs, nowhere else.

### Pass 8 — Visuals

Read `references/visuals.md` before this pass.

- Remove decorative filler (glossy blobs, orbs, nebulas, floating cubes, robots, glowing brains).
- Dashboards and app screens rarely need generated images; their moments come from the product (charts, figures, real content, objects built in code).
- Landing heroes get a visual that shows something true: a product preview built in code with plausible data, and optionally a scene from the world.
- **Image generation policy.** Write the prompt (subject sentence, setting, light and palette, style, composition, exclusions, format) and show it to the user. Do not call any paid or external image service unless the user explicitly approves that specific generation. Without approval, leave a placeholder slot at the final image's exact size and position, visibly framed (thin hairline border or a tinted surface fill, layout radius, no text inside) so it reads as a reserved slot and not as an empty band. Put the prompt and target file name in the report.

### Pass 9 — Motion

- Remove looping motion on non-live things (`animate-pulse`, `animate-ping`, shimmer, breathing glows, floating, parallax).
- Remove `transition-all`, bouncy springs and hover scaling on cards.
- Keep motion that explains: quick color/surface change on hover, tiny scale-down on press, menus fade and rise a few pixels, changed numbers tween.
- Transition named properties only (color, background, border, opacity, transform). Never animate width, height, top, left, margins or large blurs.
- One easing curve, a few durations, at most one short entrance on load.

## Step 6 — Check

1. Render the result and compare it with the audit list line by line. Anything still present gets fixed.
2. Run the checklist below.
3. Run the template test: swap in another product's name. If the screen still fits, push the copy, the moments and the signature harder.

## Step 7 — Report

Give the user:

- The approved direction (five lines)
- Per pass, two or three lines on what changed
- Claims you removed or need confirmed
- Image prompts written and the placeholder slots/file names they fill
- For live-site or screenshot work: a note that the output is a redesigned page to hand to the site owner

## Do not

- Do not rename the product, even if the name contains "AI". Keep a real logo; redraw only a slop logo (emoji, sparkle tile, glossy orb) as a flat wordmark or one-color glyph.
- Do not add, remove or reorder features, sections or calls to action unless the user agrees. Meaningless placeholder content may be replaced with plausible content.
- Do not invent features, data, testimonials or metrics.
- Do not replace removed decoration with a new trend (glass, grain, noise, neon, bento).
- Do not reuse the same palette, type and layout for every product; the direction decides.
- Do not edit before the direction is approved (unless the user waived review).
- Do not call paid or external services (image generation or otherwise) without explicit approval.
- Do not install packages or add scripts for this skill; it ships none and needs none. (Rendering with tools you already have is fine.)

## Final checklist

- [ ] Direction written, approved, and every pass follows it
- [ ] All spacing on the 4px grid; equal things have equal sizes
- [ ] Icons, labels and numbers each align in one column
- [ ] One tinted neutral ramp, three text roles, one accent with ≥4.5:1 contrast where text is involved
- [ ] No hue gradients, gradient text, glows, colored shadows or blobs
- [ ] No emoji left in the interface; one icon set, one size, one stroke
- [ ] Type fits the character; weights 400–600; no uppercase tracked labels, italic emphasis or negative tracking on small text
- [ ] No exclamation marks, trailing periods on short UI strings (full sentences keep theirs), greeting headlines or unverified claims
- [ ] No call to action removed or demoted without the user's agreement; no new web font without approval
- [ ] Numbers in one format with tabular figures
- [ ] Nested radii add up; buttons share the control radius
- [ ] Hover, focus, selected and header states are each distinguishable
- [ ] Hero shows a real visual or product preview with a moment, or a framed placeholder at the final image's size and position plus a prompt in the report
- [ ] First screen composed as a whole; mobile stacks cleanly
- [ ] No looping or bouncy motion; one easing curve; no animated layout properties
- [ ] Template test passed

---

Adapted from unslop by Damir Sokolovsky (@heydamir), https://github.com/heydamir/unslop, CC BY 4.0 — see NOTICE.md.
