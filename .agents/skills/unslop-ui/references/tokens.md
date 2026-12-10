# Starting tokens

Defaults for each pass. If the project already has a sound system, keep its values and fix only how they are applied. Let the direction move these numbers; they are a starting point, not a house style.

## Spacing

Scale (px): 4, 8, 12, 16, 20, 24, 32, 40, 48, 64, 80, 96, 128. Any multiple of 4 is valid.

| Use | Value |
| --- | --- |
| Inside a control | 4–12 |
| Between related items (list rows) | 2–8 |
| Between groups (label and list, two cards) | 12–24 |
| Between sections | 32–64; landing sections 80–128 |
| Row height | 32 compact, 36 default, 40–44 touch |
| Panel / sidebar padding | ~16 |
| Card padding | 20–24 |
| Page edge padding | 24–32 |
| Nav → headline in a stacked hero | 96–128 desktop, 48–64 mobile |

## App layout

- Sidebar 240–280 wide; content fluid, capped around 1440–1600.
- Top bar or page header 56–64 tall.
- Nav rows 32–36, 2–4 apart; section label 24 above, 8 below.
- Stat cards: 3–4 per row on desktop, shared height, numbers only.
- Main chart: at least two thirds of content width, 280–360 tall. The block beside it is a list or table, not a second chart.

## Neutral ramps

Apps and dashboards: graphite (or similarly grey) surfaces. Landing pages: pick the ramp matching the world. Warm fits paper, wood, food, craft, people. Ink fits night, water, sky, technical. A custom ramp is fine if saturation stays very low.

### Dark

| Role | Graphite | Warm | Ink |
| --- | --- | --- | --- |
| Deepest (sidebar) | #0f0f10 | #12110f | #07080d |
| Page | #141415 | #161513 | #0b0d14 |
| Card | #19191b | #1c1a18 | #11141c |
| Raised (active row, input) | #232325 | #262421 | #1a1e28 |
| Primary text | #ededed | #efe9de | #eef0f5 |
| Secondary text | #a1a1a6 | #aaa398 | #a3a9b8 |
| Muted text, icons | #8a8a8f | #908b81 | #7e8699 |

### Light

| Role | Graphite | Warm | Ink |
| --- | --- | --- | --- |
| Page | #fafafa | #f7f4ee | #f5f7fa |
| Card | #ffffff | #fdfbf7 | #ffffff |
| Raised | #f4f4f5 | #efe9df | #eceff4 |
| Primary text | #171717 | #1f1b16 | #111827 |
| Secondary text | #525252 | #5e554a | #4b5565 |
| Muted text, icons | #6f6f6f | #6f675c | #646c7e |

- Hairline: primary text color at ~8% opacity (range 6–10%).
- Contrast (WCAG 2.x, checked): every text color above reaches at least 4.5:1 on every surface in its own column, including the raised surface. Muted values were darkened (light) or lightened (dark) from the upstream starting values so this holds; the warm light muted is #6f675c (5.07:1 on #f7f4ee, 4.61:1 on #efe9df). If you tint a custom ramp, re-check each text role against each surface: 4.5:1 for normal text, 3:1 only for large text (≥24px, or ≥18.66px at 600+) and non-text UI like icons and borders that carry meaning.
- Muted text is for meta and captions only; body text uses primary or secondary.
- Semantic (text-safe, ≥4.5:1 on every surface of the matching theme): positive #4cc38a (dark) / #107937 (light); negative #e85d62 (dark) / #cc2121 (light).

## Accent

- A real brand color wins. A hue-to-hue gradient is not a brand color unless the user says it is.
- No brand color: take it from the world. Warm → amber, coral, ember. Cool → cobalt, teal, sky blue. Natural → moss, sage. Avoid purple-to-blue unless the brand truly is purple.
- Text on accent ≥ 4.5:1. Use a darker shade when the accent is itself text on a light surface.
- Coverage: a few percent of the screen (primary action, selection, one key figure).

## Buttons

