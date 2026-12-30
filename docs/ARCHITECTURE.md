# RFC: Placement.pk Job Portal

**Task:** PK-FS-W1-02 · **Status:** Draft for review · **Stack:** Laravel, Inertia, Vue 3, MySQL 8 (InnoDB)

## 1. Summary

A job and internship portal with three roles: Candidate, Employer and Admin. It is built as one Laravel application (modular monolith). Inertia serves the web UI and `/api/v1` serves external clients. Both share the same validation, policies and services.

**Assumption to confirm:** the brief refers to 12 modules but does not name them. The list below is a proposal.

**Out of scope:** payments, in-app chat, video interviews, native mobile apps.

## 2. Requirements

**M** = Mandatory, **S** = Stretch.

| ID | Module | Persona | User story ("As a…, I can…") | Scope |
|---|---|---|---|---|
| 1.1 | Authentication | Candidate, Employer | register, verify my email, log in and reset my password | M |
| 1.2 | Authentication | Admin | log in with a seeded account (no public admin signup) | M |
| 1.3 | Authentication | Candidate | sign in with Google | S |
| 2.1 | Access Control | Admin | rely on each role seeing only permitted data and actions | M |
| 2.2 | Access Control | Admin | suspend or reactivate a user | M |
| 3.1 | Candidate Profile | Candidate | maintain my profile and upload a PDF resume | M |
| 3.2 | Candidate Profile | Candidate | have skills suggested from my resume | S |
| 4.1 | Company | Employer | create and edit my company profile | M |
| 4.2 | Company | Admin | verify or reject a company | M |
| 4.3 | Company | Employer | invite teammates to manage the company | S |
| 5.1 | Opportunities | Employer | draft, submit and close a job or internship | M |
| 5.2 | Opportunities | Admin | approve or reject a submitted opportunity | M |
| 6.1 | Skills | Candidate, Employer | tag my profile or opportunity with skills | M |
| 6.2 | Skills | Admin | add, rename and merge skills | M (merge: S) |
| 7.1 | Search | Candidate | search and filter opportunities by keyword, type, city, mode and skill | M |
| 7.2 | Search | Employer | search opted-in candidates by skill, city and experience | M |
| 7.3 | Search | Candidate | receive ranked recommendations | S |
| 8.1 | Applications | Candidate | apply once per opportunity and withdraw | M |
| 8.2 | Applications | Employer | view applicants and their resumes | M |
| 9.1 | Tracking | Employer | move an applicant through stages with a note | M |
| 9.2 | Tracking | Candidate | see my application's status timeline | M |
| 9.3 | Tracking | Employer | update applicants in bulk | S |
| 10.1 | Notifications | Candidate, Employer | get in-app and email alerts on relevant changes | M |
| 10.2 | Notifications | Candidate | subscribe to job alerts | S |
| 11.1 | Admin Dashboard | Admin | see counts and moderation queues | M |
| 11.2 | Admin Dashboard | Admin | export reports and view trends | S |
| 12.1 | Activity Logs | Admin | filter a log of sensitive actions | M |

### Status lifecycles

- **Opportunity:** `draft → pending → published → closed`, or `pending → rejected → draft`.
- **Application:** `submitted → under_review → shortlisted → interview → offered → hired`. Any non-final state may move to `rejected` (employer) or `withdrawn` (candidate).
- `hired`, `rejected` and `withdrawn` are final. Re-applying is not allowed in the MVP.

## 3. Database Design

### 3.1 ERD

```mermaid
erDiagram
    users ||--o| candidate_profiles : has
    users ||--o| companies : owns
    companies ||--o{ opportunities : posts
    opportunities ||--o{ opportunity_skill : requires
    skills ||--o{ opportunity_skill : tags
    candidate_profiles ||--o{ candidate_skill : has
    skills ||--o{ candidate_skill : tags
    candidate_profiles ||--o{ applications : submits
    opportunities ||--o{ applications : receives
    applications ||--o{ application_status_histories : records
    users ||--o{ application_status_histories : changes
    users ||--o{ notifications : receives
    users |o--o{ activity_logs : performs
```

