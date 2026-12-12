# NEXUS — Brand identity & design system

## Name, slogan, keywords
- **NEXUS Conference**
- **Connecting Research. Shaping Tomorrow.**
- **SCIENCE · TECHNOLOGY · INNOVATION**
- Direction: *Modern Academic + Technology*

## Logo

![NEXUS logo](../assets/images/logo.svg)

**Concept — a geometric "N" built as a bridge:**
- **Two pillars** (Forest Green) — research and academia, solid and credible.
- **The bridge** (Emerald diagonal) — technology connecting the disciplines.
- **The copper node** in the centre — the *nexus*: the point where ideas meet. A thin gap around it
  makes it read as a connection point, not a decoration.
- **Two small emerald points** inside the open ends of the pillars — open connections to new fields.

The wordmark **NEXUS** is drawn with custom geometric letter shapes (no font file needed), so it
looks identical everywhere. The small **CONFERENCE** label uses Space Grotesk when available.

| File | Use |
|---|---|
| `assets/images/logo.svg` | full logo for light backgrounds (documents, white pages) |
| `assets/images/logo-light.svg` | full logo for dark backgrounds (navbar, footer, dashboard) |
| `assets/images/logo-icon.svg` | icon only, light backgrounds |
| `assets/images/logo-icon-light.svg` | icon only, dark backgrounds |
| `assets/images/favicon.svg` | icon on a Forest Green tile (browser tab) |
| `favicon.ico` | 16/32/48 px favicon for old browsers |
| `assets/images/apple-touch-icon.png` | 180 px phone home-screen icon |
| `assets/images/icon-512.png` | 512 px icon for social media / slides |

All SVGs are clean, editable vector files with a proper `viewBox` and transparent background
(except the favicon tile). Rules: keep the proportions, never recolor with other colors, keep
clear space around the logo equal to the width of one pillar, minimum icon size 16 px.

## Colors

| Role | Name | HEX | Use |
|---|---|---|---|
| Primary | Forest Green | `#123C35` | hero, navbar, footer, headings, dark sections |
| Secondary | Emerald | `#20A58A` | icons, highlights, borders, focus rings |
| Accent | Warm Copper | `#E9A66B` | small accents, countdown, CTA buttons (with dark text) |
| Background | Soft Off White | `#F7F8F5` | page background |
| Surface | White | `#FFFFFF` | cards, forms |
| Secondary text | Muted Gray | `#66736E` | descriptions, metadata |

Derived shades (in `style.css`): `--emerald-700 #17806A` is used for buttons and links on light
backgrounds because white text on it reaches a **4.85 : 1** contrast (WCAG AA); `#20A58A` alone gives
only 3.1 : 1 with white text. Copper is always used with Forest Green text (5.8 : 1).

## Typography
- **Source Serif 4** — headings, numbers, countdown (semi-bold serif, academic look; replaced Space Grotesk in December 2026)
- **Inter** — body text; **Inter SemiBold** — buttons

## Components (all in `assets/css/style.css`)
`.btn-primary` (emerald) · `.btn-copper` · `.btn-outline-forest` · `.nexus-card` · `.person-card` ·
`.eyebrow` (small label with a copper line) · `.page-hero` · `.cta-band` · `.status-badge` ·
`.topic-chip` · `.session-item` · `.form-card`
