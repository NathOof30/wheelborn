# Visuals

How to replace filler with a visual that belongs to the product, and how to prepare an image prompt safely.

## 1. Decide what the visual is

1. **Does this screen need one?** Dashboards, settings and most app screens do not. Landing heroes, empty states and onboarding often do.
2. **Show the product first.** Build a preview in code of what the page already promises, using the project's components or careful HTML in the new palette, with plausible data. Show the one moment that proves the headline, not the whole app (one booked slot in a calendar, one diff with a comment, one streak on a card). Showing what the copy claims is not inventing a feature.
3. **Add a moment inside it.** A rendered object (payment card, parcel, notebook) or a carefully drawn chart makes the preview feel real. Physical objects can often be built in code: soft gradient within one hue, a chip, a number.
4. **Optionally, a scene.** The strongest landing hero is a wide scene from the product's world with calm space for the headline and the product preview rising from the bottom edge. This needs a generated or supplied image.
5. **Write the subject as one sentence** before any prompt. If it cannot be said in one sentence, it is not ready.

Avoid unless the product is literally about them: glossy blobs, orbs, nebulas, liquid chrome, floating cubes, neon circuits, holograms, glowing brains, robots, rockets, crystals.

## 2. Styles that tend to work

Pick one that fits the character and keep it for the whole page.

| Style | Fits |
| --- | --- |
| Painted landscape with one subject, open sky for text | Warm, hopeful, human products |
| Cinematic photo of one object on a plain field, dramatic light | Calm, serious, trustworthy products |
| Soft stylized 3D, matte materials, gentle light | Playful, friendly products |
| Studio render of a real product object | Anything touching the physical world |
| One optical phenomenon on a dark field | Technical and data products |
| One-ink engraving or print on a tinted page | Heritage, craft, editorial brands, only when the whole page lives in that style |

What tends to fail:

- Asking the model for film or paper grain (often produces checker artifacts); add texture in code if needed.
- A print style on one image while the rest is a plain modern UI; it reads as a filter.
- Several subjects or a collage.
- Any purple/blue glossy abstraction.

## 3. Prompt recipe

Assemble in this order:

1. **Subject** — the one sentence, concrete and physical.
2. **Setting** — simple.
3. **Light and palette** — matched to the page; name the page background hex so edges can blend, and the light direction.
4. **Style** — one clear direction from the table above.
5. **Composition** — where the subject sits so text has room (e.g. "subject in right half, empty calm space on left"). For a full-hero scene: 16:9 or wider, keep the lower fifth calm for the product preview.
6. **Exclusions** — no text, letters, logos, UI or watermark.
7. **Format** — the slot's aspect ratio at 2× display size.

For a single object: one object, studio lit, on a plain background in the exact page color, soft contact shadow, at the angle the layout needs ("tilted 20°, seen slightly from above").

## 4. Generation policy (mandatory)

- Default is **suggest only**: write the prompt, the intended size and the target file name, and show them to the user.
- Do not call any image-generation service, MCP server or API, paid or not, unless the user explicitly approves that specific generation (prompt, service, size). Approval for one image does not cover the next.
- If approved: run once, judge against the one-sentence subject and the palette, and adjust the prompt rather than rerolling blindly. Save the result into the project's assets, never as a temporary URL.
- If not approved or no tool is available: leave a placeholder slot matching the final image's size and position, visibly framed with a thin hairline border or a tinted surface fill, the layout's radius and no text inside. It must read as a reserved slot, not an empty band, and nothing unfinished ships by accident. Put the prompt and file name in the report.
- The user may also supply their own image; place it with the rules below.

## 5. Placing an image

- WebP or AVIF at 2× display size, fixed dimensions to avoid layout shift, high load priority for a hero image, real `alt` text describing what is shown.
- Match edges to the page background. If they do not match, fade with a mask (e.g. `mask-image: radial-gradient(closest-side, #000 70%, transparent)`) or a gradient overlay in the page color.
- Objects placed into UI can overlap a card edge, slightly rotated, with a soft shadow in the ramp's darkest color.
- To show real UI on a device image, use a straight-on device, measure the screen rectangle, overlay HTML and transform both together so text stays sharp.
- Keep one story across the visual: names, numbers and amounts in the preview and in any object must match.
- Static, or one slow subtle motion that fits the subject. No parallax.
- A duotone into the page palette (grayscale image under a `mix-blend-mode: color` layer, or an SVG color-matrix filter) can make an image feel native. Use only when it fits the character.

---

Adapted from unslop by Damir Sokolovsky (@heydamir), https://github.com/heydamir/unslop, CC BY 4.0.
