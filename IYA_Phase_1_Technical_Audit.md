# IYA Signage Phase 1 Technical Audit

This audit covers the selected Desktop copy under **ANPOR_SMS_V1 5 2 app changes**. This copy sits under a parent Git repository with no commits and contains an existing Laravel repository. Phase 1 established a dedicated project repository and preserved the nested Laravel history. Prior results from the separate Phase 6 checkout do not establish this copy’s baseline. The work below follows the execution sequence in section 17 of the final requirements, which places architecture and database design before tenant implementation.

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

## Phase 1 stabilization completion

| Commit | Hash |
| --- | --- |
| Project baseline | d2eb72a32aff5900e1039369828e919f61d9de6e |
| Laravel baseline, including the 11 existing modified files | 0313729d896c2115e980f73cf323453b421c1385 |
| Project stabilization | a97d63d3c5bce823a307adf0150c02794d8af8d0 |
| Laravel stabilization | 6454e1fcebffd24aff23cf032d39dbce3f63e9d4 |

The nested Laravel repository retains its original history and its two new local commits. The GitHub delivery includes a full source snapshot of that verified Laravel tree so a clean clone can build it. The baseline commits exclude local environment files, signing keys, dependency directories, customer storage, compiled output and package releases. The original LG compatibility patch and its SDK files contained baseline whitespace. The stabilization check treats whitespace in patch context as part of the patch format.

| File or area | Root cause and correction |
| --- | --- |
| April performance-index migration and December repair migration | The April migration sorts before creation of the three target tables. The historical migration now guards table, column and index existence while retaining its original identifier and index names. The trailing repair creates missing indexes after table creation. Rolling back that repair leaves indexes in place because existing installations may already own them. |
| Web player and LG shared player | Standby and disabled playback left cache work queued. The player now clears the queue and its pending timer while standby preserves the manifest and completed downloads. A disabled payload clears the manifest, timestamp and playback IDs. |
| Web player and LG shared player | An empty response left the previous playlist version in the next poll. Empty and disabled responses now update their version and clear stale IDs so the same playlist can resume. |
| Web player, LG shared player and TV API | Live View started a playlist before receiving a report and could show simulated web playback after a device sample expired. The preview waits for matching playback, hides and pauses a stale view, and ignores an outdated metadata callback. The device-source cache marker is scoped to the current credential generation. Browser-only screens retain web reporting. A cache flush clears the marker until the device reports again. |
| LG shared player and Chromium 53 patch | The LG shared source lacked the Web content and heartbeat request guards. It now matches the Web source and the rebaselined package patch keeps LG-specific rendering and native offline storage. |
| Laravel markup assertions | Dashboard and assignment labels contain literal ampersands. Tests now verify the actual dashboard card URL and the assignment form action, method and fields. The playlist editor legitimately renders one empty preview control with metadata preload. The test verifies it has no source and still checks the existing item and excludes unloaded library media. No templates changed. |

## Verified test results

| Suite | Original baseline | Stabilized result |
| --- | --- | --- |
| Laravel PHPUnit on in-memory SQLite, PHP 8.4.29 | 12 passed, 75 migration errors | 87 passed, 617 assertions |
| Laravel PHPUnit with disposable MySQL as the configured default | No verified baseline on this copy | 87 passed, 617 assertions |
| Web player | 10 passed, 5 failed | 15 passed |
| LG shared player | 9 passed, 6 failed | 15 passed |
| Player extracted from newly built LG IPK 1.1.11 | No run on this copy | 15 passed |
| Chrome schedule editor | No run on this copy | 14 passed |

The full Laravel runs enable GD and use separate writable temporary Laravel storage directories. This resolved the upload test harness error after migration bootstrap and the pre-existing behavior failures were diagnosed. Tests used an in-memory database or a new MySQL 8.0 instance bound to loopback. The MySQL port, data directory and selected database were verified before tests or schema changes. Some tests set their own isolated connection. MySQL fresh installation applied all 39 migrations and exposed all six target indexes. An upgrade fixture with the historical migration recorded, one existing index and a media row gained all six indexes and kept the row through repair rollback and reapplication.

Phase 1 implementation and local verification are complete. Physical Android and LG playback, an upgrade rehearsal on a sanitized production copy, backup restoration and load testing remain pending. The existing public media route remains a blocker for multi-tenant release. The approved Professional entitlement remains 5 GB shared per company. Subscription implementation is outside this phase. Phase 1 is ready for review. Phase 2 has not started.
