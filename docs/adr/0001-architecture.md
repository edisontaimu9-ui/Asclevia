# ADR 0001: Core architecture
- Modular monolith (Laravel), modules under app/Modules.
- Multi-tenancy: single PostgreSQL database, organisation_id on every tenant table,
  enforced by a global scope plus policies. Never frontend-only filtering.
- Roles/permissions: spatie/laravel-permission with teams (organisation as team).
- Auth: Laravel Sanctum API tokens.
- Repo layout: backend/ (Laravel) and frontend/ (Next.js) in one repo.
- Dev environment: Termux native (no Docker); docker-compose provided for desktop/CI.
