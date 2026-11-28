# Kronos Obra — app de requisição de material

Mobile-first web app for **Kronos** (construction company) foremen ("encarregados") to request materials for a construction site, with an attendance area to come. Companion to the Kronos HR dashboard and built on the same stack and design language.

## Stack

- **New project from scratch:** Laravel (latest) + the official **Livewire starter kit** (Livewire + free **Flux UI** + Tailwind v4). Database: SQLite for local development.
- Same design language as the Kronos HR dashboard (designed separately). Later this app may share a database with it (sites, employees), so keep sites and people in their own tables with clear names.
- Use Flux components wherever one exists (`flux:input`, `flux:select`, `flux:textarea`, `flux:button`, `flux:badge`, `flux:modal`/flyout, `flux:dropdown`). Style them with our tokens; do not hand-roll look-alikes.
- Photos: Livewire `WithFileUploads`, stored on the `public` disk (`material-requests/{id}/`), images only, max 10 MB, resize/compress server-side.

## Rules that must not be broken

1. **UI copy in European Portuguese (pt-PT).** Code identifiers, DB columns and comments in English.
2. **Mobile first.** Designed at 390 × 844. Must also work on desktop browsers with no horizontal page scroll.
3. **Big touch targets — users wear work gloves.** Inputs, selects and buttons ≥ 56 px tall; primary buttons 64 px; icon buttons ≥ 48 × 48; generous padding (24 px screen edges).
4. **No real login yet.** The splash takes any mobile number (`SignInSession` keeps only a session flag). The current user is **"Aníbal Lourenço"** (role: Encarregado) from a single `CurrentUser` service/config value so it can be swapped for auth later. Never hard-code the name in views.
5. **Dark theme** ("Kronos Escuro") with pastel accents. Status colours use only greys, yellow, orange and greens (see `docs/design-tokens.md`).
6. **No visible scrollbars.** Horizontal chip rows scroll but hide the bar. Pinned top bars and bottom action areas; content scrolls underneath.
7. **No side scroll on the page itself.**
8. Brand shown in the app is **"Kronos"**.
9. **Buttons never change size because of their label.** When a label or state changes (selected option, active tab, open/closed, bold when selected), the button keeps its width: size it for the longest label (e.g. stack hidden copies in one grid cell) and keep border width and font weight the same across states.

## Where things are

Paths below are relative to `docs/kronos-obra/`.

- `docs/spec.md` — screens, flows, behaviour, copy.
- `docs/data-model.md` — tables, enums, seed data.
- `docs/design-tokens.md` — colours, type, spacing, component specs.
- `docs/tasks.md` — build plan in order; tick items as you go.
- `design/index.html` + `design/screens/*.html` — static visual references of every screen (open in a browser at 390 px wide). Match them closely; they are reference only, not production code.

## Working agreement

- Work through `docs/tasks.md` in order; one commit per task.
- Write Pest feature tests for every Livewire component (create order, add/remove material, filters, sort, status log).
- Ask before adding new dependencies beyond Laravel/Livewire/Flux/Intervention Image. Don't require Flux Pro; if a component is Pro-only, build it with Blade + Tailwind in the same style.
- If a design detail is unclear, follow the screen references; if still unclear, ask.