- Height: hero 44–48, nav 32–36. Horizontal padding 16–20.
- Primary on dark: off-white from the ramp with dark text, or the accent. Primary on light: primary text color as fill with white text, or the accent.
- Secondary: raised surface, hairline, primary text.
- Optional depth on dark buttons: `inset 0 1px 0 rgba(255,255,255,0.12)`.

## Type families (all free)

Use fonts the project already loads, or system fallbacks. Adding a new web font (a new dependency or network request) needs the user's approval; until then, apply the fallback stack for the chosen family so the screen still works.

| Character | Interface | Optional partner |
| --- | --- | --- |
| Precise, technical, calm | Geist, Inter, IBM Plex Sans | Geist Mono, IBM Plex Mono, JetBrains Mono (figures, meta) |
| Warm, friendly, human | Instrument Sans, DM Sans, Figtree | Instrument Serif or Newsreader (hero headline only) |
| Editorial, crafted | Inter or Instrument Sans | Newsreader, Instrument Serif, Fraunces (headlines) |
| Playful, bold | Space Grotesk, Bricolage Grotesque | a mono for small labels |

Fallback stacks (put the chosen family first, then the stack):

| Family | Fallback stack |
| --- | --- |
| Geist, Inter, IBM Plex Sans, Instrument Sans, DM Sans, Figtree | `system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif` |
| Space Grotesk, Bricolage Grotesque | `"Avenir Next", Avenir, "Segoe UI", system-ui, sans-serif` |
| Instrument Serif, Newsreader, Fraunces | `"Iowan Old Style", "Palatino Linotype", Palatino, Georgia, "Times New Roman", serif` |
| Geist Mono, IBM Plex Mono, JetBrains Mono | `ui-monospace, "SF Mono", Menlo, Consolas, "Liberation Mono", monospace` |

Display serifs are for large headlines only, never labels or buttons.

## Type scale

| Use | Size | Line height | Weight |
| --- | --- | --- | --- |
| Labels, meta, counts | 12 | 16 | 400 (mono welcome) |
| Captions, secondary | 13–14 | 20 | 400 |
| Body, nav items | 14–15 | 20–22 | 400–500 |
| Logo wordmark | 16–18 | 1 | 500–600 |
| Hero subhead | 18–20 | 28–30 | 400, secondary color, max ~36rem wide |
| Card figures | 28–32 | 1 | 500, tabular |
| Page title | 28–36 | 1.15 | 400–500 |
| Hero headline | 56–72 desktop, 36–44 mobile | 1.02–1.08 | 400–500 |

Tracking: 0 below 16px (about +0.01em is fine on small muted text); −0.02em from 40px; −0.03em from 56px.

## Radius

| Element | Radius |
| --- | --- |
| Keycap, tag, small button | 4–6 |
| Row, input, button | 8–10 |
| Card | 12–16 |
| Panel, window | 14–20 |

Nested: inner = outer − padding, never below 4. Example: 16 radius card with 8 padding → 8 radius children.

## Icons

Lucide (or the project's set), 16 or 18px, stroke 1.5, muted or secondary text color, 8–10px gap to label.

## Depth

- Dark: surface steps plus hairline; active row may use `inset 0 1px 0 rgba(255,255,255,0.12)`.
- Light: `0 1px 2px rgba(0,0,0,0.05)` for small elements, `0 8px 24px rgba(0,0,0,0.06)` for floating ones.

## Motion

Easing for everything: `cubic-bezier(0.22, 1, 0.36, 1)`.

| Use | Duration |
| --- | --- |
| Hover, press, toggles | 120–180ms |
| Menus, popovers, tooltips | 160–220ms |
| Entrances, sheets, layout changes | 300–500ms |
| Stagger | 40–60ms, max six items |

Enter rise 6–12px. Press scale 0.97–0.98. Transition only color, background, border, opacity, transform.

---

Values adapted (muted and semantic text colors adjusted for contrast) from unslop by Damir Sokolovsky (@heydamir), https://github.com/heydamir/unslop, CC BY 4.0.
