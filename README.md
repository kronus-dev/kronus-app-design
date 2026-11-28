# Kronos Obra

Mobile-first web app for Kronos foremen ("encarregados") to request materials for a construction site. Laravel 12 + Livewire + Flux UI (free) + Tailwind v4, SQLite.

Spec, data model, design tokens, build plan and screen references: [`docs/kronos-obra/`](docs/kronos-obra/). Working rules: [`CLAUDE.md`](CLAUDE.md).

## Run locally

Needs PHP 8.2+ (with `gd`, `pdo_sqlite`, `intl`), Composer and Node 20+. On this machine portable copies live in `C:\Work\Kronos\tools`.

```bash
composer install
npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed      # demo sites and orders
php artisan storage:link        # serves material photos
npm run build                   # or: npm run dev
php artisan serve               # http://localhost:8000
```

Sign-in is simulated: the splash at `/entrar` accepts any mobile number. The app then acts as the foreman set in `config/kronos.php` (`KRONOS_USER_NAME`, default "Aníbal Lourenço"). Sign out from Perfil.

To reset the demo data at any time: `php artisan kronos:demo`.

## Deploy

Hosted on Laravel Cloud: see [`DEPLOY.md`](DEPLOY.md). Photos go to the disk named by `KRONOS_PHOTOS_DISK` (`public` locally, a bucket in production).

## Shareable preview (GitHub Pages)

A static, clickable copy of the app is published at https://cmorelourenco.github.io/kronos-obra/ (repo `cmorelourenco/kronos-obra`). Sign-in, filters, sort and adding/removing materials are faked in the browser; nothing is saved.

To update it after changing the app (local server running with demo data, Edge or Chrome installed):

```bash
node scripts/static-site/export.mjs ../kronos-obra-site   # then commit and push that folder to cmorelourenco/kronos-obra
```

## Screens

| Route | Screen |
|---|---|
| `/entrar` | Splash / sign-in (any mobile number) |
| `/` | Início |
| `/pedidos` | Pedidos (search, Filtros sheet, Ordenar menu; state in the query string) |
| `/pedidos/novo` | Novo pedido, passo 1 · Obra |
| `/pedidos/novo/materiais` | Novo pedido, passo 2 · Materiais |
| `/pedidos/novo/materiais/adicionar` | Adicionar material (and `/{item}/editar`) |
| `/pedidos/{id}` | Order detail with status history |
| `/assiduidade`, `/perfil` | Placeholders |

The order being created is a `draft` row tracked in the session; drafts untouched for 7 days are removed by `php artisan model:prune` (scheduled daily).

## Testing the status workflow

Status changes come from the back office. To try them locally:

- the order detail shows **Ferramentas de teste → Avançar para …** when `KRONOS_DEV_TOOLS` is on (default in the `local` environment), or
- `php artisan kronos:advance REQ-2026-0042 --note="Fornecedor confirmado"`.

## Checks

```bash
./vendor/bin/pest
./vendor/bin/pint
```
