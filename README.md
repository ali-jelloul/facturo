# Facturo — SaaS de gestion des documents commerciaux

Facturo is a SaaS platform for Moroccan companies to manage all their business
documents in one place: **invoices (factures), quotes (devis), purchase orders
(bons de commande), delivery notes (bons de livraison), receipts (reçus) and
credit notes (avoirs)**. Each company picks a document template (classique,
moderne, minimal) per document type, exports documents as PDF, and tracks
revenue and unpaid invoices from a dashboard.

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
- **Documents** — 6 types, each with automatic sequential numbering per
  company, type and year (`FAC-2026-0001`, `DEV-2026-0001`, `BC-2026-0001`,
  `BL-2026-0001`, `REC-2026-0001`, `AV-2026-0001`). Lines with quantity,
  HT price and TVA rate; HT / TVA / TTC totals are always computed
  server-side. Statuses: brouillon, envoyé, payé, partiellement payé,
  annulé.
- **Templates** — 3 formats per document type (classique, moderne,
  minimal). The company sets a default template per type; each document can
  override it.
- **PDF export** — every document downloads as a PDF with the company
  header, client block, lines table, totals and a "Cachet et signature" area.
- **Dashboard** — monthly revenue (CA du mois), unpaid invoices (count +
  amount), counts per document type, recent documents.
- **Settings** — company profile, default templates per type, numbering
  prefixes.
- **Tests** — PHPUnit feature tests (auth, multi-tenant scoping, document
  totals, numbering uniqueness, PDF endpoint) and Vitest tests for the
  frontend totals logic and components.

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
│   ├── resources/views/pdf/   # classique / moderne / minimal templates
│   └── tests/Feature
└── client/   # React + Vite frontend
    └── src/  # api.js, lib/totals.js, pages/, components/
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
4 products and one sample document of each type. Demo login:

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
| GET | `/api/dashboard` | Revenue, unpaid invoices, counts, recent docs |
| GET/POST/PUT/DELETE | `/api/clients[/{id}]` | Clients CRUD |
| GET/POST/PUT/DELETE | `/api/produits[/{id}]` | Products CRUD |
| GET/POST/PUT/DELETE | `/api/documents[/{id}]` | Documents CRUD (filter `?type=&statut=&search=`) |
| GET | `/api/documents/{id}/pdf` | Download document as PDF |
| GET/PUT | `/api/settings/company` | Company profile |
| GET/PUT | `/api/settings/templates` | Default template per document type |
| GET/PUT | `/api/settings/numerotation` | Numbering prefixes |

## License

Personal portfolio project — free to study and adapt.
