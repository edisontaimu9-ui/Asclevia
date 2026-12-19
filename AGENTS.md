# AGENTS.md

# ASCLEVIA — AI DEVELOPMENT AGENT INSTRUCTIONS

## 1. Project Identity

**Product name:** Asclevia  
**Product category:** Dietitian Practice Management Software  
**Product model:** Multi-tenant SaaS  
**Tagline:** Smarter Practice. Better Care.

Asclevia is a modern healthcare technology platform designed to help dietitians, nutritionists, independent practitioners and nutrition clinics manage their professional practices.

The platform combines:

- Customer Relationship Management (CRM).
- Clinical Nutrition Management.
- Dietitian Practice Management.
- Appointment Scheduling.
- Nutrition Care Planning.
- Client Monitoring.
- Billing and Subscription Management.
- Practice Analytics.

Asclevia should be developed as a scalable, secure and maintainable commercial SaaS product.

It must not be reduced to a simple CRM, meal planner or appointment booking application.

## 2. Product Vision

Build an integrated digital workspace that supports the complete client journey:

1. Client acquisition and registration.
2. Initial consultation.
3. Nutrition assessment.
4. Nutrition diagnosis.
5. Nutrition intervention.
6. Nutrition monitoring and evaluation.
7. Follow-up consultations.
8. Client retention and relationship management.

The system should simplify administrative work while helping nutrition professionals deliver organised, evidence-informed care.

## 3. Target Users

Design the platform to accommodate:

- Independent dietitians.
- Registered nutritionists.
- Private nutrition practitioners.
- Nutrition clinics.
- Hospital dietetic departments.
- Sports nutrition professionals.
- Diabetes and weight-management clinics.
- Multi-practitioner healthcare facilities.

Support individual practitioners and organisations with multiple staff members.

## 4. Technology Stack

Use the following technologies.

### Backend
- PHP 8.3 or a compatible current stable version.
- Laravel (latest stable compatible release).
- RESTful API architecture.
- Laravel Sanctum for API authentication.
- Laravel Queues for asynchronous processing.
- Laravel Notifications for communication.
- Laravel Policies and Gates for authorisation.

### Frontend
- Next.js.
- TypeScript.
- Tailwind CSS.
- shadcn/ui.
- Responsive design.

### Database
- PostgreSQL.
- Laravel Eloquent ORM.
- Database migrations and seeders.

### Infrastructure
- Redis for caching and queues.
- Docker for containerisation.
- Nginx as web server.
- S3-compatible object storage.
- Automated database backups.

Do not introduce unnecessary technologies or microservices.

Start with a modular monolith architecture.

## 5. Core Application Modules

### Module A: Authentication and User Management

Implement:
- Registration and login.
- Secure logout.
- Password reset.
- Email verification.
- Session management.
- User profile management.
- Multi-factor authentication support.
- Role-based access control.

Roles should include:
- Platform Administrator.
- Organisation Owner.
- Practice Administrator.
- Dietitian.
- Nutritionist.
- Assistant.
- Receptionist.
- Billing Staff.

Support organisation-specific permissions.

### Module B: Multi-Tenant Management

Asclevia must support multiple independent practices.

Each organisation should have:
- Organisation profile.
- Practice name and contact information.
- Staff accounts.
- Subscription plan.
- Practice settings.
- Client records.
- Financial records.
- Custom branding.

Strictly isolate tenant data.

Every tenant-owned record must be protected by tenant-scoped authorisation.

Do not rely exclusively on frontend filtering for tenant isolation.

Implement automated tests that attempt cross-tenant access.

### Module C: CRM

Develop a complete client relationship management system.

Features:
- Client registration.
- Client profiles.
- Contact information.
- Lead management.
- Referral tracking.
- Client communication history.
- Client categorisation.
- Client status management.
- Follow-up reminders.
- Client retention tracking.
- Enquiry management.

Provide a centralised client profile that connects CRM information with clinical records.

### Module D: Clinical Nutrition Records

Implement structured electronic nutrition records.

Support:
- Patient demographics.
- Presenting complaints.
- Medical history.
- Medication history.
- Dietary history.
- Food frequency information.
- Anthropometric measurements.
- Biochemical data.
- Clinical examination findings.
- Nutrition-focused physical findings.
- Nutrition assessment summaries.

Allow practitioners to document and review consultation history.

### Module E: Nutrition Care Process

Support the Nutrition Care Process:

1. Nutrition Assessment.
2. Nutrition Diagnosis.
3. Nutrition Intervention.
4. Nutrition Monitoring and Evaluation.

Implement ADIME documentation.

Support PES statements:
- Problem.
- Etiology.
- Signs and Symptoms.

Allow multiple nutrition diagnoses per encounter.

Provide structured documentation while allowing professional narrative notes.

Clinical documentation must be editable with appropriate version history and audit trails.

### Module F: Nutrition Calculators

Create a modular calculation engine.

