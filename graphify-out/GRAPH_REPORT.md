# Graph Report - Kelompok-C  (2026-11-23)

## Corpus Check
- 224 files · ~77,922 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 22 file(s) not represented in the graph (top: (none) 17, .example 1, .xml 1)

## Summary
- 1561 nodes · 2753 edges · 165 communities (66 shown, 99 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 71 edges (avg confidence: 0.9)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `bf11fd16`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Order
- Illuminate\Database\Eloquent\Relations\BelongsTo
- ServiceArea
- composer.json
- OrderFactory.php
- TimeSlotGeneratorTest
- TestCase
- Cloud CLI
- verify-direct-push
- TherapistSearchTest
- PijatNetra: Sistem Informasi Manajemen & Pemesanan Layanan Terapi Pijat Tunanetra
- Laravel Boost Guidelines
- package.json
- Service
- CustomerOrderCancellationTest
- User
- .record
- CreatesTherapist
- Controller
- Illuminate\Http\RedirectResponse
- Illuminate\Http\Request
- TherapistVerificationTest
- web.php
- 2026_11_01_065644_encrypt_therapist_profile_nik_and_add_document_integrity_hash.php
- OrderSettlementTest
- TherapistNotificationTest.php
- AdminPanelTest
- Detection Checklist
- Illuminate\Database\Schema\Blueprint
- AuthenticationTest
- TimeSlot
- Closure
- Process
- Architecture Best Practices
- Perencanaan Sprint 2 (Draf untuk Sprint 2 Planning)
- OrderDownPaymentTest
- OrderApprovalTest
- CommissionRequest
- Security Best Practices
- Tailwind CSS Development
- OrderStatusTest
- TherapistSearchController
- AdminTherapistDocumentDownloadTest
- Advanced Query Best Practices
- Events and Notifications Best Practices
- Migration Best Practices
- Queue and Job Best Practices
- TherapistVerificationStatusTest
- LoginController.php
- Illuminate\Foundation\Http\FormRequest
- Caching Best Practices
- Database Performance Best Practices
- Eloquent Best Practices
- Illuminate\Database\Migrations\Migration
- Illuminate\Support\Facades\Schema
- 3. Naskah Demo
- 📋 3. Rincian Product Backlog Item (PBI) Sprint 1
- RoleMiddlewareTest
- TherapistProfilePageTest
- TherapistScheduleTest
- RegisterController.php
- bootstrap/app.php
- Blade and View Best Practices
- Error Handling Best Practices
- Task Scheduling Best Practices
- Endpoint Tests
- sprints/README.md
- Panduan Gladi Demo — Presentasi Sprint 1
- 2.2 Rincian per Anggota
- RegistrationTest
- ProfileTest
- PricingTest
- Collection Best Practices
- HTTP Client Best Practices
- Mail Best Practices
- Routing and Controller Best Practices
- laravel-best-practices/SKILL.md
- Convention and Style Best Practices
- Validation and Forms Best Practices
- Assertions
- testing-best-practices/SKILL.md
- Fakes, Mocks, and Determinism
- Test Suite Performance
- Reviewing Tests
- TimeSlotIntegrityTest
- Tinjauan Sprint 1 (Sprint 1 Review) & Usulan Lingkup Sprint 2
- AuditLogController.php
- OrderDownPaymentController.php
- OrderSettlementController.php
- TherapistProfileController.php
- TimeSlot.php
- AppServiceProvider
- Configuration Best Practices
- Naming and Structure
- MyOrdersPageTest
- SeededDemoDataTest
- admin.php
- Factories and Test Data
- Testing Best Practices
- 0001_01_01_000001_create_cache_table.php
- 2026_11_17_093446_add_unique_index_to_time_slots_table.php
- 2026_11_22_163558_add_commission_percent_to_orders_table.php
- Perencanaan Sprint 1 (Sprint 1 Backlog)
- TherapistRegistrationTest
- Laravel Application
- 2026_10_23_000002_create_therapist_documents_table.php
- 2026_10_23_000004_create_therapist_services_table.php
- 2026_10_23_000006_create_therapist_service_areas_table.php
- 2026_10_23_000007_create_therapist_schedules_table.php
- 2026_10_23_000008_create_time_slots_table.php
- 2026_10_23_000009_create_customer_health_records_table.php
- 2026_10_23_000010_create_orders_table.php
- 2026_10_23_000011_create_transactions_table.php
- 2026_10_23_000012_create_reviews_table.php
- 2026_10_23_000013_create_audit_logs_table.php
- 2026_10_23_000014_create_platform_settings_table.php
- ExampleTest
- views/orders/index.blade.php
- commission.blade.php
- form.blade.php
- audit-log/index.blade.php
- dashboard.blade.php
- history.blade.php
- services/index.blade.php
- verification/index.blade.php
- verification/show.blade.php
- forgot-password.blade.php
- login.blade.php
- register.blade.php
- reset-password.blade.php
- admin.blade.php
- create.blade.php
- down-payment.blade.php
- settlement.blade.php
- orders/show.blade.php
- profile/edit.blade.php
- jadwal/index.blade.php
- areas/edit.blade.php
- availability.blade.php
- notifications/index.blade.php
- therapists/orders/index.blade.php
- pricing/edit.blade.php
- therapists/show.blade.php

## God Nodes (most connected - your core abstractions)
1. `Order` - 84 edges
2. `TestCase` - 67 edges
3. `User` - 63 edges
4. `TherapistProfile` - 60 edges
5. `Controller` - 41 edges
6. `TherapistSearchTest` - 32 edges
7. `Service` - 28 edges
8. `TimeSlot` - 24 edges
9. `CustomerOrderCancellationTest` - 23 edges
10. `ServiceArea` - 21 edges

## Surprising Connections (you probably didn't know these)
- `PBI 11 — Formulir Pemesanan *(Rizaldy, 16 jam, prioritas 1)*` --references--> `Order`  [INFERRED]
  sprints/sprint-2/sprint-2.md → app/Models/Order.php
- `Follow Project Naming Conventions` --references--> `User`  [INFERRED]
  .claude/skills/laravel-best-practices/rules/style.md → app/Models/User.php
- `6. 👤 Ikhwan Nur Hidayat (102022400162) — PBI 8 & PBI 33-C` --references--> `TimeSlotGenerator`  [INFERRED]
  sprints/sprint-1/sprint-1-review.md → app/Services/TimeSlotGenerator.php
- `Test Class and Methods` --references--> `TestCase`  [INFERRED]
  .claude/skills/testing-best-practices/rules/naming.md → tests/TestCase.php
- `Global Fakes` --references--> `TestCase`  [INFERRED]
  .claude/skills/testing-best-practices/rules/performance.md → tests/TestCase.php

## Import Cycles
- None detected.

## Communities (165 total, 99 thin omitted)

### Community 0 - "Order"
Cohesion: 0.05
Nodes (16): SendOrderReminders, OrderCancellationController, OrderController, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), Order (+8 more)

