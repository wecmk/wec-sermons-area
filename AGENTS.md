# AGENTS.md

WEC Members (`members.wecmk.org`) — Symfony 7.4 sermon archive & media management app on PHP 8.4, Doctrine ORM, EasyAdmin 4, MariaDB/MySQL, and Symfony AssetMapper/ImportMap (no Node.js/Yarn/Webpack).

## Execution & Coding Rules

- **Map first, search before reading:** Read `PROJECT_MAP.md` before directory listings or broad searches. Locate symbols with `grep`/search first, then read only targeted line ranges instead of whole files.
- **Never scan or read:** `vendor/`, `var/`, `.phpunit.cache/`, `composer.lock`, `symfony.lock`, `public/assets/`, `public/bundles/`, `assets/vendor/`, `.idea/`, binary images (`assets/images/`, `public/*.png`, `public/*.ico`), or local secrets (`.env*.local`, `config/secrets/**/decrypt.private.php`).
- **Quiet CLI:** Use concise output flags (`--quiet`, `--porcelain`, `--no-progress`, `--fields=...`, `--format=json`, PHPStan `--error-format=raw`, `git status --short`, `git diff --stat`). Filter or tail long stdout/stderr rather than dumping full logs into context. In PowerShell, always pass Markdown/backtick bodies (e.g. `gh issue create/edit`) via a single-quoted here-string (`@' ... '@ | ... --body-file -`) so backticks are not treated as escape sequences.
- **Minimal diffs:** Edit only task-required lines; do not reformat, reorder imports, or refactor untouched code.
- **Avoid redundant context:** Batch independent reads/searches in parallel, do not re-read files already in context, and keep replies concise (skip repeating unchanged code or full command transcripts).
- **Prompt the user for long/heavy test runs:** Do **not** automatically run the full DB/functional test suite, multi-file functional tests, full-repo PHPStan, or full Rector checks when they may be slow or produce large output. Instead, give the user the exact command(s) to run manually, pause, and wait for the user to paste the CLI output before continuing.
- **Keep agent docs lean & in sync:** Update `PROJECT_MAP.md` when routes, entities, services, listeners, commands, or tests change. Update `AGENTS.md` *only* if a repo-wide invariant, auth rule, or verification command changes—revise existing lines in place rather than appending bloat.

## Verification Commands

- **Fast targeted checks (agent may run directly while iterating):**
  - Single unit test file/filter (no DB): `php vendor/bin/phpunit --testsuite unit --filter <TestName> --stop-on-failure`
  - Fast all-unit suite (no DB): `php vendor/bin/phpunit --testsuite unit --stop-on-failure` (or `.\scripts\run-tests.ps1 -UnitOnly`)
  - Targeted PHPStan on changed files (requires warmed test container XML):
    `php vendor/bin/phpstan analyse <path1> <path2> --error-format=raw --no-progress --memory-limit=512M`
- Symfony lints (quiet): `php bin/console lint:container --env=test --quiet`, `php bin/console lint:twig templates --env=test --quiet`, `php bin/console lint:yaml config --parse-tags --env=test --quiet`
- **Long / full verification runs (prompt the user to run and paste output):**
  - Warm test cache (if needed for PHPStan): `php bin/console cache:warmup --env=test --quiet`
  - Full test suite (Windows isolated XAMPP MariaDB on port `3307`): `.\scripts\run-tests.ps1` (supports `--filter <TestName>`, `-UseExistingDb`, `-ResetDb` for corrupted DB recovery)
  - Full test suite (against existing `DATABASE_URL`): `php vendor/bin/phpunit`
  - Full PHPStan (level 6 on `src/` and `tests/`): `php vendor/bin/phpstan analyse --error-format=raw --no-progress --memory-limit=512M`
  - Full lints / Rector check: `composer lint` and `vendor/bin/rector --dry-run --no-progress-bar`
- **CI parity:** `.github/workflows/ci.yml` runs `composer validate --no-check-publish`, `assets:install`, `importmap:install`, `cache:warmup --env=test`, `composer lint`, `composer phpstan`, and `php vendor/bin/phpunit` against MariaDB 10.11.