Potential calculators:
- BMI.
- Energy requirements.
- Protein requirements.
- Fluid requirements.
- Anthropometric calculations.
- Paediatric growth assessment.
- Weight change calculations.
- Nutrient calculations.

Requirements:
- Document calculation formulas.
- Record units.
- Validate inputs.
- Handle missing data.
- Identify unsupported populations.
- Display calculation assumptions.
- Store calculation results with timestamps and input values.

Never silently substitute missing clinical information.

Do not present estimated calculations as definitive clinical decisions.

### Module G: Nutrition Care Planning

Implement:
- Nutrition goals.
- Nutrition interventions.
- Dietary recommendations.
- Meal planning.
- Food diary review.
- Nutrition education materials.
- Nutrition prescription tracking.
- Care plan progress.

Allow practitioners to create personalised nutrition plans.

### Module H: Food Composition Database

Design a food database integration layer.

Support:
- Food items.
- Food groups.
- Nutrient composition.
- Serving sizes.
- Household measurements.
- Food search.
- Nutrient calculations.

Allow future integration with national food composition tables and external databases.

Do not invent nutrient values.

Track the source and version of imported food composition data.

### Module I: Appointment Management

Implement:
- Appointment scheduling.
- Calendar views.
- Appointment categories.
- Practitioner availability.
- Appointment status.
- Cancellation and rescheduling.
- Follow-up appointments.
- Appointment reminders.
- Consultation history.

Support both in-person and virtual consultations.

### Module J: Client Portal

Create a secure client-facing portal.

Clients should be able to:
- View upcoming appointments.
- Request appointments.
- View assigned nutrition plans.
- Submit food diaries.
- Track agreed nutrition goals.
- View permitted progress reports.
- Communicate with their practitioner.

Clients must only access information explicitly authorised for them.

### Module K: Billing and Payments

Implement:
- Consultation fees.
- Service pricing.
- Invoice generation.
- Receipt generation.
- Payment tracking.
- Outstanding balances.
- Revenue reports.
- Payment history.

Design payment integrations to support international payment providers and Malawi payment methods, including Airtel Money, TNM Mpamba and PayChangu where technically available.

Never store raw payment card details.

### Module L: Subscription Management

Asclevia is a SaaS product.

Implement:
- Free plan.
- Individual practitioner plans.
- Professional plans.
- Clinic plans.
- Enterprise plans.

Support:
- Subscription creation.
- Subscription renewal.
- Plan upgrades.
- Plan downgrades.
- Subscription cancellation.
- Usage limits.
- Payment history.

Subscription entitlements must be enforced on the backend.

### Module M: Analytics and Reporting

Provide practice-level dashboards.

Potential metrics:
- Total clients.
- Active clients.
- New registrations.
- Consultation volume.
- Missed appointments.
- Follow-up completion.
- Revenue.
- Outstanding payments.
- Client retention.
- Nutrition care outcomes.

Allow authorised users to export appropriate reports.

### Module N: Notifications and Automation

Support:
- Email notifications.
- Appointment reminders.
- Follow-up reminders.
- Subscription notifications.
- Payment notifications.
- Internal staff notifications.

Use Laravel queues for asynchronous operations.

Make notifications configurable by practice.

### Module O: AI-Assisted Features

Prepare an extensible AI integration layer.

Potential features:
- AI-assisted clinical documentation.
- Consultation note summarisation.
- Draft nutrition education materials.
- Clinical guideline retrieval.
- Administrative message drafting.
- Practice analytics summaries.

Important restrictions:

- AI must not independently diagnose clients.
- AI must not independently prescribe treatment.
- AI-generated content must be reviewed by an authorised practitioner.
- Clinical recommendations must be grounded in approved references.
- Do not expose identifiable patient information to external AI providers without appropriate authorisation, safeguards and consent.
- Keep AI functionality optional.

## 6. Architecture Requirements

Use a modular monolith.

Organise business functionality into clearly separated modules.

Suggested structure:

```text
app/
  Modules/
    Authentication/
    Tenants/
    Users/
    Practitioners/
    CRM/
    Clients/
    Appointments/
    ClinicalRecords/
    NutritionAssessment/
    NutritionDiagnosis/
    NutritionIntervention/
    NutritionMonitoring/
    Calculators/
    MealPlanning/
    FoodDatabase/
    Billing/
    Subscriptions/
    Notifications/
    Analytics/

  Models/
  Policies/
  Jobs/
  Events/
  Listeners/
  Notifications/
  Providers/

routes/
  api.php
  web.php

database/
  migrations/
  seeders/
  factories/

tests/
  Feature/
  Unit/
```

Keep controllers thin.

Business logic should live in appropriate services, actions or domain classes.

Use Form Requests for input validation.

Use API Resources for consistent API responses.

Use database transactions for operations that require atomicity.

Avoid unnecessary abstraction and duplicated business logic.

## 7. API Requirements

Develop versioned APIs.

Use:

`/api/v1/`

Example endpoints:

- `POST /api/v1/auth/register`
- `POST /api/v1/auth/login`
- `GET /api/v1/clients`
- `POST /api/v1/clients`
- `GET /api/v1/clients/{id}`
- `GET /api/v1/appointments`
- `POST /api/v1/appointments`
- `GET /api/v1/clinical-records/{id}`
- `POST /api/v1/clinical-records`
- `GET /api/v1/nutrition-assessments`
- `POST /api/v1/nutrition-assessments`
- `GET /api/v1/invoices`
- `POST /api/v1/invoices`

Follow consistent HTTP status codes, validation responses and pagination conventions.

Generate and maintain API documentation using OpenAPI.

## 8. Security and Privacy

Asclevia handles sensitive healthcare information.

Security is a core requirement, not an optional feature.

Implement:
- Secure password hashing.
- HTTPS.
- Encryption at rest where appropriate.
- Secure session management.
- Tenant isolation.
- Role-based access control.
- Audit logs.
- Rate limiting.
- Input validation.
- Protection against SQL injection.
- Protection against XSS and CSRF.
- Secure file uploads.
- Database backups.
- Data retention policies.
- Consent management.
- Access logging.

Clinical records must not be exposed through public URLs.

Implement least-privilege access.

Consider applicable data protection laws, including Malawi's Data Protection Act and relevant requirements in markets where the product operates.

## 9. UI/UX Design Requirements

The application should feel like a premium professional SaaS product.

Design principles:
- Clean and minimal.
- Professional healthcare appearance.
- Responsive layouts.
- Accessible typography.
- Consistent spacing.
- Clear navigation.
- Intuitive forms.
- Useful empty states.
- Meaningful error messages.
- Loading indicators.
- Consistent visual hierarchy.

The dashboard should provide quick access to:
- Overview.
- Clients.
- CRM.
- Appointments.
- Clinical records.
- Nutrition care.
- Meal plans.
- Billing.
- Reports.
- Settings.

Avoid cluttered dashboards and unnecessary animations.

Optimise the interface for desktop, tablet and mobile devices.

## 10. Development Methodology

Work incrementally.

Do not attempt to implement the entire platform in one step.

Follow this sequence:

### Phase 1: Project Foundation
- Repository setup.
- Laravel configuration.
- PostgreSQL connection.
- Authentication.
- Multi-tenancy.
- Roles and permissions.

### Phase 2: CRM
- Client registration.
- Client profiles.
- Lead management.
- Client history.
- Follow-up management.

### Phase 3: Clinical Nutrition
- Clinical records.
- Nutrition assessment.
- PES statements.
- ADIME.
- Nutrition care planning.

### Phase 4: Practice Management
- Appointments.
- Billing.
- Invoices.
- Notifications.

### Phase 5: Client Engagement
- Client portal.
- Meal planning.
- Food diaries.
- Progress tracking.

### Phase 6: Advanced Capabilities
- Analytics.
- AI-assisted features.
- External integrations.
- Subscription automation.

### Phase 7: Production Readiness
- Security testing.
- Performance optimisation.
- Automated backups.
- Deployment.
- Monitoring.

## 11. Testing Requirements

Write automated tests for all important functionality.

Prioritise:
- Authentication.
- Authorisation.
- Tenant isolation.
- Client data access.
- Clinical record creation.
- Nutrition calculations.
- Appointment workflows.
- Billing.
- Subscription enforcement.
- API validation.

Never consider a feature complete merely because it works in the browser.

Run automated tests before declaring a task complete.

## 12. Instructions to the AI Coding Agent

Act as a senior software architect and experienced Laravel developer.

Before writing code:

1. Inspect the existing repository.
2. Understand the existing architecture.
3. Identify implemented and missing functionality.
4. Review dependencies.
5. Avoid overwriting working functionality.
6. Present a clear implementation plan.

During development:

- Work on one logical module at a time.
- Follow Laravel conventions.
- Write maintainable PHP code.
- Use meaningful names.
- Avoid unnecessary dependencies.
- Validate every input.
- Add automated tests.
- Document architectural decisions.
- Keep security and tenant isolation in mind.

Do not:
- Build everything in a single controller.
- Put business logic inside frontend components.
- Hardcode credentials or API keys.
- Expose patient information in logs.
- Use fake clinical data as real patient data.
- Invent clinical formulas.
- Introduce microservices without a clear justification.
- Claim features are complete without testing.

If requirements are unclear, explain the ambiguity and ask before making significant architectural assumptions.

## 13. Definition of Done

A feature is complete only when:

1. Its backend implementation exists.
2. Database changes are implemented.
3. Validation and authorisation are implemented.
4. Tenant isolation is verified.
5. Relevant automated tests pass.
6. API documentation is updated.
7. Frontend integration works where applicable.
8. Errors are handled appropriately.
9. Security implications are reviewed.

## 14. Overall Objective

Build ASCLEVIA into a reliable, scalable and commercially viable practice management platform.

The product should help nutrition professionals spend less time managing administrative tasks and more time delivering quality nutrition care.

**ASCLEVIA — Smarter Practice. Better Care.**