### 3.2 Tables

All `id` columns are `BIGINT UNSIGNED AUTO_INCREMENT` primary keys unless noted. Mutable tables have `created_at` and `updated_at`.

| Table | Columns | Keys and constraints |
|---|---|---|
| `users` | id, name, email, email_verified_at, password, role (candidate/employer/admin), status (active/suspended), deleted_at | UQ(email) |
| `candidate_profiles` | id, user_id, headline, bio, city, experience_years, education_level, resume_path, is_searchable (default false) | FK user_id → users; UQ(user_id) |
| `companies` | id, owner_id, name, slug, website, city, description, verification_status, verified_by, verified_at | FK owner_id, verified_by → users; UQ(owner_id), UQ(slug) |
| `opportunities` | id, company_id, title, slug, description, type (job/internship), work_mode (onsite/remote/hybrid), city, salary_min, salary_max, status, published_at, deadline_at, deleted_at | FK company_id → companies; UQ(slug); CHECK(salary_max >= salary_min) |
| `skills` | id, name, slug | UQ(name), UQ(slug) |
| `opportunity_skill` | opportunity_id, skill_id, is_required | PK(opportunity_id, skill_id); both FKs |
| `candidate_skill` | candidate_id, skill_id, proficiency | PK(candidate_id, skill_id); FKs → candidate_profiles, skills |
| `applications` | id, opportunity_id, candidate_id, status, cover_letter, resume_path, applied_at | FKs → opportunities, candidate_profiles; **UQ(opportunity_id, candidate_id)** |
| `application_status_histories` | id, application_id, from_status (null on first), to_status, changed_by, note, created_at | FKs → applications, users; append-only |
| `notifications` | id (UUID), user_id, type, data (JSON), read_at, created_at | FK user_id → users |
| `activity_logs` | id, actor_id (null for system), action, subject_type, subject_id, properties (JSON), ip_address, created_at | FK actor_id → users |

**Delete rules:** pivot rows cascade. Applications and histories use `RESTRICT`. Users and opportunities are soft-deleted.

### 3.3 Normalization (3NF)

- Every non-key column depends on the whole key and nothing but the key. Many-to-many skills use pivot tables.
- `applications` stores no `company_id`, since it is reachable through the opportunity.
- `applications.status` is a **deliberate redundancy** with the latest history row, kept for fast filtering. Both are written in one transaction.
- `applications.resume_path` is a snapshot of what was submitted, so uploads must never overwrite old files.
- `activity_logs.subject_*` is polymorphic and has no FK by design.
- `notifications` uses a real `user_id` FK instead of Laravel's polymorphic default. This needs a small custom notification channel and a `hasMany` relation on `User`.

### 3.4 Indexing Strategy

| Table | Index | Query served |
|---|---|---|
| opportunities | (status, published_at) | Latest published |
| opportunities | (status, type, city, published_at) | Type, or type and city filters |
| opportunities | (status, city, published_at) | City without type |
| opportunities | (company_id, status, created_at) | Employer's listings |
| opportunities | (status, deadline_at) | Auto-close job |
| opportunities | FULLTEXT(title, description) | Keyword search |
| opportunity_skill | (skill_id, opportunity_id) | Opportunities by skill |
| candidate_profiles | (is_searchable, city, experience_years) | Candidate filters |
| candidate_profiles | FULLTEXT(headline, bio) | Candidate keyword search |
| candidate_skill | (skill_id, candidate_id) | Candidates by skill |
| applications | UQ(opportunity_id, candidate_id) | Duplicate prevention |
| applications | (opportunity_id, status, applied_at) | Employer pipeline |
| applications | (candidate_id, applied_at) | "My applications" |
| application_status_histories | (application_id, created_at) | Timeline |
| notifications | (user_id, read_at, created_at) | Unread list |
| activity_logs | (subject_type, subject_id, created_at) | Record history |
| activity_logs | (actor_id, created_at) | User history |

