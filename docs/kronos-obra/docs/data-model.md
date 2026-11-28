# Modelo de dados

New project, so every table is created here. Use bigint ids.

## sites (obras)

| column | type | notes |
|---|---|---|
| id | pk | |
| name | string | "Moradia Restelo" |
| address | string | default delivery address |
| is_active | boolean | only active sites appear in Novo pedido |
| timestamps | | |

## material_requests

| column | type | notes |
|---|---|---|
| id | pk | |
| reference | string, unique | `REQ-YYYY-NNNN`, generated on create |
| requested_by_user_id | fk users, nullable | null while auth is simulated |
| requested_by_name | string | snapshot, "Aníbal" for now |
| site_id | fk sites, nullable | the construction site |
| site_name | string | snapshot of the site name |
| delivery_address | string | prefilled from site, editable |
| status | string (enum) | `requested`, `processing`, `processed`, `delivered` |
| notes | text, nullable | Observações do pedido |
| requested_at | timestamp | set on send |
| timestamps | | |

Index: `(status, requested_at)`, `(site_id)`.

## material_request_items

| column | type | notes |
|---|---|---|
| id | pk | |
| material_request_id | fk, cascade | |
| position | unsigned smallint | 1, 2, 3… |
| description | text | free text "Tipo de material" |
| quantity | decimal(12,2) | > 0 |
| unit | string (enum) | `kg`, `m`, `un`, `m2`, `m3`, `l`, `bags` |
| photo_path | string, nullable | one photo per item for now |
| notes | text, nullable | Nota sobre este material |
| timestamps | | |

## material_request_status_logs

| column | type | notes |
|---|---|---|
| id | pk | |
| material_request_id | fk, cascade | |
| from_status | string, nullable | null on creation |
| to_status | string | |
| changed_by_name | string | |
| note | text, nullable | |
| created_at | timestamp | |

## Enums (PHP backed enums)

`MaterialRequestStatus`: label (pt-PT), colour tokens, `next()`:

| value | label | badge bg | badge fg |
|---|---|---|---|
| requested | Pedido | #2E2F33 | #D4D6DA |
| processing | Em processamento | #3A3420 | #F2DE9B |
| processed | Processado | #3D2E22 | #F4C9A2 |
| delivered | Entregue | #1F3529 | #BFE6CE |

`MaterialUnit`: kg → "kg", m → "m", un → "un.", m2 → "m²", m3 → "m³", l → "L", bags → "sacos".

## Draft handling

Keep the in-progress order as a draft (`status = draft` excluded from lists, or session-backed) so steps 1 ↔ 2 ↔ Adicionar material never lose data. Drafts older than 7 days can be pruned.

## Seed data (demo)

Sites: Moradia Restelo (Rua dos Jerónimos 12, 1400-211 Lisboa), Hotel Avenida (Av. da Liberdade 180, Lisboa), Condomínio Parque Sul (Rua do Parque 4, Lisboa).
Orders (one per status at least), e.g.: Cimento Portland CEM II 32,5 · 1 200 kg; Cabo elétrico H07V-K 3G2,5 · 150 m; Varão A500 Ø12 · 800 kg; Tubo PVC Ø110 · 60 m; Areia lavada 0/4; Bloco térmico 30x20x25.
