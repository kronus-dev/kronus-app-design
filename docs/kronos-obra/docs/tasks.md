# Plano de implementação

Tick each box as it's done. One commit per task.

- [x] 0. Check prerequisites: PHP ≥ 8.2, Composer, Node ≥ 20, npm, git. Tell me what's missing and how to install it on Windows before continuing.
- [x] 1. Create the Laravel app with the official Livewire starter kit (Livewire + Flux + Tailwind) **in the current folder**, keeping `docs/kronos-obra/` intact (create it in a temp folder and move it in if the installer needs an empty directory). SQLite, `git init`, first commit. Remove/hide the starter kit's auth screens from the navigation (no login for now), but keep them in the codebase.
- [x] 2. Theme: add the Kronos Escuro tokens to Tailwind/Flux (`docs/design-tokens.md`), Inter font, no-scrollbar utility, mobile layout component (`x-layouts.mobile`) with pinned header/footer slots and safe-area padding.
- [x] 3. `CurrentUser` service returning the simulated foreman "Aníbal" (config-driven); share to views.
- [x] 4. Migrations, models, enums (`MaterialRequestStatus`, `MaterialUnit`), factories and demo seeders (`docs/data-model.md`).
- [x] 5. Bottom bar component (icons-only, active expands) + avatar/profile placeholder + Assiduidade placeholder.
- [x] 6. Início screen.
- [x] 7. Novo pedido passo 1 (Obra) with draft persistence.
- [x] 8. Adicionar material (create + edit), photo upload via camera/gallery, validation messages in pt-PT.
- [x] 9. Novo pedido passo 2 (Materiais): cards, remove with confirm, pinned add/send area, send → status log + toast.
- [x] 10. Pedidos list: date groups, unified order cards with progress bar, search, FAB.
- [x] 11. Filtros bottom sheet (Estado multi, Período) + removable active chips, persisted in the query string.
- [x] 12. Ordenar dropdown (recentes, antigos, por estado, por obra) with matching grouping.
- [x] 13. Order detail (materials, photos, notes, status log timeline).
- [x] 14. Dev-only action to advance an order's status (for testing the log).
- [x] 15. Pest tests for all of the above; check every screen at 390 px and on desktop (no page side scroll).
- [x] 16. Splash / simulated sign-in by mobile number with the spinner → "Olá" → fade into the app animation; "Terminar sessão" on Perfil.
