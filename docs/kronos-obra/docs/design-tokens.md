# Design tokens — Kronos Escuro (mobile)

Font: **Inter** 400/500/600/700. Base 15–16 px for body and inputs (16 px in inputs avoids iOS zoom).

## Colours

| token | value | use |
|---|---|---|
| bg | #15181E | app background, pinned bars |
| surface | #1C2027 | cards, inputs |
| surface-2 | #22262E | avatar, icon buttons |
| surface-raised | #2C313B | dropdown menus |
| border | #292D36 | card borders, dividers |
| border-input | #343944 | inputs, selects |
| text | #E8EAED | primary text |
| text-2 | #B8BEC7 | labels |
| text-3 | #9AA1AC | secondary text, placeholders |
| accent-mint | #CDEBD9 | brand accent: Kronos mark, step bars, number badges, active filter |
| accent-sand | #F4D9B8 | Assiduidade icon tile |
| primary-btn | #FFFFFF on #15181E text | main CTAs (Seguinte, Enviar, Adicionar ao pedido, Ver N pedidos, FAB) |
| nav-bg | #FFFFFF | bottom bar |
| nav-active | #2E333B bg, #FFFFFF text | active tab pill |
| nav-icon | #1F2328 | inactive tab icons |
| danger-soft | #F4C9A2 | remove icon |

Status colours: see `data-model.md` (greys, yellow, orange, greens only — keep it that way).

## Radius & spacing

- Screen padding 24 px. Card padding 20–22 px. Gap between cards 20 px; between groups 40 px; between form fields 22–24 px.
- Radius: inputs/buttons 12–14 px, cards 18–22 px, sheets 28 px top, pills/chips 999 px.

## Sizes (gloves!)

- Inputs / selects: 56 px. Primary buttons: 64 px. FAB: 68 px circle. Icon buttons: ≥ 48 px. Chips: 44–48 px. List option rows: 56–60 px. Photo buttons: 104 px.

## Components

- **Select**: `appearance:none`, custom chevron 20 px, 18 px from right; right padding 48–52 px.
- **Pinned top bar**: bg, bottom border `#252931`, shadow `0 10px 18px -8px rgba(0,0,0,.6)`.
- **Pinned bottom action area**: same treatment, shadow upwards.
- **Bottom sheet** (Filtros): `#1C2027`, 28 px top radius, handle 44×5, backdrop `rgba(5,6,8,.72)`.
- **Dropdown menu** (Ordenar): full card width, `#2C313B`, border `#454C57`, radius 18, padding 6, shadow `0 4px 10px rgba(0,0,0,.45), 0 24px 56px rgba(0,0,0,.75)`, list dimmed with `rgba(5,6,8,.55)`.
- **Order card**: ref + date (12 px, text-3), badge, title 19 px/600, site with pin, 4-segment progress bar (6 px tall, gap 6, labels 12 px).
- **Bottom bar fade**: gradient `rgba(21,24,30,0) → #15181E` 170 px tall behind bar/FAB.
- **No visible scrollbars** (`scrollbar-width:none` + `::-webkit-scrollbar{display:none}`).

## Icons

Stroke icons, 1.8–2 px stroke (Heroicons outline or Lucide match the references). Never emoji.
