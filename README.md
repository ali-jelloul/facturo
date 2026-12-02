# Facturo — SaaS de gestion des documents commerciaux

Facturo is a SaaS platform for Moroccan companies to manage all their business
documents in one place: **invoices (factures), proforma invoices, deposit
invoices (factures d'acompte), quotes (devis), purchase orders
(bons de commande), delivery notes (bons de livraison), receipts (reçus),
credit notes (avoirs), goods receipt notes (bons de réception), stock entry
notes (bons d'entrée), stock issue notes (bons de sortie) and return notes
(bons de retour)**. Each company picks a document template (7 formats) per
document type, exports documents as PDF, records payments, tracks expenses,
and follows revenue and unpaid invoices from a dashboard.

This is a **personal portfolio project** built to demonstrate full-stack
development with Laravel, React and MySQL. It is not affiliated with any
company, and the seed data is clearly-labeled demo data.

## Features

- **Multi-tenant accounts** — registering creates a company (raison sociale,
  ICE, IF, RC, address, city, phone, email) plus its admin user. Every
  client, product and document is scoped to the caller's company; a user can
  never see another company's data.
- **Clients & products/services** — full CRUD, with ICE, contact details,
  HT prices and TVA rates (0 / 7 / 10 / 14 / 20 %, default 20 %).
- **Roles & team** — three roles: **admin** (everything: settings, team
  management, delete), **assistant** (daily create/edit of documents,
  clients, products, payments and expenses, but no settings or team
  management), **user** (read-only). Roles are enforced server-side on
  every endpoint (403 otherwise) and reflected in the UI. The admin
  manages the team from the Équipe page (create members, change roles,
  delete accounts) with last-admin protection, and every user can change
  their own password from Settings.
- **Documents** — 12 types, each with automatic sequential numbering per
  company, type and year (`FAC-2026-0001`, `PRO-2026-0001`,
  `ACP-2026-0001`, `DEV-2026-0001`, `BC-2026-0001`, `BL-2026-0001`,
  `BR-2026-0001`, `BE-2026-0001`, `BS-2026-0001`, `BRT-2026-0001`,
  `REC-2026-0001`, `AV-2026-0001`). Lines with quantity,
  HT price and TVA rate; HT / TVA / TTC totals are always computed
  server-side. Statuses: brouillon, envoyé, payé, partiellement payé,
  annulé.
- **Templates** — 7 formats per document type (classique, moderne,
  minimal, élégant, corporate, azur, terracotta). The company sets a
  default template per type; each document can
  override it.
- **Payments (Paiements)** — record partial or full payments on invoices
  (espèces, virement, chèque, carte). Each invoice shows the amount paid,
  a progress bar and the remaining balance (reste à payer); its status
  updates automatically (partiellement payé, then payé).
- **Expenses (Dépenses)** — track company expenses by category (loyer,
  fournitures, transport, salaires, autre) with totals per category.
- **PDF export** — every document downloads as a PDF with the company
  header, client block, lines table, totals and a "Cachet et signature" area.
- **Dashboard** — monthly revenue (CA du mois), payments received,
  expenses of the month, net result (CA − dépenses), unpaid invoices
  (count + amount), a 6-month revenue chart, counts per document type,
  recent documents.
- **Settings** — company profile, default templates per type, numbering
  prefixes.
- **Tests** — PHPUnit feature tests (auth, roles, multi-tenant scoping,
  document totals, numbering uniqueness, payments math, expenses,
  team management, PDF endpoint) and Vitest tests for the
  frontend totals logic, labels and roles helpers.

## Stack

| Part | Technology |
| --- | --- |
| API | Laravel 13 (PHP 8.3), Sanctum token auth, MySQL / MariaDB |
| PDF | barryvdh/laravel-dompdf |
| Frontend | React 19 + Vite 6, plain CSS |
| Tests | PHPUnit (feature), Vitest + Testing Library |
| Currency | MAD (Moroccan dirham), French UI |

## Project structure

```
facturo/
├── server/   # Laravel API (see server/README.md)
│   ├── app/Models, app/Http/Controllers, app/Http/Requests
│   ├── database/migrations, database/seeders
│   ├── resources/views/pdf/   # 7 templates: classique, moderne, minimal,
│   │                          # elegant, corporate, azur, terracotta
│   └── tests/Feature
└── client/   # React + Vite frontend
    └── src/  # api.js, lib/totals.js, lib/labels.js, lib/roles.js,
               # pages/ (incl. Equipe, Paiements, Depenses), components/
```

## Setup

### Prerequisites

- PHP 8.2+ with extensions mbstring, xml, curl, mysql, zip, bcmath, gd, intl
- Composer 2
- MySQL 8 or MariaDB 10.11+
- Node.js 20+ and npm

### Backend

```bash
cd server
cp .env.example .env
# edit .env: DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_URL
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

The seeder creates a demo company **Société Démo SARL** with 3 clients,
4 products and one sample document of each of the 12 types, one partial
payment on an invoice and two sample expenses. Demo login:

- Email: `demo@facturo.ma`
- Password: `password`

### Frontend

```bash
cd client
npm install
npm run dev     # http://localhost:5173 (proxies /api to localhost:8000)
npm run build   # production build
npm test        # Vitest suite
```

### Tests

```bash
cd server
php artisan test        # PHPUnit feature tests (uses the facturo_test database)
cd ../client
npm test
```

## API overview

| Method | Endpoint | Description |
| --- | --- | --- |
| POST | `/api/auth/register` | Create company + admin user, returns token |
| POST | `/api/auth/login` | Login, returns token |
| GET | `/api/auth/me` | Current user + company |
| PUT | `/api/auth/password` | Change own password |
| GET | `/api/dashboard` | Revenue, payments, expenses, net result, 6-month chart, counts, recent docs |
| GET/POST/PUT/DELETE | `/api/clients[/{id}]` | Clients CRUD |
| GET/POST/PUT/DELETE | `/api/produits[/{id}]` | Products CRUD |
| GET/POST/PUT/DELETE | `/api/documents[/{id}]` | Documents CRUD (filter `?type=&statut=&search=`) |
| GET | `/api/documents/{id}/pdf` | Download document as PDF |
| GET/POST | `/api/documents/{id}/paiements` | Payments of an invoice |
| DELETE | `/api/documents/{id}/paiements/{pid}` | Delete a payment |
| GET | `/api/paiements` | All payments of the company |
| GET/POST/PUT/DELETE | `/api/depenses[/{id}]` | Expenses CRUD + totals by category |
| GET/POST/PUT/DELETE | `/api/equipe[/{id}]` | Team management (admin only) |
| GET/PUT | `/api/settings/company` | Company profile |
| GET/PUT | `/api/settings/templates` | Default template per document type |
| GET/PUT | `/api/settings/numerotation` | Numbering prefixes |

## License

Personal portfolio project — free to study and adapt.
