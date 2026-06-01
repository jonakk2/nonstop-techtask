# Mini Contact Manager

Small SPA where a logged-in user manages contacts. Each contact has an
**"Extract profil"** button that sends its free-text `description` to an LLM and
stores a structured profile (`techSkills`, `yearsOfExperience`, `seniority`,
`locationPreference`) back on the contact.

Built as the technical task for the NonStop Consulting Full-Stack role.

## Stack

| Layer | Choice |
|-------|--------|
| Backend | Laravel 12, PHP 8.3 |
| Auth | Sanctum **SPA cookie** (stateful, HttpOnly session) |
| Frontend | Vue 3 + TypeScript, Vue Router, Pinia, Vue Query, Tailwind |
| DB | MySQL 8.4 (via Sail) / SQLite in tests |
| Runtime | Docker (Laravel Sail) |
| AI | OpenAI (default), Claude optional — behind one interface |

REST API and Vue SPA are fully separated — no Blade renders contact data; the
only Blade file is the static SPA shell (`resources/views/app.blade.php`).

## Requirements

- Docker + Docker Compose (Laravel Sail)
- An **OpenAI API key** for the live extract (everything else runs without one;
  tests fake the HTTP call)

## Setup

```bash
git clone <repo> contact-manager && cd contact-manager

cp .env.example .env

# Install PHP deps (throwaway composer container, no local PHP needed)
docker run --rm -v "$(pwd)":/app -w /app composer:2 install

# Start containers (app + MySQL)
./vendor/bin/sail up -d

# App key, migrations, frontend
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm install
./vendor/bin/sail npm run build      # or: sail npm run dev  (HMR)
```

App runs at **http://localhost** (or http://localhost:8080 if you set
`APP_PORT=8080`).

### Enable the AI extraction

Put a key in `.env` and restart:

```dotenv
AI_PROVIDER=openai
OPENAI_API_KEY=sk-...
```

To use Claude instead: `AI_PROVIDER=claude` and `ANTHROPIC_API_KEY=...`.

## Tests

```bash
./vendor/bin/sail artisan test
```

Covers contact CRUD, per-user authorization, validation, and the extraction
endpoint (provider HTTP is faked, so no key or network is needed):

- `tests/Unit/ContactProfileTest.php` — DTO coercion (loose LLM output → schema)
- `tests/Feature/ContactApiTest.php` — CRUD + ownership scoping
- `tests/Feature/ProfileExtractionTest.php` — extract happy path, empty
  description (422), provider failure (502), cross-user access (403)

## API

| Method | Endpoint | Purpose |
|--------|----------|---------|
| POST | `/api/register` · `/api/login` · `/api/logout` | Auth |
| GET | `/api/user` | Current user |
| GET/POST | `/api/contacts` | List / create |
| GET/PUT/DELETE | `/api/contacts/{id}` | Show / update / delete |
| POST | `/api/contacts/{id}/extract` | Run AI profile extraction |

## How the extraction is built

The feature sits behind one interface, `App\Services\Ai\ProfileExtractor`, so
the controller never knows which model answered:

```
ProfileExtractor (interface)
 ├─ OpenAiExtractor   → Chat Completions + Structured Outputs (json_schema, strict)
 └─ ClaudeExtractor   → Messages API + forced tool call (input_schema)
ProfileSchema         → single source of truth for prompt + JSON schema
ContactProfile        → typed DTO; coerces/validates the model's output
```

`AppServiceProvider` binds the implementation from `config('ai.provider')`.
Both providers are pinned to the **same JSON schema**, so swapping them changes
nothing downstream. `ContactProfile::fromArray()` is defensive on purpose: it
trims skills, drops non-strings, coerces numeric strings to int, and nulls any
seniority outside the allowed enum — the DB only ever stores clean data.

> **On OpenAI vs Claude:** the task specifies OpenAI, so OpenAI is the default
> and primary path. The Claude implementation came almost for free once the
> interface existed; I left it in as a demonstration of the abstraction, not as
> a deviation from the brief.

## How I used AI while building this

Built with **Claude Code** as the primary agent, the way the role describes.

- **Where it did the heavy lifting:** Laravel/Vue scaffolding, the CRUD +
  resource boilerplate, Vue components, and the first cut of the tests.
- **Where I steered it / went my own way:**
  - **Architecture** — Sanctum SPA cookies over localStorage tokens (XSS-safer)
    and the provider-behind-an-interface design were my calls, not the model's
    first suggestion.
  - **Defensive parsing** — I pushed for `ContactProfile` to never trust raw LLM
    output, since "valid JSON" still lies (wrong types, invented enums).
  - **Runtime debugging** — getting Sail running under rootless Podman (SELinux
    relabel + container-user write perms) was hands-on; the agent misread the
    cause twice before I traced it to the bind-mount UID mapping.

## What I'd do differently with more time

1. **Map skills to real IDs** — the task hints the production system resolves
   `techSkills` to skill IDs; I'd add a `skills` table + fuzzy matching instead
   of storing free-form strings.
2. **Queue the extraction** — push the LLM call to a job so the request returns
   instantly and the UI polls for the result; add retry-with-backoff.
3. **More frontend tests** — the safety net is on the backend today; I'd add
   Vitest component tests for the extract button states and error handling.