Composite indexes follow the leftmost-prefix rule, which is why city-only filtering has its own index. MySQL may prefer the FULLTEXT index for keyword queries and apply other filters afterwards. All plans must be checked with `EXPLAIN` on seeded data, and unused indexes removed.

```sql
-- Opportunity search: published, filtered, by skill
SELECT o.id, o.title, o.published_at
FROM opportunities o
WHERE o.status = 'published' AND o.deleted_at IS NULL
  AND o.type = ? AND o.city = ?
  AND EXISTS (SELECT 1 FROM opportunity_skill os
              WHERE os.opportunity_id = o.id AND os.skill_id = ?)
ORDER BY o.published_at DESC
LIMIT 20;

-- Candidate search: opted-in, by city, experience and skill
SELECT c.id, c.headline, c.experience_years
FROM candidate_profiles c
WHERE c.is_searchable = 1 AND c.city = ? AND c.experience_years >= ?
  AND EXISTS (SELECT 1 FROM candidate_skill cs
              WHERE cs.candidate_id = c.id AND cs.skill_id = ?)
ORDER BY c.experience_years DESC
LIMIT 20;
```

### 3.5 Duplicate Applications and Immutable History

```php
Schema::create('applications', function (Blueprint $table) {
    $table->id();
    $table->foreignId('opportunity_id')->constrained()->restrictOnDelete();
    $table->foreignId('candidate_id')->constrained('candidate_profiles')->restrictOnDelete();
    $table->string('status', 20)->default('submitted');
    $table->text('cover_letter')->nullable();
    $table->string('resume_path');
    $table->timestamp('applied_at')->useCurrent();
    $table->timestamps();

    $table->unique(['opportunity_id', 'candidate_id']);
    $table->index(['opportunity_id', 'status', 'applied_at']);
    $table->index(['candidate_id', 'applied_at']);
});
```

The unique constraint is the guarantee, even when two requests arrive together. The service catches `UniqueConstraintViolationException` and returns a friendly validation error (HTTP 422 in the API). Applications are never soft-deleted.

History rows cannot be edited: there are no update or delete routes, and the database rejects both.

```sql
CREATE TRIGGER ash_no_update BEFORE UPDATE ON application_status_histories
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'History is immutable';

CREATE TRIGGER ash_no_delete BEFORE DELETE ON application_status_histories
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'History is immutable';
```

## 4. System Architecture

```mermaid
flowchart LR
    B[Vue 3 pages] -->|Inertia| W[Web routes]
    C[API clients] -->|Sanctum| A[API /api/v1]
    W --> M[Middleware + FormRequest]
    A --> M
    M --> K[Controller]
    K --> P[Policy]
    K --> S[Service]
    S --> D[(MySQL)]
    S -->|after commit| Q[Queue]
    Q --> J[Email, notifications, logs]
```

| Layer | Responsibility | Must not |
|---|---|---|
| Vue pages and components | Display, form state | Enforce security |
| Controllers | Authorize, call a service, respond | Hold business rules |
| FormRequests | Validate input | Change data |
| Policies | Role and ownership checks | Change data |
| Services | Transactions, state transitions | Depend on the HTTP request |
| Queued jobs | Slow or retryable work | Be required for data consistency |

Web controllers return `Inertia::render()`. API controllers return API Resources.

### Apply flow

```mermaid
sequenceDiagram
    participant V as Vue page
    participant C as Controller
    participant S as ApplicationService
    participant D as MySQL
    participant Q as Queue
    V->>C: POST /opportunities/{id}/applications
    C->>C: Validate and authorize
    C->>S: apply(candidate, opportunity, data)
    S->>D: BEGIN, check still open (row lock)
    S->>D: Insert application and first history row
    S->>D: COMMIT
    S-->>Q: Dispatch notification after commit
    C-->>V: Redirect with success message
```

Status changes follow the same pattern: lock the application, check the transition is allowed, update the status, insert history, commit, then notify. Activity logs for security actions are written inside the transaction; other logs may be queued.

### Key API endpoints

