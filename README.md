# Invoice Management App

**Stack:** Angular 17 · Symfony 6.4 / PHP 8.2 · SQLite · Docker

---

## Quick Start

```bash
docker compose up
```

| Service  | URL                     |
|----------|-------------------------|
| Frontend | <http://localhost:4200> |
| API      | <http://localhost:8000> |

The backend auto-creates the SQLite database, runs migrations, seeds 3 sample clients (Alice Johnson, Bob Smith, Carol White), and generates sample import files (`backend/data/`) on first boot. Seeding is skipped if clients already exist.

---

## Features

- **Clients** — list, search by name/company, create new clients; duplicate names are rejected with a descriptive error
- **Catalog Items** — manage reusable line items with fixed unit prices (must be > 0); pick from catalog when creating invoices
- **Invoices** — create with multiple line items (quantity min 1, unit price must be > 0), filter by client, paginate list, view detail with creation timestamp
- **File Import** — upload CSV or Excel to create one invoice per unique client found in the file; per-row validation with failure reporting

---

## API Reference

Base URL: `http://localhost:8000`

---

### Clients

#### `GET /clients`

List all clients. Supports optional case-insensitive substring filters.

Query parameters:

| Parameter   | Type    | Description                    |
|-------------|---------|--------------------------------|
| `name`      | string  | Filter by client name          |
| `company`   | string  | Filter by company name         |
| `page`      | integer | Page number (default: 1)       |
| `page_size` | integer | Results per page (default: 10) |

Returns `200`:

```json
{
  "data": [
    {
      "id": 1,
      "name": "Alice Martin",
      "email": "alice@example.com",
      "company": "Acme Corp",
      "address": "123 Main St"
    }
  ],
  "total": 1,
  "page": 1,
  "page_size": 10
}
```

---

#### `POST /clients`

Create a new client. Client names must be unique.

Request body:

| Field     | Type   | Required | Description     |
|-----------|--------|----------|-----------------|
| `name`    | string | yes      | Must be unique  |
| `email`   | string | yes      |                 |
| `company` | string | yes      |                 |
| `address` | string | no       | Mailing address |

```json
{
  "name": "Alice Martin",
  "email": "alice@example.com",
  "company": "Acme Corp",
  "address": "123 Main St"
}
```

Returns `201` — the created client object (same shape as a list item above).

Errors:

| Status | Reason                                   |
|--------|------------------------------------------|
| `400`  | `name`, `email`, or `company` is missing |
| `409`  | A client with that name already exists   |

---

### Invoices

#### `GET /invoices`

List all invoices, newest first.

Query parameters:

| Parameter   | Type    | Description                    |
|-------------|---------|--------------------------------|
| `page`      | integer | Page number (default: 1)       |
| `page_size` | integer | Results per page (default: 10) |
| `client_id` | integer | Filter invoices by client      |

Returns `200`:

```json
{
  "data": [
    {
      "id": 1,
      "client": {
        "id": 1,
        "name": "Alice Martin",
        "email": "alice@example.com",
        "company": "Acme Corp",
        "address": "123 Main St"
      },
      "created_at": "2026-04-30T14:32:00+00:00",
      "total": 1900.00,
      "items": [
        { "id": 1, "description": "Website Design",   "quantity": 1, "unit_price": 1500.00, "subtotal": 1500.00 },
        { "id": 2, "description": "SEO Optimization", "quantity": 2, "unit_price": 200.00,  "subtotal": 400.00  }
      ]
    }
  ],
  "total": 1,
  "page": 1,
  "page_size": 10
}
```

---

#### `GET /invoices/:id`

Get a single invoice with all its line items.

Returns `200` — same shape as a single element from the list above.

Errors:

| Status | Reason            |
|--------|-------------------|
| `404`  | Invoice not found |

---

#### `POST /invoices`

Create an invoice with one or more line items. The total is computed server-side.

Request body:

| Field       | Type             | Required | Description              |
|-------------|------------------|----------|--------------------------|
| `client_id` | integer          | yes      | ID of an existing client |
| `items`     | array of objects | yes      | At least one item        |

Each item in `items`:

| Field         | Type   | Required | Description |
|---------------|--------|----------|-------------|
| `description` | string | yes      |             |
| `quantity`    | number | yes      | Must be ≥ 1 |
| `unit_price`  | number | yes      | Must be > 0 |

