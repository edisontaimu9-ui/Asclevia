# ADR 0002: Tenant isolation
- Shared database, `organisation_id` (ULID) on every tenant-owned table.
- Add `BelongsToTenant` to every tenant-owned model; never list organisation_id in $fillable.
- `TenantScope` is FAIL-CLOSED: no tenant set means zero rows; creating without a tenant throws.
- Writes into another tenant, or moving a record to another tenant, throw CrossTenantWriteException.
- Bypass only via `TenantContext::withoutTenancy()`; creating while bypassed needs an explicit organisation_id.
- `User` is intentionally NOT tenant-scoped (login must find users before a tenant exists).
  Users with organisation_id NULL are platform staff and see no tenant data by default.
- Raw `DB::table()` queries bypass Eloquent scopes: avoid them for tenant data, or filter by organisation_id manually.
- Queue workers: context is cleared on each worker loop. Jobs must carry organisation_id and set the context themselves (added with the first tenant job).
- TODO in 1d: add SetTenantFromUser to the middleware priority list after Authenticate and before SubstituteBindings.
