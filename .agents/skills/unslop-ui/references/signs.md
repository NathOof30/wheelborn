# AI-UI signs and their fixes

Walk every group during the audit. Record each sign with its file and line. Format: **sign** → fix.

## Color and surfaces

- **Hue-to-hue gradients** (violet→blue, purple→pink) on backgrounds, cards, buttons, active nav → one neutral surface; accent only where it means something
- **Gradient text** in headings, figures or the logo → solid primary text
- **Colored glows** (`shadow-[0_0_20px_rgba(...)]`, drop-shadow on emoji, glowing pills) → remove; use surface steps and hairlines
- **Radial washes or blurred blobs** behind content → remove
- **Neon or high-contrast colored borders** → hairline at 6–10% of primary text color
- **Many near-identical tints** for text (five lavenders) → three text roles from one ramp
- **Everything highlighted** so nothing leads → one accent, once or twice per screen
- **Glass cards** with inner white highlight and colored shadow → plain raised surface plus hairline

## Type

- **Headings at 800–900 weight** → 400–500, hierarchy through size
- **UPPERCASE wide-tracked labels** → sentence case, normal tracking
- **Too many sizes and weights** → a short scale, weights 400 and 500
- **Mixed number formats** (`$48,210` beside `$124,860.40`, zero-padded `07`) → one format, tabular figures
- **Negative tracking on small text** → zero or slightly positive
- **Italic for emphasis** → color or weight instead

## Icons

- **Emoji as icons, decoration or status** → one line-icon set, or nothing
- **Emoji inside counts** (`18 👤`) → the plain number
- **Icons in many sizes and colors** → one size, one stroke, text-role color
- **Icons drifting off their column** → fixed icon box width
- **Sparkle for anything "AI"** → remove, or a plain icon only where it explains

## Spacing

- **Arbitrary values** (`mt-[13px]`, `h-[31px]`) → 4px-grid steps
- **Uneven row heights or gaps** in one list → one height, one gap
- **Groups closer to neighbors than to their own items** → tighter inside, looser between
- **Different padding in sibling cards** → one padding
- **Big gap above, cramped below** a section → balanced rhythm

## Copy

- **Greeting headline** (`Welcome back, Sam! 👋`) → page name or period as title
- **Exclamation marks, `!!`** → plain statement
- **Change with no baseline** (`+12%!!`) → `+12% vs last month`
- **Wordy placeholders** (`Search anything...`) → `Search`
- **Hype words** (supercharge, seamless, unlock, magic, revolutionize) → what it actually does
- **Trailing periods** on labels and buttons → none
- **Fake-looking data** (`$123,456`, `[X]`) → plausible values

## Components

- **Glowing pills** for counts, plans, shortcuts, status → quiet mono text or a keycap
- **`PRO` / `New ✨` / `Beta 🚀` badges** everywhere → remove, or one quiet text badge
- **Everything a full pill** → radius by size, nested radius math
- **Rainbow, glowing or pill-shaped chart bars; uppercase axis labels** → one or two series, muted grid and labels, one highlight
- **Whole chart in shades of the accent** → neutral steps, accent on the key item only
- **Sparklines or mini bars on every stat card** → label, figure, referenced change
- **Row of equal cards with the same chart** → one main chart, compact stats, varied widths
- **Logo as gradient tile, sparkle, glossy orb or gradient wordmark** → product name as text plus a flat one-color mark

## Landing pages and heroes

- **Pill badge above headline** (`✨ Introducing v2`) → remove, or a quiet text link if it is real news
- **Generic headline** that fits any product → what this product does, for whom
- **Gradient or shimmer headline** → solid text
- **Floating blobs, orbs, grids, glowing lines** behind hero → plain background or one real visual
- **Everything centered and stacked** with picture below → asymmetric split or text over a large product view
- **Three+ buttons, or chips and avatars under the buttons** → one primary, at most one secondary
- **Unsourced social proof** (user counts, avatar rows, star ratings) → confirm with the user; quiet and specific, or removed
- **Parallax, scroll-floating elements** → static layout
- **Feature cards each with emoji, bold title and vague line** → fewer features, concrete copy, line icons or none

## Visuals

- **Glossy 3D blobs, liquid chrome, purple nebula** as hero → the product itself or one concrete metaphor
- **Robots, glowing brains, circuits, holograms** for AI → remove, or show what the AI produces
- **Text, buttons or logos baked into an image** → real HTML text over a clean image
- **Image with a hard edge or a mismatched black** → match the page background, soft edge mask
- **A visual on every section** → one visual where it helps, usually the hero

## Motion

- **Pulse, ping, breathing glow** on non-live things → static
- **`transition-all`, hover scale on cards** → color or surface change on hover, tiny scale-down on press
- **Bouncy springs, overshoot** → one ease-out curve
- **Everything flying in from different sides** → one short fade-and-rise, small stagger
- **Animating width, height, top, left** → transform and opacity

## Template fallback (check after the passes)

Not slop, but what a cleanup drifts into when no decision was made:

- Flat grey page, default sans, white text, old brand color on one button, for a product whose world is warm or bright → tint the ramp toward the world, take the accent from it
- Headline that still fits after swapping the product name → use this product's own nouns
- Hero visual that is an empty box or generic picture → a coded product preview or an image from the world
- Same layout, type and palette as the last product you did → let the direction choose

---

Adapted from unslop by Damir Sokolovsky (@heydamir), https://github.com/heydamir/unslop, CC BY 4.0.
