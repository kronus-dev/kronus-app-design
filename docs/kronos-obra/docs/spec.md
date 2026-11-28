# Especificação funcional

User: foreman ("encarregado"), simulated as **Aníbal Lourenço** (avatar initials "AL", greeted by first name). All copy below is final pt-PT unless marked as an example.

## Navigation

- **Bottom bar** (Início, Pedidos, Assiduidade): floating white pill, 24 px from the screen edges, 24 px from the bottom.
  - Inactive tabs: **icon only** (72 × 56 tap area, `aria-label` with the name).
  - Active tab: **expands** to icon + label, dark graphite pill `#2E333B`, white bold text. No green in the bar.
  - Icons: house (Início), list (Pedidos), calendar with tick (Assiduidade).
- **Profile**: avatar with initial ("R") top-right of Início and Pedidos opens the profile (placeholder page for now).
- The two "Novo pedido" steps and "Adicionar material" have **no bottom bar**.
- A soft gradient fade sits behind the bottom bar so cards fade out under it.

## 0. Entrar (`/entrar`) — splash

- Shown to anyone not signed in (every other screen redirects here, then continues to the screen that was asked for).
- Brand "Kronos", heading "Por favor, insira o seu número de telemóvel", field "Número de telemóvel" (placeholder "912 345 678"), primary button "Entrar" (Enter also submits).
- Sign-in is simulated: any number with at least 9 digits works ("+351" / "00351" and spaces are accepted). Errors: "Insira o seu número de telemóvel." / "O número tem de ter pelo menos 9 algarismos." In local/dev a hint says "Versão de teste: qualquer número serve."
- Animation: the form fades out, a spinner with "A entrar…" shows for at least 1.4 s, then "Olá, Aníbal" (name in mint) appears big and bold, and fades out into the next screen.
- Perfil shows the number and a "Terminar sessão" button that returns here.

## 1. Início (`/`)

- Header: Kronos mark ("K" tile) + "Kronos" left, avatar right.
- Greeting: "Sexta, 27 de novembro · Encarregado" (date localised), "Olá, Aníbal" (first name).
- Two large CTA cards (dark cards, pastel icon tiles):
  - **Encomendar material** — "Requisitar material para a obra" → Novo pedido passo 1. Icon tile mint.
  - **Assiduidade** — "Registar presenças da equipa" → Assiduidade (placeholder "Em breve"). Icon tile sand.
- "Últimos pedidos" (2 most recent) + "Ver todos" → Pedidos.

## 2. Novo pedido — passo 1 · Obra

- Pinned top: back, "Novo pedido de material", step bar "Passo 1 de 2 · Obra" / "Seguinte: Materiais" (2 segments).
- "Pedido por **Aníbal Lourenço**" — information only (avatar + text), not a field.
- **Obra** — select of active sites (`sites` table). Custom chevron 18 px from right edge.
- **Morada da obra** — prefilled from the site, editable (delivery may be elsewhere). Helper: "Preenchida a partir da obra. Pode corrigir se a entrega for noutro local."
- Pinned bottom: **Seguinte: materiais** (white, 64 px, no icon). Validates Obra + Morada.
- The draft order is kept in session/DB draft so going back does not lose data.

## 3. Novo pedido — passo 2 · Materiais

- Pinned top: back to step 1, step bar "Passo 2 de 2 · Materiais" + "N materiais".
- Site summary card (pin icon, name, address) with **Alterar** → step 1.
- One **closed card per material**: number badge, description, quantity + unit, "1 foto"/"Sem foto", edit (opens Adicionar material prefilled) and remove (confirm) buttons, 48 × 48.
- **Observações do pedido** (optional, order-level).
- Pinned bottom area (content scrolls up underneath as materials are added):
  - **+ Adicionar material** — 64 px, dashed border → Adicionar material.
  - **Enviar pedido · N materiais** — white, 64 px. Disabled with 0 materials.
- On send: create order with status `requested`, write the first status-log entry, redirect to Pedidos with a toast "Pedido enviado".

## 4. Adicionar material

- Pinned top: close (X), "Adicionar material", subtitle "Material N · {obra}".
- **Quantidade** (decimal, numeric keypad, > 0, required) + **Unidade** (select: kg, m, un., m², m³, L, sacos; required).
- **Tipo de material** — free text (textarea), required. Helper: "Inclua marca, medida ou referência, se souber."
- **Fotografia (opcional)** — two 104 px buttons: **Tirar foto** (`accept="image/*" capture="environment"`) and **Galeria** (`accept="image/*"`). Show a thumbnail with remove once added. One photo per material (can be extended later).
- **Nota sobre este material** (optional).
- Pinned bottom: **Cancelar** (outline) + **Adicionar ao pedido** (white, wider). When editing, the label becomes **Guardar alterações**.

## 5. Pedidos

- Pinned top: "Pedidos" + avatar; search ("Pesquisar material, obra ou nº") + **Filtros** button (56 × 56; when filters are active: mint outline + count badge); row with "N pedidos" and the **Ordenar** button ("Mais recentes" + chevron).
- Active filters show as removable chips under the search ("Em processamento ✕", "Esta semana ✕").
- List: date groups (**Esta semana**, **Semana passada**, **Mais antigos**), 40 px between groups, 20 px between cards.
- **Every order uses the same card**: ref + date, status badge, first material (+ "N materiais"), site with pin icon, and a 4-step progress bar (Pedido → Em proc. → Processado → Entregue) coloured up to the current status in that status colour.
- Floating **+** (68 px, white) bottom-right above the bar → Novo pedido passo 1.
- Tapping a card opens the order detail (materials, photos, notes, full status log). Detail screen is not designed yet — build it with the same card/typography language.

### Filtros (bottom sheet)

- Title "Filtrar", close button, dimmed backdrop.
- **Estado** — multi-select checkbox rows (56 px) with status dot + count.
- **Período** — single-select pills: Hoje, Esta semana, Este mês, Tudo.
- Footer: **Limpar** + **Ver N pedidos** (white).

### Ordenar (dropdown)

- Opens directly under the Ordenar button, **full width of the cards** (24 px from each edge), lighter surface `#2C313B`, strong layered shadow, rest of the list dimmed; pinned top bar stays bright.
- Options (60 px rows, check on the selected one): **Mais recentes** (default), **Mais antigos**, **Por estado**, **Por obra**. Selecting applies and closes.
- "Por estado" groups by status; "Por obra" groups by site (A–Z) instead of by date.

## 6. Assiduidade

Placeholder screen "Em breve" with the bottom bar. To be specified.

## Status workflow (log)

`requested` (Pedido) → `processing` (Em processamento) → `processed` (Processado) → `delivered` (Entregue).
Every change writes a log row (who, from, to, when, optional note). Foremen only create orders; status changes come from the back office (HR dashboard side). For now provide an admin-only route/action or seeder to advance statuses for testing.
