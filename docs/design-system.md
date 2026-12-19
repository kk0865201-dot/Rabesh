# Rabesh design system

One visual language for the Flutter app and the web control panel, in Arabic (right to left) and English (left to right).

The app frame (side menu, app bars, bottom navigation) is dark. Content areas stay light, so tables and forms stay easy to read for merchants who aren't used to computers (SRS §2.3).

## Colour tokens

| Token | Value | Use |
|---|---|---|
| `asphalt` | `#1C2026` | App bars, side menu, bottom navigation, headings |
| `graphite` | `#2A3038` | Hover and selected states in the frame |
| `steel` | `#5B6472` | Secondary text (6.0:1 on white, 5.5:1 on `concrete`) |
| `concrete` | `#F4F5F7` | Page background |
| `surface` | `#FFFFFF` | Cards, tables, forms |
| `signal` | `#F5A524` | The single accent: main buttons, active tab, fitment badge outline |
| `road-line` | dashed 2 px `signal` | Section dividers |

**Rule for `signal`:** text on a `signal` background is always `asphalt` (8.0:1). Never use `signal` as text or as the only marker on a light background: on white it is only 2.0:1. There it is decoration, so an icon or text must carry the meaning.

## Order status badges

A tinted background with dark text. Every pair passes WCAG AA (4.5:1).

| Status | Background | Text | Contrast |
|---|---|---|---|
| `pending` | `#F1F5F9` | `#334155` | 9.5:1 |
| `accepted` | `#DBEAFE` | `#1E40AF` | 7.2:1 |
| `prepared` | `#EDE9FE` | `#5B21B6` | 7.6:1 |
| `out_for_delivery` | `#FEF3C7` | `#92400E` | 6.4:1 |
| `delivered` | `#DCFCE7` | `#166534` | 6.5:1 |
| `rejected`, `cancelled` | `#FEE2E2` | `#991B1B` | 6.8:1 |
| `returned` | `#FCE7F3` | `#9D174D` | 6.7:1 |

A badge always shows the status word, never colour alone.

## Type

| | Font |
|---|---|
| Arabic text | IBM Plex Sans Arabic |
| English text, numbers, prices, codes | Inter |

- Sizes: 12, 14, 16, 20, 24, 32.
- Numbers, prices and codes are shown left to right in both languages (SRS §3.4).

## Two directions

- Use *start* and *end*, never left and right.
  - Panel: Tailwind `ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`.
  - App: `EdgeInsetsDirectional`, `AlignmentDirectional`.
- Direction icons (back arrows, chevrons) flip with the language. Logos and the fitment tick don't.
- The language switch shows each language in its own script: "English" and "العربية".

## Spacing and shape

- 4-point spacing grid: 4, 8, 12, 16, 24, 32.
- Corner radius: 8 (inputs), 12 (cards), fully rounded (badges).
- Touch targets: at least 48 dp.

## Icons

Material Symbols on both front-ends. Each part category gets one icon.

## Signature elements

- **Fitment badge:** a green tick and "يناسب سيارتك: Toyota Corolla 2015 1.8" or "Fits your Toyota Corolla 2015 1.8", inside a `signal` outline.
- **Road-line dividers.**
- **Order timeline:** a vertical stepper whose connecting line is a dashed road line.
- **Empty states:** an icon, one sentence and one action, for example "No compatible parts yet. Try the catalogue search."
