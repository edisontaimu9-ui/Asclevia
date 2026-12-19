# Asclevia Roadmap (sub-phases)

Each sub-phase = one zip, small enough to test in Termux before the next.

## Phase 1 Foundation
- 1a Repo scaffold, module skeleton, Termux setup script, ADRs  <- current
- 1b Laravel config: Postgres, Redis, env, API versioning (/api/v1), base response/error format
- 1c Organisations (tenants) + tenant-scoped base model/trait
- 1d Auth: register (creates org + owner), login, logout (Sanctum)
- 1e Password reset + email verification
- 1f Roles and permissions (8 roles, org-scoped)
- 1g Audit log foundation + rate limiting
- 1h Cross-tenant isolation test suite
- 1i MFA support
- 1j OpenAPI docs + Next.js shell (login page)

## Phase 2 CRM
- 2a Clients + profiles
- 2b Leads + referrals
- 2c Communication history
- 2d Follow-up reminders + retention status

## Phase 3 Clinical Nutrition
- 3a Clinical records (history, meds, diet history)
- 3b Anthropometrics + biochemical data
- 3c Nutrition assessment + ADIME
- 3d PES diagnoses (multiple per encounter)
- 3e Calculators engine (BMI first, each formula sourced)
- 3f Care planning + versioned/audited notes

## Phase 4 Practice Management
- 4a Appointments + availability
- 4b Reminders + notifications (queues)
- 4c Services, invoices, receipts
- 4d Payments (PayChangu, Airtel Money, TNM Mpamba)

## Phase 5 Client Engagement
- 5a Client portal auth + access rules
- 5b Food diaries
- 5c Meal planning + food database import
- 5d Progress tracking

## Phase 6 Advanced
- 6a Analytics  6b Subscriptions + entitlements  6c AI layer  6d Integrations

## Phase 7 Production
- 7a Security review  7b Performance  7c Backups  7d Deployment + monitoring
