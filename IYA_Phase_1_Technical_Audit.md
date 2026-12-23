# IYA Signage Phase 1 Technical Audit

This audit covers the selected Desktop copy under **ANPOR_SMS_V1 5 2 app changes**. The parent Git repository has no commits, so this copy has no commit identifier. Prior results from the separate Phase 6 checkout do not establish this copy’s baseline. The work below follows the execution sequence in section 17 of the final requirements, which places architecture and database design before tenant implementation.

## Reusable components and required changes

| Area | Existing implementation | Work for the architecture phase |
| --- | --- | --- |
| Application and database | Laravel 13, Blade, PHP 8.3 or later, MySQL target and 38 migration files. Existing models cover users, roles, topology, displays, media, playlists, layouts, schedules and assignments. | Preserve the stack. Inventory identifiers and relationships on a sanitized database copy. Design ownership columns, company-scoped uniqueness and a reversible backfill that preserves identifiers and relationships. |
| Administration and access | Existing web login, session authentication and permission middleware. | Bind each request to a verified company membership. Apply company and branch boundaries to reads, writes, option lists, reports and background jobs. Preserve existing role checks. |
| Device API | Pairing, polling, heartbeat and acknowledgments already have routes. Screen middleware authenticates a bearer token and checks that it belongs to the requested screen. | Derive ownership from the authenticated screen. Preserve pairing, response formats, existing playlist assignments and offline playback across migration. |
| Scheduling and playback | AssignmentPublisher and ContentResolver drive content selection, including default playlists. Web, Android TV and LG webOS source is present. | Preserve playlist resolution while adding ownership to assignments, fallback, presence and cache invalidation. Assess the previously verified fixes against this copy before applying them. |
| Media | The existing TV media controller resolves active files and returns public cache headers. | Require company-aware access and a compatible authorized delivery path for paired TVs. Validate range requests and offline caching before changing installed player behavior. |
| Operations | Scheduled heartbeat pruning and closed-day archiving exist. Laravel supplies queue and cache foundations. | Establish a disposable database, a migration rehearsal, worker and scheduler configuration, telemetry and a verified backup restore. |
| Commercial rules | The final requirements approve two plans and company-wide storage allocations. | Keep plan, price and quota decisions in the documented later phases. Use 1 GB for Basic and 5 GB for Professional. Test seat proration, verified payment and existing-playback continuity when those features are implemented. |

## Phase 1 verification

| Check | Result |
| --- | --- |
| Laravel PHPUnit on SQLite in memory, PHP 8.4.29 | 87 tests, 12 passed, 75 errors, 20 assertions. A migration dated 2026-04-16 creates indexes on media before the 2026-10-08 migration creates that table. |
| Web player JavaScript | 10 passed and 5 failed of 15 |
| LG shared source JavaScript | 9 passed and 6 failed of 15 |
| Physical Android and LG TVs | Pending |
| Production migration and restore rehearsal | Pending |

Both JavaScript suites fail on scheduled sleep, layout sleep, disabled-screen cache, Live View position and pause/resume. The LG source also fails the single-flight request test. These are baseline results for this copy. Classify the failures against the requirements before changing application behavior or assertions.

## Sequence and effort

Phase 1 covers this audit and reproducible baselines. Phase 2 should produce the architecture diagram, ownership schema, API change list, backfill and rollback design, and acceptance tests. Give the architecture and fixture work a provisional estimate of **2–4 engineering days** once a sanitized schema and source baseline are available. Estimate Phase 3 after ownership exceptions and player compatibility are understood.

For tenant implementation, require synthetic companies A and B to exercise web, device, media, cache and job boundaries. Rehearse migrations on disposable MySQL with pre-paired devices and compare identifiers and resolved content before and after. Use recorded automated results and physical-device results as separate evidence.

**Phase 1 review status:** hold phase advancement for audit review. Fix the fresh-install migration order and verify the playback failures before using this copy as a clean baseline. Re-run Laravel on disposable SQLite and MySQL and both player suites. Establish a project-level Git baseline before application changes so the selected source can be reviewed independently of the surrounding workspace.