## Critical Architectural Invariants

- **Soft deletes (`Event`, `Series`):** Both implement `SoftDeletableInterface` + `SoftDeletableTrait`. `App\Doctrine\Filter\SoftDeleteFilter` (`deleted_at IS NULL`) is globally enabled in `config/packages/doctrine.yaml`, and `SoftDeleteListener` (`onFlush`) converts `EntityManager::remove()` into setting `deletedAt` instead of hard deletion. EasyAdmin CRUD controllers also call `$entity->delete()`.
- **Sequential `Event.shortId`:** `UpdateShortIdEventListener` (`onFlush` priority 500 + `postFlush`) assigns `shortId >= 4000` for newly inserted `Event` rows with `shortId <= 0`, serialized on MySQL/MariaDB via `GET_LOCK('wec_event_short_id', 10)` and `SELECT MAX(...) FOR UPDATE`.
- **YouTube metadata sync:** `EventUpdateYouTubeNotifier` buffers updated `Event` IDs in `postUpdate` (only non-deleted events dated after `10 April 2021` with non-empty `youTubeLink`) and dispatches `UpdateYouTubeVideoMessage` in `postFlush`. The message is currently routed to `sync` in `config/packages/messenger.yaml` and handled by `UpdateYouTubeVideoMessageHandler`.
- **Attachment files & deletion:** Binary media files live flat by UUID filename under `%kernel.project_dir%/../media/` (overridden to `var/test-media/` in `config/services_test.yaml`). `WecFilesystem::getFilePath()` rejects path separators and traversal. `AttachmentMetadataDeletedNotifier` (`preRemove`) deletes the disk file when an `AttachmentMetadata` row is removed.
- **Public download gating:** `AttachmentMetadata::isDownloadable()` requires `event instanceof CanBeDownloaded`, `!$event->isDeleted()`, `$attachment->getIsPublic()` (which requires BOTH `$type->getCanBePublic() === true` AND `$attachment->isPublic === true`), and `$attachment->complete === true`.
- **Auth & Google OAuth:**
  - Public routes: `/login`, `/publicsermon/*`, `/api/you_tube_live_services`.
  - `/api/*` (except `you_tube_live_services`): stateless HTTP Basic (`api` firewall).
  - `/admin`: `ROLE_ADMIN`; `/connect/google*` and `/youtube/{id}`: `ROLE_ADMIN` or `ROLE_API`; everything else: `ROLE_USER` (`main` firewall, form login + login link).
  - `UserLoginEvent` triggers on `main` login for `ROLE_ADMIN`/`ROLE_API`: refreshes expiring Google OAuth tokens silently or redirects to `/connect/google`.
  - Google OAuth callback (`GoogleController::connectCheck`) enforces `OAUTH_GOOGLE_ALLOWED_SUB` or verified `OAUTH_GOOGLE_ALLOWED_EMAIL`.
- **Env-scoped services:** `App\DataFixtures\*` and `App\Command\InitCommand` are only registered in `dev` and `test` (`config/services.yaml`). `UsersFixture.php` is gitignored/local-only (ignored in `phpstan.dist.neon`).

## Coding & Testing Conventions

- Target PHP 8.4 (`declare(strict_types=1)` in new/modified files, constructor property promotion, native types).
- Keep PHPStan level 6 clean with zero new baseline ignores; PHPUnit enforces `failOnRisky="true"` and `failOnWarning="true"`.
- Avoid N+1 queries on sermon/attachment listings: use eager-join helpers in `EventRepository::createWithRelationsQueryBuilder()` and `AttachmentMetadataRepository::createWithRelationsQueryBuilder()`, and `Doctrine\ORM\Tools\Pagination\Paginator(..., fetchJoinCollection: true)` for paginated joins.
- Functional tests extend `tests/Functional/DatabaseWebTestCase.php`, which initializes schema once, wipes tables + `var/test-media/` between tests, and provides `createUser()`, `createSeries()`, `createEvent()`, `createAttachmentType()`, `createAttachment()`, and `createBibleBook()`.
- Pure unit tests belong in `tests/Unit/` (or `tests/App/`) and must not require a database.
