# Facturo — API backend (Laravel 11)

> Personal portfolio project by Ali Jelloul (Casablanca). Facturo is a SaaS
> platform for Moroccan companies to manage business documents: invoices
> (*factures*), quotes (*devis*), purchase orders (*bons de commande*),
> delivery notes (*bons de livraison*), receipts (*reçus*) and credit notes
> (*avoirs*). All UI strings, validation messages and document content are
> in French. Money is in MAD (Moroccan dirhams). TVA rates: 0 / 7 / 10 / 14 /
> 20 % (default 20 %).

## Stack

- PHP 8.3, Laravel 11
- MariaDB / MySQL
- Laravel Sanctum (Bearer token auth)
- barryvdh/laravel-dompdf (PDF export, 3 templates: classique, moderne, minimal)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` with your database credentials:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=facturo
DB_USERNAME=facturo
DB_PASSWORD=your-password
```

Then:

```bash
php artisan migrate --force
php artisan db:seed   # demo data only (Société Démo SARL)
php artisan serve --host=127.0.0.1 --port=8000
```

Demo login (seeded data only): `demo@facturo.ma` / `password`.

## Tests

Tests run against a separate database (`facturo_test`, configured in
`phpunit.xml`):

```bash
php artisan test
```

## API

Base URL: `/api`. JSON only. Protected routes require a Sanctum Bearer token
(`Authorization: Bearer <token>`).

### Auth

| Method | Endpoint | Description |
| ------ | -------- | ----------- |
| POST | `/api/auth/register` | Create a company + admin user, returns `{token, user, company}` (201) |
| POST | `/api/auth/login` | Returns `{token, user, company}` (200) ; wrong credentials → 401 |
| GET | `/api/auth/me` | Current user + company |
| POST | `/api/auth/logout` | Revoke the current token |

Register payload:

```json
{
  "company": { "raison_sociale": "Ma SARL", "ice": "...", "if": "...", "rc": "...", "adresse": "...", "ville": "Casablanca", "telephone": "...", "email": "..." },
  "user": { "name": "Admin", "email": "admin@ma-sarl.ma", "password": "secret123", "password_confirmation": "secret123" }
}
```

### Dashboard

| Method | Endpoint | Description |
| ------ | -------- | ----------- |
| GET | `/api/dashboard` | `{ca_mois, factures_impayees: {count, montant}, counts: {facture, devis, ...}, recent: [...]}` |

### Clients — `/api/clients`

`GET` (list `{clients: [...]}`), `POST` (201 `{client}`), `GET /{id}`,
`PUT /{id}`, `DELETE /{id}`. Fields: `nom` (required), `ice`, `email`,
`telephone`, `adresse`, `ville`.

### Produits — `/api/produits`

Same pattern (`{produits: [...]}`, `{produit}`). Fields: `designation`
(required), `description`, `prix_ht` (required, ≥ 0), `taux_tva` (0, 7, 10,
14 or 20).

### Documents — `/api/documents`

| Method | Endpoint | Description |
| ------ | -------- | ----------- |
| GET | `/api/documents?type=&statut=&search=` | List `{documents: [...]}` (client + totals, no lignes) |
| POST | `/api/documents` | Create (201 `{document}` with client + lignes + computed totals) |
| GET | `/api/documents/{id}` | One document with client + lignes |
| PUT | `/api/documents/{id}` | Update (replaces lignes, totals recomputed) |
| DELETE | `/api/documents/{id}` | Delete |
| GET | `/api/documents/{id}/pdf` | PDF download (`application/pdf`) |

Document types: `facture`, `devis`, `bon_commande`, `bon_livraison`, `recu`,
`avoir`. Statuses: `brouillon`, `envoye`, `paye`, `partiellement_paye`,
`annule`.

Create payload:

```json
{
  "type": "facture",
  "client_id": 1,
  "date": "2026-12-02",
  "date_echeance": "2027-01-01",
  "statut": "brouillon",
  "notes": "...",
  "template": "classique",
  "lignes": [
    { "designation": "Consultation", "quantite": 2, "prix_ht": 850, "taux_tva": 20 }
  ]
}
```

Totals are **always computed server-side** from the lignes
(`total_ht = quantité × prix HT`, `total_tva = total_ht × taux / 100`,
`total_ttc = total_ht + total_tva`, rounded to 2 decimals). Any totals sent
by the client are ignored. Document numbers are generated automatically,
sequential per company + type + year: `FAC-2026-0001` (prefixes: FAC, DEV,
BC, BL, REC, AV — configurable per company).

### Settings — `/api/settings`

| Method | Endpoint | Description |
| ------ | -------- | ----------- |
| GET / PUT | `/api/settings/company` | Company profile (`raison_sociale`, `ice`, `if`, `rc`, `adresse`, `ville`, `telephone`, `email`, `devise`, `tva_defaut`) |
| GET / PUT | `/api/settings/templates` | Default PDF template per document type (`classique`, `moderne`, `minimal`) |
| GET / PUT | `/api/settings/numerotation` | Numbering prefixes per document type |

Note: the fiscal identifier is stored in the `if_fiscal` column (because
`IF` is a SQL keyword) but is always exposed as `if` in JSON.

## Multi-tenancy

Every user belongs to one company. All clients, products and documents are
scoped to the authenticated user's `company_id` in every controller; a user
can never see another company's data (a cross-company lookup returns 404).
This is covered by `tests/Feature/ScopingTest.php`.

## Project layout

```
app/
  Http/Controllers/   Auth, Dashboard, Client, Produit, Document, Settings
  Models/             Company, User, Client, Produit, Document, DocumentLigne
database/
  migrations/         companies, users, clients, produits, documents, document_lignes
  seeders/            DatabaseSeeder (demo data only)
resources/views/pdf/  classique.blade.php, moderne.blade.php, minimal.blade.php
routes/api.php        All API routes
tests/Feature/        AuthTest, ScopingTest, DocumentTest, PdfTest, ClientProduitTest
```
