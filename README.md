# Taskisely

A full-stack project and task manager: projects, a drag-and-drop **kanban board**, a filterable task list and a **dashboard** with live statistics.

**Symfony 7.4 REST API** (JWT auth, Doctrine, voters, OpenAPI docs) + **Vue 3 / TypeScript SPA** (Pinia, Vue Router, Tailwind CSS), with tests on both sides, Docker and GitHub Actions CI.

[![CI](https://github.com/OWNER/taskisely/actions/workflows/ci.yml/badge.svg)](https://github.com/OWNER/taskisely/actions/workflows/ci.yml)

<!-- Add screenshots to docs/ and reference them here, e.g. ![Board](docs/board.png) -->

## Features

- **Authentication**: register / log in with JWT (LexikJWT), login throttling, automatic logout when the token expires, profile and password change.
- **Projects**: create, edit, colour-code, archive/restore and delete (tasks are deleted in cascade). Each project shows progress and overdue counters.
- **Kanban board**: four columns (To do, In progress, In review, Done), native HTML5 drag & drop with optimistic updates and rollback on error, quick-add per column, card filters.
- **Task list**: full-text search, filters by status, priority, project, due date and tag, sorting and pagination. Filters live in the URL, so a view can be bookmarked.
- **Tasks**: title, description, priority, due date, tags; `completedAt` is set automatically when a task reaches *Done*.
- **Dashboard**: open / due today / overdue / completion rate, 14-day completion chart, status donut, upcoming deadlines and per-project progress (hand-made SVG charts, no chart library).
- **Dark mode**, responsive layout, accessible dialogs (focus management, Escape to close, ARIA labels).
- **API documentation** with Swagger UI at `/api/doc`.

## Tech stack

| Layer    | Tools |
| -------- | ----- |
| Backend  | PHP 8.2+, Symfony 7.4 LTS, Doctrine ORM 3 + Migrations, LexikJWTAuthenticationBundle, NelmioApiDocBundle, NelmioCorsBundle |
| Frontend | Vue 3.5 (`<script setup>`), TypeScript (strict), Vite, Pinia, Vue Router, Tailwind CSS 4, lucide icons |
| Database | MySQL 8 (SQLite for the test suite) |
| Quality  | PHPUnit (functional + unit), PHPStan level 8, PHP-CS-Fixer, Vitest + Vue Test Utils, vue-tsc, ESLint + Oxlint, Prettier |
| DevOps   | Docker Compose (MySQL + Apache/PHP + nginx), GitHub Actions |

## Quick start (Docker)

```bash
docker compose up --build
```

Open <http://localhost:8080> and click **Try the demo account** (`demo@taskisely.dev` / `demo1234`).
The API container runs the migrations, generates the JWT key pair and seeds the demo data on first start.
Swagger UI is at <http://localhost:8080/api/doc>.

Set `WEB_PORT`, `APP_SECRET` and `JWT_PASSPHRASE` in your environment (or a root `.env` file) to override the defaults.

## Local development

Requirements: PHP 8.2+ with `intl`, `pdo_mysql` and `openssl`, Composer, Node.js 20.19+, MySQL 8 (XAMPP works).

### Backend

```bash
cd backend
composer install

# .env.local (not committed): your secrets and, if needed, your DB URL
echo "APP_SECRET=$(php -r 'echo bin2hex(random_bytes(16));')" >> .env.local
echo 'JWT_PASSPHRASE=some-long-random-string' >> .env.local
# echo 'DATABASE_URL="mysql://root:@127.0.0.1:3306/taskisely_db?serverVersion=8.0.32&charset=utf8mb4"' >> .env.local

php bin/console lexik:jwt:generate-keypair
composer db:reset          # create the database, run migrations, load demo data
symfony serve              # or: php -S 127.0.0.1:8000 -t public public/index.php
```

> On Windows, if key generation fails with an OpenSSL error, point PHP at a config file first, e.g.
> `set OPENSSL_CONF=C:\xampp\php\extras\ssl\openssl.cnf`.

### Frontend

```bash
cd frontend
npm install
npm run dev                # http://localhost:5173, proxies /api to http://127.0.0.1:8000
```

The proxy target can be changed with `VITE_API_PROXY_TARGET` (see `frontend/.env.example`).

## Tests and quality checks

```bash
# backend
cd backend
composer test      # PHPUnit: 35 tests (API, authorization, kanban ordering, dashboard, seeding)
composer phpstan   # PHPStan level 8 with the Symfony and Doctrine extensions
composer cs        # PHP-CS-Fixer (Symfony rules), dry run

# frontend
cd frontend
npm run test       # Vitest: API client, auth store, board logic, dates, components
npm run type-check
npm run lint
```

The PHPUnit suite is self-contained: it uses SQLite and generates a throwaway JWT key pair, so it runs without MySQL or any setup.

## API overview

All endpoints except register/login require `Authorization: Bearer <token>`. Errors share one JSON shape:
`{ "status": 422, "message": "Validation failed.", "violations": [{ "field": "title", "message": "..." }] }`.

| Method | Endpoint | Description |
| ------ | -------- | ----------- |
| POST | `/api/auth/register` | Create an account, returns a token and the user |
| POST | `/api/auth/login` | Returns `{ token, expiresIn }` |
| GET / PATCH | `/api/me` | Current user / update name or password |
| GET | `/api/dashboard` | Aggregated statistics |
| GET / POST | `/api/projects` | List (with task counters; `?archived=1` includes archived) / create |
| GET / PATCH / DELETE | `/api/projects/{id}` | Read / update / delete |
| GET | `/api/tasks` | Filters: `project`, `status` (comma list), `priority`, `due` (`overdue`, `today`, `week`, `none`), `q`, `tag`, `sort` (`-createdAt`, `dueDate`, `-priority`…), `page`, `limit` |
| POST | `/api/tasks` | Create |
| GET / PATCH / DELETE | `/api/tasks/{id}` | Read / partial update / delete |
| POST | `/api/tasks/{id}/move` | Kanban move: `{ status, position }` |
| GET | `/api/tasks/tags` | Tags used by the current user |
| GET | `/health` | Liveness + database check |

Full, interactive documentation: `/api/doc`.

## Architecture

```
taskisely/
├── backend/                     Symfony API
│   ├── src/
│   │   ├── Controller/Api/      thin controllers: map request -> service -> JSON
│   │   ├── Dto/                 request payloads & query filters, validated with constraints
│   │   ├── Entity/              User, Project, Task (+ PHP enums for status and priority)
│   │   ├── Repository/          query logic: filtering, pagination, aggregated stats
│   │   ├── Security/Voter/      ownership rules for projects and tasks
│   │   ├── Service/             TaskService (ordering), DashboardService, DemoDataSeeder
│   │   └── EventSubscriber/     uniform JSON errors, JWT response tweaks
│   ├── migrations/
│   └── tests/                   Functional (HTTP) and Unit tests
├── frontend/                    Vue SPA
│   └── src/
│       ├── api/                 typed fetch client + endpoint modules
│       ├── stores/              Pinia: auth, projects, toasts
│       ├── views/               Dashboard, Tasks, Projects, Board, Settings, auth pages
│       ├── components/          TaskCard, TaskModal, ProjectModal, charts, UI kit
│       └── utils/               board ordering, date helpers
├── docker-compose.yml
└── .github/workflows/ci.yml
```

Some design choices:

- **DTOs + `#[MapRequestPayload]` / `#[MapQueryString]`** keep validation out of controllers; validation groups distinguish create (required fields) from partial updates.
- **Voters** centralise authorization. Unknown and foreign projects both return 404 when creating a task, so other users' IDs are not revealed.
- **Kanban ordering** is a dense `position` per (project, status) column. `TaskService::move()` inserts the task and renumbers both columns; the frontend mirrors the same logic (`utils/board.ts`) for optimistic updates.
- **No N+1**: project counters and dashboard figures come from grouped queries.
- **Uniform error format** for validation, 401/403/404 and server errors, which the SPA maps straight onto form fields.

## License

[MIT](LICENSE)
