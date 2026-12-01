# Leave Management API

REST API for managing employee leave and absences (CDA 26-01 project).
It centralises leave requests, tracks their approval workflow, and gives HR
a full view of requests and decision history.

Built with Symfony 8.1, API Platform 5 and PostgreSQL 16.

> Front-end application: [CDA-26-01-Front-End](https://github.com/underfr/CDA-26-01-Front-End)

## Table of contents

- [Features](#features)
- [Prerequisites](#prerequisites)
- [Installation](#installation)
- [Configuration](#configuration)
- [Database](#database)
- [Running the API](#running-the-api)
- [Authentication](#authentication)
- [Running the front end](#running-the-front-end)
- [Tests](#tests)
- [Documentation](#documentation)
- [Git workflow](#git-workflow)

## Features

| Role | Capabilities |
|---|---|
| Employee | Create, view, edit and cancel own leave requests (while pending) |
| Manager | Approve or reject requests from their team, view decision history |
| HR | Supervise all requests, manage absence types |
| Admin | Manage user accounts and roles (no access to absences) |

## Prerequisites

| Tool | Version |
|---|---|
| PHP | 8.4 or higher, with `ctype`, `iconv`, `pdo_pgsql`, `openssl` extensions |
| Composer | 2.x |
| Symfony CLI | latest — [installation guide](https://symfony.com/download) |
| Docker + Docker Compose | to run PostgreSQL 16 |
| Git | any recent version |

Check your environment:

```bash
symfony check:requirements
```

## Installation

```bash
git clone https://github.com/underfr/CDA-26-01-Back-End.git
cd CDA-26-01-Back-End
composer install
```

## Configuration

The committed `.env` file only contains **default values**.
Machine-specific values and secrets go in a `.env.local` file, which is git-ignored.

Create `.env.local` at the project root:

```dotenv
APP_SECRET=replace_with_a_random_string
JWT_PASSPHRASE=replace_with_your_passphrase
```

Generate a random `APP_SECRET`:

```bash
php -r "echo bin2hex(random_bytes(16)), PHP_EOL;"
```

> `DATABASE_URL` does not need to be set when using the Symfony CLI with Docker:
> the CLI detects the database container and injects the connection URL automatically.

### JWT keys

The API uses JWT authentication (LexikJWTAuthenticationBundle).
Generate the key pair — it uses the `JWT_PASSPHRASE` defined in `.env.local`:

```bash
symfony console lexik:jwt:generate-keypair
```

The keys are created in `config/jwt/` (`private.pem`, `public.pem`).
They are **git-ignored** and must never be committed.

## Database

Start PostgreSQL, then create the schema:

```bash
docker compose up -d
symfony console doctrine:database:create --if-not-exists
symfony console doctrine:migrations:migrate --no-interaction
```

### Fixtures and demo accounts

Load the demo data (users of each role, absence types, requests with various statuses):

```bash
symfony console doctrine:fixtures:load --no-interaction
```

> ⚠️ This command **purges** the database before loading the fixtures.

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.com` | `password` |
| HR | `hr@example.com` | `password` |
| Manager | `manager@example.com` | `password` |
| Employee | `employee@example.com` | `password` |

These accounts are **demo data only** and must never be used in production.

## Running the API

```bash
symfony serve -d
```

| URL | Description |
|---|---|
| `https://127.0.0.1:8000/api` | API entry point |
| `https://127.0.0.1:8000/api/docs` | OpenAPI documentation (Swagger UI) |

Stop the server and the database:

```bash
symfony server:stop
docker compose down
```

## Authentication

Get a token by sending your credentials:

```http
POST /api/login_check
Content-Type: application/json

{
  "email": "employee@example.com",
  "password": "password"
}
```

Then send the token in the `Authorization` header of every request:

```http
Authorization: Bearer <token>
```

| Status | Meaning |
|---|---|
| `401 Unauthorized` | Missing, invalid or expired token |
| `403 Forbidden` | Authenticated, but not allowed to access this resource |

## Running the front end

See the [front-end repository README](https://github.com/underfr/CDA-26-01-Front-End).
The API must be running before starting the front end.

## Tests

Create the test database once:

```bash
symfony console doctrine:database:create --env=test --if-not-exists
symfony console doctrine:migrations:migrate --env=test --no-interaction
```

Run the test suite:

```bash
symfony php bin/phpunit
```

Tests also run automatically with **GitHub Actions** on every push and pull request
targeting `dev` and `main` — see [`.github/workflows/`](.github/workflows/).

## Documentation

| Document | Location |
|---|---|
| UML class diagram | [`docs/uml/`](docs/uml/) |
| Data model (MCD / MLD) | [`docs/data-model/`](docs/data-model/) |
| Business rules | [`docs/business-rules.md`](docs/business-rules.md) |
| Rights matrix | [`docs/rights-matrix.md`](docs/rights-matrix.md) |
| Test plan | [`docs/test-plan.md`](docs/test-plan.md) |
| Project report | [`docs/report.pdf`](docs/report.pdf) |
| Bruno API collection | [`docs/bruno/`](docs/bruno/) |

To use the Bruno collection, open the `docs/bruno/` folder in [Bruno](https://www.usebruno.com/),
select the `local` environment, then run the **Login** request first.

## Git workflow

| Branch | Purpose |
|---|---|
| `main` | Stable, release-ready code |
| `dev` | Integration branch |
| `feature/*` | One branch per feature, merged into `dev` through a reviewed pull request |

Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/)
(`feat:`, `fix:`, `docs:`, `test:`…).

Never commit secrets, JWT keys or `.env.local`.