```json
{
  "client_id": 1,
  "items": [
    { "description": "Website Design",   "quantity": 1, "unit_price": 1500.00 },
    { "description": "SEO Optimization", "quantity": 2, "unit_price": 200.00  }
  ]
}
```

Returns `201` — the created invoice (same shape as `GET /invoices/:id`).

Errors:

| Status | Reason                                               |
|--------|------------------------------------------------------|
| `400`  | `client_id` or `items` missing; item missing a field |
| `404`  | Client not found                                     |
| `500`  | Database write failed                                |

---

#### `POST /invoices/import`

Upload a file and create one invoice per unique client found in the file. Invalid rows are reported individually and do not abort the import.

Request — `multipart/form-data`:

| Field  | Type | Description                     |
|--------|------|---------------------------------|
| `file` | file | `.csv`, `.xlsx`, `.xls`, `.ods` |

Required columns (header row, any order):

| Column        | Description                |
|---------------|----------------------------|
| `client_name` | Name of an existing client |
| `description` | Non-empty item description |
| `quantity`    | Positive number            |
| `unit_price`  | Must be > 0                |

Sample files are provided in `backend/data/`:

- `sample_import.csv`
- `sample_import.xlsx`

A row is skipped and added to `failures[]` when:

- `client_name` is missing or does not match exactly one existing client
- `description` is empty
- `quantity` is missing or ≤ 0
- `unit_price` is missing or ≤ 0

Returns `200` when at least one valid row exists:

```json
{
  "imported": 1,
  "invoices": [
    {
      "id": 5,
      "client": { "id": 1, "name": "Alice Martin", "company": "Acme Corp", "email": "alice@example.com", "address": "123 Main St" },
      "created_at": "2026-04-30T14:32:00+00:00",
      "total": 1900.00,
      "items": []
    }
  ],
  "failed": 1,
  "failures": [
    { "row": 3, "reason": "client \"Unknown\" not found" }
  ]
}
```

Returns `200` when no valid rows exist:

```json
{
  "imported": 0,
  "invoices": [],
  "failed": 2,
  "failures": [
    { "row": 2, "reason": "quantity must be a positive number" },
    { "row": 3, "reason": "client \"Unknown\" not found" }
  ]
}
```

Errors:

| Status | Reason                                             |
|--------|----------------------------------------------------|
| `400`  | No file uploaded / empty file / unsupported format |
| `500`  | Database write failed                              |

---

### Catalog Items

Catalog items are reusable templates. Selecting one in the invoice form pre-fills the description and unit price.

#### `GET /items`

List all catalog items, sorted alphabetically by name.

Query parameters:

| Parameter   | Type    | Description                    |
|-------------|---------|--------------------------------|
| `page`      | integer | Page number (default: 1)       |
| `page_size` | integer | Results per page (default: 10) |

Returns `200`:

```json
{
  "data": [
    { "id": 1, "name": "SEO Optimization", "unit_price": 200.00 },
    { "id": 2, "name": "Website Design",   "unit_price": 1500.00 }
  ],
  "total": 2,
  "page": 1,
  "page_size": 10
}
```

---

#### `POST /items`

Create a catalog item.

Request body:

| Field        | Type   | Required | Description |
|--------------|--------|----------|-------------|
| `name`       | string | yes      | Non-empty   |
| `unit_price` | number | yes      | Must be > 0 |

```json
{ "name": "Website Design", "unit_price": 1500.00 }
```

Returns `201` — the created item object.

Errors:

| Status | Reason                           |
|--------|----------------------------------|
| `400`  | `name` missing; `unit_price` ≤ 0 |

---

#### `DELETE /items/:id`

Delete a catalog item. Existing invoices that used the item are not affected.

Returns `204` — no body.

Errors:

| Status | Reason         |
|--------|----------------|
| `404`  | Item not found |

---

## Data Model

```text
Client        id · name (unique) · email · company · address
Invoice       id · client_id → Client · created_at · total
InvoiceItem   id · invoice_id → Invoice · description · quantity · unit_price · subtotal
CatalogItem   id · name · unit_price
```

---

## Running Backend Tests

```bash
docker compose exec backend php vendor/bin/phpunit

# Single test file
docker compose exec backend php vendor/bin/phpunit tests/Controller/InvoiceControllerTest.php
```

Tests run against a separate SQLite database. On each test run the schema is dropped and recreated from entity metadata, so every test starts with a clean slate.
