Placement.pk Job Portal: Technical Design

Built with Laravel, Inertia, Vue 3 and MySQL 8 for three roles: Candidate, Employer and Admin.

1. Modules and user stories
The brief does not name the 12 modules, so these are proposed.
Authentication (Mandatory): all users log in securely; Google login is Stretch.
Access control (Mandatory): Admin restricts each role and suspends accounts.
Candidate profile (Mandatory): Candidate adds details and a resume; resume parsing is Stretch.
Company (Mandatory): Employer manages a company and Admin verifies it; team invites are Stretch.
Opportunities (Mandatory): Employer posts jobs and Admin approves them.
Skills (Mandatory): users tag skills and Admin manages the list; merging is Stretch.
Search (Mandatory): Candidate filters jobs and Employer finds candidates; recommendations are Stretch.
Applications (Mandatory): Candidate applies or withdraws and Employer reviews.
Tracking (Mandatory): Employer changes status and Candidate sees history; bulk updates are Stretch.
Notifications (Mandatory): users receive updates; job alerts are Stretch.
Admin dashboard (Mandatory): Admin reviews counts and queues; report export is Stretch.
Activity logs (Mandatory): Admin audits sensitive actions.

2. Database design in 3NF
Each table has an id primary key, except the two skill link tables, which use both foreign keys as the primary key.
users: name, unique email, password, role, status.
candidate_profiles: unique user_id (FK users), headline, city, experience_years, resume_path, is_searchable.
companies: unique owner_id (FK users), name, unique slug, verification_status.
opportunities: company_id (FK companies), title, description, type, city, status, published_at.
skills: unique name.
opportunity_skill: opportunity_id (FK), skill_id (FK).
candidate_skill: candidate_id (FK), skill_id (FK).
applications: opportunity_id (FK), candidate_id (FK), status, applied_at. A composite unique key on (opportunity_id, candidate_id) prevents duplicate applications.
application_status_histories: application_id (FK), from_status, to_status, changed_by (FK users), note, created_at. Rows are never edited.
notifications: user_id (FK users), type, data, read_at.
activity_logs: actor_id (FK users), action, subject_type, subject_id, created_at.

Indexes
Opportunity filtering: (status, type, city, published_at) and (status, city, published_at), with full text on title and description.
Candidate search: (is_searchable, city, experience_years), plus (skill_id, candidate_id) on candidate_skill.
Skill filtering: (skill_id, opportunity_id). Employer pipeline: (opportunity_id, status). Candidate history: (candidate_id, applied_at).
Application status repeats the latest history value for fast filtering, and both are saved in one transaction.

3. Architecture
Vue 3 pages use Inertia web routes, while external clients use versioned REST routes under /api/v1. Controllers validate input through Form Requests, authorize through Laravel Policies and call Service classes. Services handle business rules and database transactions. After saving, queued jobs send emails and notifications.

4. RBAC permissions
Candidate: edit own profile, browse jobs, apply, withdraw and view own applications. Cannot post jobs or search other candidates.
Employer: manage own company and jobs, search visible candidates, view own applicants and change their status. Cannot see another company's data.
Admin: verify companies, approve jobs, manage users and skills, and view all records and logs. Cannot apply or post jobs.

5. Six week plan
Week 1: design and ERD.
Week 2: authentication, roles, migrations and seed data.
Week 3: profiles, companies, skills and opportunities.
Week 4: search, applications and tracking.
Week 5: notifications, dashboard, logs and API.
Week 6: testing, performance checks and deployment.

Risks and mitigations
Scope growth: finish Mandatory work first.
Data leaks: apply Policies to every route and test access.
Slow search: seed large data and check queries with EXPLAIN.
Email failures: retry queued jobs.
Unsafe uploads: accept small PDF files and store them privately.

Synthetic data
Factories will create fake records only: 500 candidates, 50 companies, 100 skills, one thousand jobs and five thousand applications.
