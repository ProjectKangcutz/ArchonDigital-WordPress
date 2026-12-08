---
name: "ArchonDigital — Cinematic Tech Precision"
description: "High-precision digital product storefront design system pairing deep navy architectural surfaces, crisp light-mode catalog grids, and restrained cyan technical accents."
---

## Overview

ArchonDigital is a professional web development brand offering WordPress themes, WordPress plugins, website templates, and digital development resources. The design system embodies **Cinematic Tech Precision**: authoritative, engineered, and conversion-focused without SaaS clichés.

The visual language contrasts deep, cinematic navy headers (`#000E20` and `#10243B`) with spacious, crisp light-mode catalog surfaces (`#F3F6FA` and `#FFFFFF`). Sharp typographic hierarchy pairs **Manrope** for architectural headlines, **Inter** for scannable product descriptions and UI controls, and **JetBrains Mono** for version tags, compatibility specs, and technical metadata.

### Do's and Don'ts

- **Do** pair dark cinematic hero/footer sections (`#000E20` / `#10243B`) with crisp light-mode catalog browsing surfaces (`#F3F6FA` / `#FFFFFF`).
- **Do** use Accent Cyan (`#29D5E8`) sparingly for active focus states, live indicators, and high-contrast dark-surface highlights. On light surfaces, use `secondary` (`#006973`) for accessible cyan-family text and links.
- **Do** use `JetBrains Mono` for product versions, WordPress/PHP compatibility labels, eyebrows, and pricing figures (`tabular-nums`).
- **Don't** use excessive gradients, glassmorphism (`backdrop-blur`), neon glow blobs, or oversized decorative graphics.
- **Don't** invent unverified sales counts, customer counts, or performance statistics.

## Colors

The palette preserves ArchonDigital's core brand colors verbatim while providing contrast-compliant surface, text, and border tokens for both dark cinematic bands and light product-discovery grids.

- **Primary Navy (`#10243B` / `primary`):** Authoritative brand anchor for primary actions on light surfaces, headings, and elevated dark cards.
- **Deep Background (`#000E20` / `deep-background`):** Cinematic dark canvas for the store header and technical footer.
- **Accent Cyan (`#29D5E8` / `accent-cyan`):** Precision technical highlight for active indicators, search focus rings, and dark-surface CTAs.
- **Light Background (`#F3F6FA` / `surface`):** Clean, neutral catalog canvas that keeps product previews and pricing scannable.
- **White (`#FFFFFF` / `surface-container-lowest`):** Crisp card and toolbar surface.

```yaml
colors:
  primary-navy: "#10243B"
  on-primary-navy: "#FFFFFF"
  deep-background: "#000E20"
  on-deep-background: "#F3F6FA"
  accent-cyan: "#29D5E8"
  on-accent-cyan: "#001F23"
  light-background: "#F3F6FA"
  white: "#FFFFFF"
  primary: "#10243B"
  on-primary: "#FFFFFF"
  primary-container: "#1E3149"
  on-primary-container: "#D3E4FF"
  secondary: "#006973"
  on-secondary: "#FFFFFF"
  secondary-container: "#CEF8FF"
  on-secondary-container: "#001F23"
  surface: "#F3F6FA"
  on-surface: "#10243B"
  surface-container-lowest: "#FFFFFF"
  surface-container-low: "#EEF1F5"
  surface-container: "#E0E3E7"
  surface-container-high: "#D3E4FF"
  on-surface-variant: "#44474D"
  outline: "#74777E"
  outline-variant: "#C4C6CD"
  dark-surface: "#000E20"
  on-dark-surface: "#F3F6FA"
  dark-surface-elevated: "#071C33"
  dark-surface-card: "#10243B"
  dark-outline: "#1E3149"
  dark-on-surface-muted: "#99ACC9"
  success: "#006973"
  on-success: "#FFFFFF"
  error: "#BA1A1A"
  on-error: "#FFFFFF"
```

## Typography

A three-font technical hierarchy: **Manrope** delivers geometric authority for display and card headings, **Inter** ensures effortless legibility across descriptions, filters, and buttons, and **JetBrains Mono** grounds technical metadata, version strings, and catalog eyebrows.