| Method and path (under `/api/v1`) | Purpose |
|---|---|
| `GET /opportunities` | Search and filter |
| `POST /opportunities` | Create (Employer) |
| `POST /opportunities/{id}/applications` | Apply (Candidate) |
| `PATCH /applications/{id}/status` | Change stage (Employer, or Candidate withdrawing) |
| `GET /applications/{id}/history` | Timeline |
| `GET /candidates` | Candidate search (Employer, Admin) |

Lists are paginated and login, search and apply routes are rate-limited.

## 5. RBAC Permission Matrix

**Own** means owned by the user or their company. Guests can only browse published opportunities.

| Action | Candidate | Employer | Admin |
|---|---|---|---|
| Browse published opportunities | Yes | Yes | Yes |
| Edit candidate profile and resume | Own | No | No |
| Search candidates | No | Searchable only | All |
| View candidate resume | Own | Applicants to own jobs | All (logged) |
| Create or edit company | No | Own | Edit any |
| Verify company | No | No | Yes |
| Create opportunity | No | Own, verified company | No |
| Edit or close opportunity | No | Own | Close any |
| Approve or reject opportunity | No | No | Yes |
| Apply | Yes, verified email | No | No |
| Withdraw application | Own | No | No |
| View application and history | Own | Own jobs | All |
| Change application stage | No | Own jobs | No |
| See employer's internal notes | No | Own jobs | All |
| Manage skills | No | No | Yes |
| Manage users | No | No | Yes |
| View activity logs | No | No | Yes |
| View own notifications | Own | Own | Own |

Enforced by `CandidateProfilePolicy`, `CompanyPolicy`, `OpportunityPolicy`, `ApplicationPolicy`, `SkillPolicy`, `UserPolicy` and `ActivityLogPolicy`. `role` is never mass-assignable. Resumes live on a private disk and are served only through an authorized route. History notes are internal and hidden from candidates.

## 6. Six-Week Implementation Plan

| Week | Deliverables | Exit criteria |
|---|---|---|
| 1 | This RFC, ERD, repo setup | Design approved |
| 2 | Auth, roles, migrations, triggers, factories, seeders, CI | `migrate:fresh --seed` passes; role tests pass |
| 3 | Profiles, companies, skills, opportunities, moderation | Employer can publish after approval |
| 4 | Search, applications, status pipeline, history | Apply-to-hire works; duplicate test passes |
| 5 | Notifications, queues, admin dashboard, logs, API v1 | Queued email works; API tests pass |
| 6 | Policy tests, `EXPLAIN` review, security pass, deploy, docs | All Mandatory stories demonstrated |

Stretch work starts only when the Mandatory stories for that week are done.

### Risks

| Risk | Mitigation |
|---|---|
| Scope creep from Stretch items | Freeze Mandatory scope; review weekly |
| Data leaks between employers | Policy on every route; scoped queries; negative tests |
| Slow search as data grows | Seeded load test, `EXPLAIN`, pagination; external search later if needed |
| FULLTEXT ignores short terms such as "Go" or "C#" | Skill filters handle technology names |
| Failed or duplicate queued emails | Retries with backoff, failed-jobs monitoring, idempotent jobs |
| Malicious uploads | PDF only, size limit, random filenames, private storage |
| Host does not allow trigger creation | Check in Week 2; fall back to restricted database grants |

### Synthetic Data Plan

| Data | Count |
|---|---|
| Admins | 2 |
| Candidates | 500 |
| Employers and companies | 50 |
| Skills (curated list) | 100 |
| Opportunities (mixed statuses) | 1,000 |
| Applications with matching histories | 5,000 |

Use Laravel factories with a fixed Faker seed, `example.com` emails, a set list of Pakistani cities and dummy resume files. No real personal data. Run a second profile at ten times the volume for index testing.

### Testing

Feature tests cover every row of the permission matrix, duplicate applications, invalid status transitions, attempts to edit history, and employer-to-employer access.

## 7. Open Questions

1. Are these the official 12 modules?
2. Must every opportunity be approved, or only those from new companies?
3. Is one employer account per company enough for the MVP?
4. May candidates re-apply after withdrawing?