### Community 1 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.06
Nodes (17): AuditLog, CustomerHealthRecord, PlatformSetting, Review, TherapistDocument, TherapistSchedule, Transaction, 📋 4. Rincian PBI & Kriteria Penerimaan (+9 more)

### Community 2 - "ServiceArea"
Cohesion: 0.08
Nodes (6): ServiceArea, {closure#2}(), DatabaseSeeder, OrderBookingTest, ServiceAreaTest, TherapistAvailabilityTest

### Community 3 - "composer.json"
Cohesion: 0.04
Nodes (48): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+40 more)

### Community 4 - "OrderFactory.php"
Cohesion: 0.06
Nodes (5): {closure#11}(), ServiceFactory, TherapistProfileFactory, TimeSlotFactory, UserFactory

### Community 5 - "TimeSlotGeneratorTest"
Cohesion: 0.09
Nodes (7): {closure#1}(), GenerateTimeSlots, {closure#5}(), TherapistScheduleController, {closure#1}(), TimeSlotGenerator, TimeSlotGeneratorTest

### Community 6 - "TestCase"
Cohesion: 0.12
Nodes (3): TherapistProfile, ExampleTest, TestCase

### Community 7 - "Cloud CLI"
Cohesion: 0.06
Nodes (30): Adding a cache to an existing environment, Adding a database to an existing environment, Checklists for Multi-Step Operations, Custom domain setup, Full environment setup (app + database + cache + domain), New app from scratch, Application Setup, Billing and Usage (+22 more)

### Community 8 - "verify-direct-push"
Cohesion: 0.07
Nodes (29): GH_TOKEN, PR_NUMBER, REPO, jobs, verify-direct-push, verify-pr-approval, name, on (+21 more)

### Community 10 - "PijatNetra: Sistem Informasi Manajemen & Pemesanan Layanan Terapi Pijat Tunanetra"
Cohesion: 0.07
Nodes (26): 1.1 Latar Belakang & Tujuan, 1.2 Keselarasan dengan Sustainable Development Goals (SDGs), 📌 1. Tentang Proyek, 👥 2. Tim Pengembang (Kelompok A-C), 📐 3. Tiga Aktor Utama (Peran Pengguna), 4.1 Struktur Format Commit, 4.2 Tipe Commit (`type`), 4.3 Ketentuan Penulisan (+18 more)

### Community 11 - "Laravel Boost Guidelines"
Cohesion: 0.09
Nodes (22): APIs & Eloquent Resources, Application Structure & Architecture, Artisan, Conventions, Deployment, Do Things the Laravel Way, Documentation Files, Foundational Context (+14 more)

### Community 12 - "package.json"
Cohesion: 0.13
Nodes (20): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, optionalDependencies, @laravel/multiplex@^0.4.1 (+12 more)

### Community 13 - "Service"
Cohesion: 0.15
Nodes (5): ServiceController, {closure#2}(), ServiceRequest, Service, {closure#1}()

### Community 16 - ".record"
Cohesion: 0.13
Nodes (5): {closure#1}(), {closure#2}(), TherapistVerificationController, AuditTrail, AuditLogTest

### Community 17 - "CreatesTherapist"
Cohesion: 0.13
Nodes (3): CreatesTherapist, RoleNavigationTest, OrderArrivalTest

### Community 18 - "Controller"
Cohesion: 0.18
Nodes (6): ConfigHistoryController, Controller, MyOrderController, NotificationController, VerificationStatusController, TherapistProfileController

### Community 19 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.16
Nodes (4): ForgotPasswordController, ResetPasswordController, ProfileController, 🔹 PBI 1: Autentikasi Pengguna & Pengelolaan Profil

### Community 20 - "Illuminate\Http\Request"
Cohesion: 0.20
Nodes (4): TimeSlotController, PricingController, ServiceAreaController, TherapistPortalController

### Community 23 - "2026_11_01_065644_encrypt_therapist_profile_nik_and_add_document_integrity_hash.php"
Cohesion: 0.12
Nodes (4): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}()

### Community 27 - "Detection Checklist"
Cohesion: 0.15
Nodes (11): A. Validation & HTTP input, B. Controllers & routing, C. Authorization, D. Eloquent & models, Detection Checklist, E. Architecture & organization, F. Frontend & views, G. Database & migrations (+3 more)

### Community 28 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 30 - "TimeSlot"
Cohesion: 0.36
Nodes (3): {closure#1}(), OrderBookingController, TimeSlot

### Community 32 - "Closure"
Cohesion: 0.29
Nodes (3): EnsureTherapistApproved, EnsureUserHasRole, EnsureUserIsActive

### Community 33 - "Process"
Cohesion: 0.17
Nodes (11): Edge cases, Glob mapping, Ground Rules (read before you start), Infer Conventions, Process, Step 0: Orient, Step 1: Predefined sweep, Step 2: Open-ended pass (+3 more)

### Community 34 - "Architecture Best Practices"
Cohesion: 0.17
Nodes (11): Architecture Best Practices, Depend on Contracts at Boundaries, Extract Focused Business Operations, Follow Framework Conventions, Inject Required Dependencies, Specify a Deterministic Sort Order, Use Atomic Locks for Race Conditions, Use `Concurrency::run()` for Parallel Execution (+3 more)

### Community 35 - "Perencanaan Sprint 2 (Draf untuk Sprint 2 Planning)"
Cohesion: 0.17
Nodes (10): Audit Kode Akhir Sprint 1, Bagus bila sempat, Sebaiknya diperbaiki, Wajib diperbaiki (sebelum fitur pemesanan dibangun), 🎯 1. Sprint Goal, 🔧 2. Hari 1–3: Bereskan Fondasi Dulu, ⚖️ 3. Pembagian Tugas, 🏁 6. Definition of Done Sprint 2 (+2 more)

### Community 39 - "Security Best Practices"
Cohesion: 0.18
Nodes (11): Apply Cross-Site Request Forgery Protection, Audit Dependencies, Authorize Protected Actions, Bind Query Parameters, Control Mass Assignment, Encrypt Sensitive Attributes When Appropriate, Escape Output in Its Context, Keep Secrets Out of Application Code (+3 more)

### Community 40 - "Tailwind CSS Development"
Cohesion: 0.18
Nodes (10): Basic Usage, Common Pitfalls, CSS-First Configuration, Dark Mode, Documentation, Import Syntax, Replaced Utilities, Spacing (+2 more)

### Community 42 - "TherapistSearchController"
Cohesion: 0.24
Nodes (3): TherapistSearchController, TherapistSearchRequest, 🔹 PBI 6: Pencarian & Penyaringan Terapis Multifaktor

### Community 44 - "Advanced Query Best Practices"
Cohesion: 0.20
Nodes (9): Advanced Query Best Practices, Combine Related Counts with Conditional Aggregates, Compare `whereHas()` with an `IN` Subquery, Consider a Correlated Subquery for Has-Many Ordering, Create Dynamic Relationships with a Subquery Foreign Key, Design Composite Indexes for the Query, Measure Two Simple Queries Against One Complex Query, Reuse Loaded Parent Models with `setRelation()` (+1 more)

### Community 45 - "Events and Notifications Best Practices"
Cohesion: 0.20
Nodes (9): Cache Event Discovery During Production Deployment, Dispatch Queued Notifications After Commit, Events and Notifications Best Practices, Implement `HasLocalePreference` on Notifiable Models, Queue Slow Notifications, Rely on Event Discovery, Route Notification Channels to Dedicated Queues, Use On-Demand Notifications for Non-User Recipients (+1 more)

### Community 46 - "Migration Best Practices"
Cohesion: 0.20
Nodes (9): Define Foreign-Key Constraints Deliberately, Design Indexes for Real Queries, Generate Migrations with Artisan, Keep Migrations Focused, Make Rollbacks Honest, Migration Best Practices, Mirror Defaults Only When Unsaved Models Need Them, Stage Changes That Affect Existing Rows (+1 more)

### Community 47 - "Queue and Job Best Practices"
Cohesion: 0.20
Nodes (9): Back Off Transient Failures, Batch Jobs for Group Coordination, Configure Time-Based Retry Limits Deliberately, Handle Terminal Failure When Needed, Keep Reservation Time Longer Than Execution Time, Queue and Job Best Practices, Rate Limit External Calls, Use Horizon for Redis Queue Operations (+1 more)

### Community 52 - "Caching Best Practices"
Cohesion: 0.22
Nodes (8): Caching Best Practices, Configure Failover Cache Stores in Production, Consider `Cache::flexible()` for Stale-While-Revalidate, Use `Cache::add()` for Atomic Conditional Writes, Use `Cache::memo()` to Avoid Redundant Hits Within an Execution, Use `Cache::remember()` for Cache-Aside Reads, Use Cache Tags to Invalidate Related Groups, Use `once()` for In-Process Memoization

### Community 53 - "Database Performance Best Practices"
Cohesion: 0.22
Nodes (8): Add Indexes for Measured Query Patterns, Count Relationships Without Loading Them, Database Performance Best Practices, Eager Load Relationships Before Iterating, Keep Queries Out of Blade Templates, Prevent Lazy Loading in Development, Process Large Data Sets Incrementally, Select Only Needed Columns

### Community 54 - "Eloquent Best Practices"
Cohesion: 0.22
Nodes (8): Apply Global Scopes Sparingly, Cast Date and Time Attributes, Define Attribute Casts, Define Precise Relationship Types, Eloquent Best Practices, Keep Application Queries Model-Aware, Use Local Scopes for Reusable Queries, Use `whereBelongsTo()` for Relationship Queries

### Community 57 - "3. Naskah Demo"
Cohesion: 0.22
Nodes (9): 3. Naskah Demo, A. Keamanan & Login (2 menit) — Rizky + Aditya, B. Daftar Mitra Terapis (2 menit) — Ayya, C. Verifikasi Admin & Log Audit (3 menit) — Irfani + Ikhwan, D. Panel Admin (2 menit) — Zahra, E. Persiapan Terapis (3 menit) — Ikhwan + Rizaldy, F. Pencarian Pelanggan & Profil Terapis (3 menit) — Aditya + Irfani + Rizaldy, Pembukaan (1 menit) — Rizky (+1 more)

### Community 58 - "📋 3. Rincian Product Backlog Item (PBI) Sprint 1"
Cohesion: 0.22
Nodes (9): 📋 3. Rincian Product Backlog Item (PBI) Sprint 1, 🔹 PBI 10: Pencarian Terapis Berdasarkan Wilayah & Slot Jam Tertentu, 🔹 PBI 2: Registrasi Terapis & Unggah Dokumen Verifikasi, 🔹 PBI 33: Non-Fungsional: Keamanan, RBAC, Enkripsi Data & Audit Log, 🔹 PBI 3: Persetujuan / Penolakan Pendaftaran Terapis oleh Admin, 🔹 PBI 5: Dasbor Pemantauan Admin, Katalog Layanan & Komisi, 🔹 PBI 7: Halaman Profil Detail Terapis, Tarif & Ulasan, 🔹 PBI 8: Jam Kerja Mingguan & Manajemen Slot Waktu Terapis (+1 more)

### Community 63 - "bootstrap/app.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 64 - "Blade and View Best Practices"
Cohesion: 0.25
Nodes (7): Blade and View Best Practices, Prefer Components for Explicit Interfaces, Return Blade Fragments for Partial Rendering, Share Compatible View Data with a View Composer, Share Parent Component Props with `@aware`, Use `$attributes->merge()` in Component Templates, Use `@pushOnce` for Per-Component Scripts

### Community 65 - "Error Handling Best Practices"
Cohesion: 0.25
Nodes (7): Add Context to Exception Classes, Choose Where to Report and Render Exceptions, Define JSON Rendering for API Routes, Error Handling Best Practices, Mark Exceptions the Handler Should Not Report, Prevent Duplicate Reports of One Exception Instance, Throttle High-Volume Exception Reports

### Community 66 - "Task Scheduling Best Practices"
Cohesion: 0.25
Nodes (7): Bound Work Inside the Task, Group Shared Configuration, Prevent Unwanted Overlap, Restrict Tasks by Environment, Run a Task on One Server, Run Eligible Commands in the Background, Task Scheduling Best Practices

### Community 67 - "Endpoint Tests"
Cohesion: 0.25
Nodes (7): Endpoint Coverage, Endpoint Tests, How to Write the Test, Tenant Isolation, Test Authorization at the Policy Level, Testing Validation, Which Layer Owns Which Case

### Community 68 - "sprints/README.md"
Cohesion: 0.29
Nodes (4): 📁 Berkas Perencanaan Aktif, Perencanaan Sprint (Agile Scrum), Sprint 1 — [`sprint-1/`](sprint-1/), 👥 Tim Kelompok A-C (7 Anggota)

### Community 69 - "Panduan Gladi Demo — Presentasi Sprint 1"
Cohesion: 0.25
Nodes (8): 1. Persiapan Laptop Demo (sekali, ± 10 menit), 2. Pembagian Pembawa Demo, 4. Mengulang Gladi, 5. Rencana Cadangan, 6. Hal yang Diketahui (jawaban jika ditanya), Akun Dummy (kata sandi semua: `password123`), Menu per Peran, Panduan Gladi Demo — Presentasi Sprint 1

### Community 70 - "2.2 Rincian per Anggota"
Cohesion: 0.25
Nodes (8): 1. 👤 Rizky Saputra Al Amir (102022430003) — PBI 1, 2.2 Rincian per Anggota, 2. 👤 Ayya Fitriana Nafik (102022400216) — PBI 2 & PBI 33-A, 3. 👤 Irfani Zahra (102022400144) — PBI 3 & PBI 10, 4. 👤 Zahra Daniah (102022400118) — PBI 5, 5. 👤 Muhammad Aditya Wildan (102022400055) — PBI 6 & PBI 33-B, 6. 👤 Ikhwan Nur Hidayat (102022400162) — PBI 8 & PBI 33-C, 7. 👤 Rizaldy Ramadhan (102022430064) — PBI 7 & PBI 9

### Community 74 - "Collection Best Practices"
Cohesion: 0.29
Nodes (6): Choose Between `cursor()` and `lazy()`, Collection Best Practices, Use `#[CollectedBy]` for Custom Collection Classes, Use Higher-Order Messages for Simple Operations, Use `lazyById()` When Updating Records While Iterating, Use `toQuery()` for Bulk Operations on Collections

### Community 75 - "HTTP Client Best Practices"
Cohesion: 0.29
Nodes (6): Fake HTTP Requests in Tests, Handle Errors Explicitly, HTTP Client Best Practices, Pool Independent Requests, Retry Only Safe Operations, Set Explicit Timeouts

### Community 76 - "Mail Best Practices"
Cohesion: 0.29
Nodes (6): Assert the Delivery Mode, Dispatch Queued Mail After Commit, Mail Best Practices, Queue Slow Mail Delivery, Separate Content and Delivery Tests, Use Markdown Mailables When They Fit

### Community 77 - "Routing and Controller Best Practices"
Cohesion: 0.29
Nodes (6): Keep Controllers Focused on HTTP Concerns, Organize Controllers Around Resources, Routing and Controller Best Practices, Scope Nested Bindings, Use Implicit Route Model Binding, Use Resource Routes for Resourceful Actions

### Community 78 - "laravel-best-practices/SKILL.md"
Cohesion: 0.29
Nodes (5): Consistency First, Decision Rules, How to Apply, Laravel Best Practices, Rule Index

### Community 79 - "Convention and Style Best Practices"
Cohesion: 0.29
Nodes (6): Convention and Style Best Practices, Follow Project Naming Conventions, Keep Presentation Code Maintainable, Prefer Clear, Idiomatic Syntax, Use Utilities When They Clarify Intent, Write Comments That Explain Why

### Community 80 - "Validation and Forms Best Practices"
Cohesion: 0.29
Nodes (6): Add Cross-Field Validation After Base Rules, Express Conditional Rules Clearly, Extract Validation When It Improves the Boundary, Prefer Readable Rule Syntax, Use Only Intended Validated Data, Validation and Forms Best Practices

### Community 81 - "Assertions"
Cohesion: 0.29
Nodes (6): Arrange, Act, Assert, Assert a Known Value, Assert the Complete Result, Assertions, How to Find the Correct Assertion, Named Response Assertions

### Community 82 - "testing-best-practices/SKILL.md"
Cohesion: 0.29
Nodes (3): Built-in Laravel Assertion Methods, How to Find Test Framework Features, Security Tests

### Community 83 - "Fakes, Mocks, and Determinism"
Cohesion: 0.29
Nodes (7): Database, Fakes, Mocks, and Determinism, Framework Fakes, How to Isolate a Dependency, Mocking, Outbound HTTP Testing, Time and Randomness

### Community 84 - "Test Suite Performance"
Cohesion: 0.29
Nodes (6): Common Errors, Global Fakes, How to Find a Slow Test, How to Run the Suite in Parallel, Test Environment, Test Suite Performance

### Community 85 - "Reviewing Tests"
Cohesion: 0.29
Nodes (6): Assertions, Coverage, Data and Determinism, Names and Structure, Reviewing Tests, Test Value

### Community 87 - "Tinjauan Sprint 1 (Sprint 1 Review) & Usulan Lingkup Sprint 2"
Cohesion: 0.29
Nodes (7): 📌 1. Ringkasan, 2.1 Temuan Kritis (Keamanan), 2.3 Catatan Proses (Retrospektif), 🔴 2. Sisa Pekerjaan Sprint 1 (Carry-over) — Prioritas Utama, 🛠️ 3. Usulan Lingkup Sprint 2 — MVP End-to-End, 🏁 4. Langkah Selanjutnya, Tinjauan Sprint 1 (Sprint 1 Review) & Usulan Lingkup Sprint 2

### Community 92 - "TimeSlot.php"
Cohesion: 0.47
Nodes (3): {closure#8}(), {closure#1}(), {closure#2}()

### Community 94 - "Configuration Best Practices"
Cohesion: 0.33
Nodes (5): Configuration Best Practices, Name Repeated Domain Values, Protect Production Secrets, Read Environment Variables in Configuration Files, Use `App::environment()` for Environment Checks

### Community 95 - "Naming and Structure"
Cohesion: 0.33
Nodes (5): File Layout, Grouping, Naming and Structure, Naming Tests, Test Class and Methods

### Community 99 - "Factories and Test Data"
Cohesion: 0.40
Nodes (4): Data Providers, Each Test Makes Its Own Data, Factories and Test Data, Record Construction

### Community 100 - "Testing Best Practices"
Cohesion: 0.40
Nodes (5): Consistency First, How to Apply, Rule Index, Testing Best Practices, What to Test

### Community 106 - "Perencanaan Sprint 1 (Sprint 1 Backlog)"
Cohesion: 0.40
Nodes (5): 🎯 1. Tujuan Sprint (Sprint Goal), ⚖️ 2. Pembagian Beban Kerja Merata (7 Anggota Tim), 🏁 4. Definition of Done (DoD) Sprint 1, 👥 5. Akun Dummy Pengujian Sprint 1 (*Placeholder Users*), Perencanaan Sprint 1 (Sprint 1 Backlog)

### Community 109 - "Laravel Application"
Cohesion: 0.50
Nodes (3): Agent Setup, Laravel Application, Prerequisites

## Knowledge Gaps
- **29 isolated node(s):** `layouts.admin`, `layouts.admin`, `admin.partials.errors`, `layouts.admin`, `layouts.admin` (+24 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 732 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **99 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Order`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `ServiceArea`, `OrderFactory.php`, `TestCase`, `TherapistSearchTest`, `CustomerOrderCancellationTest`, `CreatesTherapist`, `TherapistVerificationTest`, `OrderSettlementTest`, `TherapistNotificationTest.php`, `AdminPanelTest`, `AuthenticationTest`, `OrderDownPaymentTest`, `RoleMiddlewareTest`, `TherapistProfilePageTest`, `RegisterController.php`, `Convention and Style Best Practices`, `MyOrdersPageTest`, `SeededDemoDataTest`, `RoleMiddlewareTest.php`?**
  _High betweenness centrality (0.234) - this node is a cross-community bridge._
- **Are the 3 inferred relationships involving `Order` (e.g. with `🛠️ 3. Usulan Lingkup Sprint 2 — MVP End-to-End` and `🔗 5. Kerja Paralel Tanpa Jalur Kritis (2 Minggu, per 3 Hari)`) actually correct?**
  _`Order` has 3 INFERRED edges - model-reasoned connections that need verification._
- **What connects `layouts.admin`, `layouts.admin`, `admin.partials.errors` to the rest of the system?**
  _29 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Order` be split into smaller, more focused modules?**
  _Cohesion score 0.05030864197530864 - nodes in this community are weakly interconnected._
- **Why does `Follow Project Naming Conventions` connect `Convention and Style Best Practices` to `User`?**
  _High betweenness centrality (0.152) - this node is a cross-community bridge._
- **Are the 3 inferred relationships involving `TestCase` (e.g. with `Test Class and Methods` and `Global Fakes`) actually correct?**
  _`TestCase` has 3 INFERRED edges - model-reasoned connections that need verification._
- **Should `Illuminate\Database\Eloquent\Relations\BelongsTo` be split into smaller, more focused modules?**
  _Cohesion score 0.06493506493506493 - nodes in this community are weakly interconnected._