```yaml
typography:
  display-lg:
    fontFamily: "Manrope"
    fontSize: 48px
    fontWeight: 700
    lineHeight: 56px
    letterSpacing: -0.75px
  display-lg-mobile:
    fontFamily: "Manrope"
    fontSize: 32px
    fontWeight: 700
    lineHeight: 38px
    letterSpacing: -0.5px
  headline-lg:
    fontFamily: "Manrope"
    fontSize: 36px
    fontWeight: 700
    lineHeight: 44px
    letterSpacing: -0.5px
  headline-lg-mobile:
    fontFamily: "Manrope"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Manrope"
    fontSize: 24px
    fontWeight: 700
    lineHeight: 32px
    letterSpacing: -0.25px
  title-lg:
    fontFamily: "Manrope"
    fontWeight: 600
    fontSize: 20px
    lineHeight: 28px
    letterSpacing: -0.1px
  title-md:
    fontFamily: "Manrope"
    fontWeight: 600
    fontSize: 18px
    lineHeight: 24px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Inter"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 26px
    letterSpacing: 0px
  body-md:
    fontFamily: "Inter"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Inter"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Inter"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
  label-md:
    fontFamily: "Inter"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
  label-sm:
    fontFamily: "JetBrains Mono"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.6px
  mono-md:
    fontFamily: "JetBrains Mono"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
  mono-sm:
    fontFamily: "JetBrains Mono"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 16px
    letterSpacing: 0.2px
```

## Layout & Spacing

The storefront uses a **12-column Fixed-Max-Width Grid** (`max-w-7xl` / `1280px` container) with generous outer margins (`32px` on desktop, `16px` on mobile) and a strict `4px` / `8px` spacing scale. Product discovery grids use 3 columns on desktop, 2 columns on tablet, and 1 column on mobile with `24px` gutters.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 64px
  page-margin: 32px
```

## Elevation & Depth

Hierarchy relies on **clean surface contrast and hairline borders** rather than heavy drop shadows. Light-mode product cards sit on `#FFFFFF` over the `#F3F6FA` canvas with `1px` `outline-variant` borders and a subtle `0 4px 16px rgba(16, 36, 59, 0.06)` hover lift. Dark cinematic sections use `#000E20` as the base with `#071C33` and `#10243B` stepped surfaces framed by `1px` `#1E3149` (`dark-outline`) borders.

## Shapes

Precision-engineered geometry: crisp `8px` (`DEFAULT`) corners for cards and inputs, `6px` (`sm`) for badges and chips, and `12px` (`md`) for larger containers. Avoid overly bubbly pill shapes except for compact status tags (`full`).

```yaml
rounded:
  sm: 6px
  DEFAULT: 8px
  md: 12px
  lg: 16px
  full: 9999px
```

## Motion & Micro-interaction

Transitions are crisp and immediate, reinforcing technical precision. Interactive hover states and border highlights resolve in `150ms` with `ease-out`; card elevation shifts complete in `200ms`. Nothing loops or animates purely for decoration.

```yaml
motion:
  state-change:
    duration: 150ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 200ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
```

## Voice & Content Strategy

- **Tone of voice:** Direct, technical, trustworthy, and clear. Bilingual support where specified (English product titles & technical specs with Indonesian supporting catalog copy as provided).
- **Capitalisation:** Sentence case for descriptions and controls; Title Case for product names and headings; UPPERCASE `JetBrains Mono` for eyebrow labels and technical status tags.
- **Button and action labels:** Action-oriented verb phrases (`View Details`, `Live Demo`, `Add to Cart`, `Browse Catalog`).
- **Numbers & formatting:** Currency in USD or IDR formatted consistently with `tabular-nums`, semantic version tags (`v2.4.0`), and real technical compatibility tags (`WP 6.7+`, `PHP 8.2+`, `WooCommerce`).

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Chip** → `@components/chip.html` — `chip-action`, `chip-input`, `chip-with-icon`
- **Searchbar** → `@components/searchbar.html` — `searchbar-standard`, `searchbar-with-suggestions`
- **Select** → `@components/select.html` — `select-native`, `select-custom`
