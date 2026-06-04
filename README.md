# Courier Management API

A RESTful API for managing courier master data, built with **Laravel 11**.

## Tech Stack

- **Framework:** Laravel 13
- **Database:** MySQL
- **Testing:** PHPUnit (Feature Tests)
- **Auth:** -  *(out of scope for this test)*

---

## Requirements

- PHP >= 8.2
- Composer
- MySQL

---

## Installation

```bash
# 1. Clone repository
git clone https://github.com/YOUR_USERNAME/courier-management.git
cd courier-management

# 2. Install dependencies
composer install

# 3. Copy environment file
cp .env.example .env

# 4. Generate application key
php artisan key:generate

# 5. Configure database in .env
DB_DATABASE=courier_management
DB_USERNAME=root
DB_PASSWORD=your_password

# 6. Run migrations & seeders
php artisan migrate --seed

# 7. Start development server
php artisan serve
```

---

## API Endpoints

Base URL: `http://localhost:8000/api`

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/couriers` | List all couriers (paginated) |
| POST | `/couriers` | Create a new courier |
| GET | `/couriers/{id}` | Get courier detail |
| PUT/PATCH | `/couriers/{id}` | Update courier |
| DELETE | `/couriers/{id}` | Soft-delete courier |

---

## Query Parameters — `GET /couriers`

| Parameter | Example | Description |
|-----------|---------|-------------|
| `sort` | `?sort=date` | Sort by registered date descending. Default: name ascending |
| `search` | `?search=budi+agung` | Token-based name search. "budi agung" matches "Budiono Hadi Agung" |
| `level` | `?level=2,3` | Filter by courier level(s), comma-separated |
| `per_page` | `?per_page=20` | Items per page. Default: 15, Max: 100 |

---

## Courier Data Model

| Field | Type | Validation | Description |
|-------|------|-----------|-------------|
| `name` | string | required, max:255 | Full name |
| `email` | string | required, unique | Email address |
| `phone` | string | required, max:20 | Phone number |
| `nik` | string(16) | required, unique | National ID number |
| `level` | integer | required, 1–5 | Courier level |
| `vehicle_type` | enum | required | `motor`, `mobil`, `sepeda` |
| `vehicle_plate` | string | required, max:15 | License plate number |
| `status` | enum | optional | `active`, `inactive`, `suspended` |
| `joined_at` | date | required | Join date |

---

## Running Tests

```bash
php artisan test
```

Tests use a dedicated MySQL test database. Configure in `phpunit.xml`:

```xml
<env name="DB_DATABASE" value="courier_management_test"/>
```

### Test Coverage

| Test | Description |
|------|-------------|
| `index returns paginated list` | Pagination works correctly |
| `index default sort by name` | Default sort is alphabetical by name |
| `index sort by date when requested` | `?sort=date` returns newest first |
| `index search by name tokens` | Token search matches partial name segments |
| `index filter by level` | `?level=2,3` returns only matching levels |
| `show returns courier data` | Single courier returns all fields |
| `show returns 404 for missing courier` | Non-existent ID returns 404 |
| `store creates courier and persists to database` | Created record exists in DB |
| `store validates required fields` | Missing fields return 422 |
| `store validates unique email` | Duplicate email returns 422 |
| `store validates level range` | Level outside 1–5 returns 422 |
| `store validates nik must be 16 digits` | Invalid NIK returns 422 |
| `update modifies courier and persists to database` | Updated values saved to DB |
| `update validates unique email ignores self` | Own email passes unique check |
| `update validates invalid vehicle type` | Invalid enum returns 422 |
| `destroy soft deletes courier from database` | Record soft-deleted, 404 on fetch |

---

## Design Decisions

- **Soft Deletes** — Couriers are soft-deleted to preserve historical data integrity (e.g. delivery records).
- **Token-based Search** — Search splits input by spaces/`+` and applies AND logic per token, enabling partial multi-word name matching.
- **Level Filtering** — Accepts comma-separated values (`?level=2,3`) for flexible multi-level filtering.
- **Self-ignoring Unique Validation** — Update uses `unique:couriers,email,{id}` to allow saving the same email on the same record.