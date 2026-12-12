# PROJECT_MAP.md

On-demand structural index for `members.wecmk.org`. Consult this file before grepping or listing directories to jump directly to the relevant file(s).

## Directory Overview

| Path | Purpose |
| --- | --- |
| `src/Controller/` | Web, API, OAuth, download, and EasyAdmin (`Admin/`) controllers |
| `src/Entity/` | Doctrine entities, value objects, interfaces, and `Traits/` |
| `src/Repository/` | Doctrine repositories (eager joins & pagination) |
| `src/Services/` | Domain services (`Attachment/`, `Books/`, `Event/`, `Filesystem/`, `Google/`, `User/`) |
| `src/EventListener/` | Doctrine lifecycle listeners & Symfony security subscriber |
| `src/Doctrine/Filter/` | Global SQL filter (`SoftDeleteFilter`) |
| `src/Message/`, `src/MessageHandler/` | Symfony Messenger messages & handlers |
| `src/DataProvider/` | Live YouTube service link aggregator |
| `src/Command/` | Symfony CLI commands (`app:*`) |
| `src/Form/` | Login form type (`UserLoginType`) |
| `src/DataFixtures/` | Dev/test seed fixtures (`dev`/`test` only; `UsersFixture.php` is gitignored) |
| `templates/` | Twig layouts, sermon views, login page, reusable UI components |
| `assets/` | AssetMapper JS/CSS (`app.js`, `bootstrap.js`, Stimulus `controllers/`, `styles/app.css`) |
| `config/` | Symfony packages, routes, services, encrypted secrets |
| `migrations/` | Doctrine schema migrations (`Version2021*`) |
| `tests/` | `Unit/` + `App/` (no DB), `Functional/` (MariaDB via `DatabaseWebTestCase`) |
| `scripts/` | Local Windows test runner (`run-tests.ps1`) |
| `server-setup/` | VPS setup, Nginx/PHP-FPM configs, atomic release script (`deploy-release.sh`) |

**Do not scan:** `vendor/`, `var/`, `.phpunit.cache/`, `composer.lock`, `symfony.lock`, `public/assets/`, `public/bundles/`, `assets/vendor/`, `.idea/`, `.env*.local`, `config/secrets/`.

## Routes & Endpoints

| Path | Method(s) | Route Name | Access | Handler |
| --- | --- | --- | --- | --- |
| `/` | GET | `sermons_home` | `PUBLIC_ACCESS` (landing) / `ROLE_USER` (sermons) | `src/Controller/SermonsController.php::index` (public info page when logged out; paginated list + `?q=` search, 16/page when logged in) |
| `/sermons` | GET | `sermons_redirect` | `ROLE_USER` | `config/routes.yaml` (permanent redirect -> `/`) |
| `/series/{uuid}` | GET | `sermons_list_by_series` | `ROLE_USER` | `src/Controller/SermonsController.php::searchField` |
| `/speaker/{value}` | GET | `sermons_list_by_speaker` | `ROLE_USER` | `src/Controller/SermonsController.php::searchSpeaker` |
| `/listofseries` | GET | `sermons_list_series` | `ROLE_USER` | `src/Controller/SermonsController.php::ListOfSeries` |
| `/attachment/{uuid}` | GET | `attachment_index` | `ROLE_USER` | `src/Controller/AttachmentController.php::index` (`?force-dl=true\|false`) |
| `/publicsermon/{id}/download` | GET | `public_sermon_download_v2` | `PUBLIC_ACCESS` | `src/Controller/PublicSermonsController.php::download` (accepts UUID or numeric ID) |
| `/api/you_tube_live_services` | GET | `app_api_youtube_live_services` | `PUBLIC_ACCESS` | `src/Controller/ApiController.php::index` (Hydra JSON for public site) |
| `/api/attachment_metadatas/{id}/binary` | PUT | `api_attachment_binary_put` | HTTP Basic (`IS_AUTHENTICATED_FULLY`) | `src/Controller/ApiFilesResumableRestController.php::resumableUploadContinue` (resumable `Content-Range` upload + hash check -> `308`/`201`/`400`) |
| `/api/loginlink` | GET | `api-login-link` | HTTP Basic (`IS_AUTHENTICATED_FULLY`) | `src/Controller/SecurityController.php::loginLink` (30-day login link JSON) |
| `/login` | GET, POST | `login` | `PUBLIC_ACCESS` | `src/Controller/SecurityController.php::login` |
| `/login_check` | GET | `login_check` | `main` login_link | `config/routes.yaml` |
| `/logout` | GET | `security_logout` | `main` logout | `config/routes.yaml` (redirects -> `sermons_home`) |
| `/connect/google` | GET | `connect_google_start` | `ROLE_ADMIN \| ROLE_API` | `src/Controller/GoogleController.php::connect` |
| `/connect/google/check` | GET | `connect_google_check` | `ROLE_ADMIN \| ROLE_API` | `src/Controller/GoogleController.php::connectCheck` |
| `/youtube/{id}` | GET | `youtube` | `ROLE_ADMIN \| ROLE_API` | `src/Controller/GoogleController.php::youTube` (`{id}` is `Event.shortId`) |
| `/admin` | GET | `some_route_name` | `ROLE_ADMIN` | `src/Controller/Admin/DashboardController.php` + CRUDs: `EventCrudController`, `SeriesCrudController`, `UserCrudController` |

*External redirect helpers in `config/routes.yaml`: `wecmk_public_home` (`https://www.wecmk.org/`) and `members_area_home` (`https://www.wecmk.org/members`).*

## Domain Entities & Value Objects (`src/Entity/`)

| Class | DB Entity? | Key Fields / Relations | Behaviors & Notes |
| --- | --- | --- | --- |
| `Event` | Yes | `id`, `shortId` (unique), `date`, `apm`, `reading`, `secondReading`, `title`, `speaker`, `youTubeLink`, `corrupt`, `isPublic`, `tags`, `legacyId`, `publicComments`, `privateComments`; `1:N` `attachmentMetadata` (`orphanRemoval`), `M:N` `series` | `SoftDeletableInterface`, `CanBeDownloaded`, `SoftDeletableTrait`, `TimestampableTrait`; builds sanitized download filenames (`getFilename()`, `filename()`) |
| `Series` | Yes | `id`, `uuid` (unique), `name`, `description`, `Author`, `startDate`, `endDate`, `complete`, `isPublic`; `M:N` `events` | `SoftDeletableInterface`, `SoftDeletableTrait`, `TimestampableTrait`, `getPrettyName()` |
| `AttachmentMetadata` | Yes | `id`, `uuid` (unique), `mimeType`, `extension`, `contentLength`, `complete`, `hash`, `hashAlgo` (`sha512`), `isPublic`; `N:1` `event`, `N:1` `type` | `TimestampableTrait`; `isDownloadable()` gates public/member downloads |
| `AttachmentMetadataType` | Yes | `id`, `type`, `name`, `description`, `canBePublic` | Controls whether attachments of this type may ever be public |
| `User` | Yes | `id`, `username` (unique), `roles` (JSON), `password`, `email`, transient `plainPassword` | Always includes `ROLE_USER`; hashed via `UserCrudController` or `UserService` |
| `Variables` | Yes | `id`, `name` (indexed), `value` | Key-value store used by `GoogleCredentials` for OAuth tokens & expiry |
| `BibleBooks` | Yes | `id`, `book`, `sort` | Used to split Bible-book series vs topical series on `/listofseries` |
| `YouTubeLiveServices` | No (DTO) | `id`, `nextWeekAm`, `nextWeekPm`, `lastWeekAm`, `lastWeekPm` | Populated by `YouTubeLiveServicesProvider` |
| `UploadedContent` / `UploadedContentRange` | No (VOs) | `Content-Range` parser (`bytes start-end/total`) + raw chunk payload | Used by `ApiFilesResumableRestController` & `FilesystemService` |

## Services, Repositories & DataProviders

| File | Responsibility |
| --- | --- |
| `src/Services/Attachment/AttachmentDownloadService.php` | Shared download/stream response builder for `AttachmentController` & `PublicSermonsController` |
| `src/Services/Attachment/AttachmentService.php` | Deletes `AttachmentMetadata` entity (triggers disk removal listener) |
| `src/Services/Attachment/AttachmentTypeService.php` | Creates/finds `AttachmentMetadataType` records |
| `src/Services/Filesystem/FilesystemService.php` | Manages resumable chunk writes, hash validation, completion flag, and `BinaryFileResponse` creation |
| `src/Services/Filesystem/WecFilesystem.php` | Extends Symfony `Filesystem`; scopes all paths to `$filesystemBasePath` with path-traversal guards |
| `src/Services/Event/EventSearchService.php` + `DbEventSearchService.php` | Search interface & Doctrine implementation (paginated search, list all, by series/UUID/speaker) |
| `src/Services/Event/EventService.php` | Basic CRUD helpers for `Event` |
| `src/Services/Event/PublicSermonsService.php` | Lists `Event` rows with `isPublic = true` |
| `src/Services/Books/BooksService.php` | Returns ordered list of Bible book names |
| `src/Services/Google/GoogleCredentials.php` | Reads/writes Google OAuth access token, refresh token, and expiry in `Variables` table |
| `src/Services/Google/YouTubeVideoMetadataService.php` | OAuth token refresh, YouTube URL video-ID parsing (`/live/`, `youtube.com?v=`, `youtu.be/`), and video title/privacy updates |
| `src/Services/User/UserService.php` | User lookup, creation with password hashing, and role promotion |
| `src/DataProvider/YouTubeLiveServicesProvider.php` | Computes last Sunday & today/next Sunday AM/PM YouTube links for `/api/you_tube_live_services` |
| `src/Repository/EventRepository.php` | Eager-joined paginated search/list, `servicesByDate()`, `findAllPublicEvents()`, `findBySeries()`, `findBySpeaker()` |
| `src/Repository/AttachmentMetadataRepository.php` | `findOneWithRelationsByUuid()` / `ById()` with eager `event` + `type` joins |
| `src/Repository/SeriesRepository.php` | `findByIsPublic()`, `findAllByQuery()` |
| `src/Repository/VariablesRepository.php` | `findByName()`, `setByName()` (latest row by `id DESC`), `flush()` |
| `src/Repository/{AttachmentMetadataType,BibleBooks,User}Repository.php` | Standard `ServiceEntityRepository` subclasses |

## Listeners, Filters & Messenger

| File | Hook / Trigger | Effect |
| --- | --- | --- |
| `src/Doctrine/Filter/SoftDeleteFilter.php` | Enabled globally (`config/packages/doctrine.yaml`) | Appends `deleted_at IS NULL` for `SoftDeletableInterface` entities |
| `src/EventListener/SoftDeleteListener.php` | Doctrine `onFlush` | Converts scheduled deletions of `SoftDeletableInterface` into `deletedAt` updates |
| `src/EventListener/UpdateShortIdEventListener.php` | Doctrine `onFlush` (priority 500) & `postFlush` | Assigns sequential `Event.shortId >= 4000` under MySQL `GET_LOCK` + `FOR UPDATE` |
| `src/EventListener/EventUpdateYouTubeNotifier.php` | Entity `postUpdate` (`Event`) & Doctrine `postFlush` | Dispatches `UpdateYouTubeVideoMessage($eventId)` after flush for post-Apr-2021 events with YouTube links |
| `src/Message/UpdateYouTubeVideoMessage.php` + `src/MessageHandler/UpdateYouTubeVideoMessageHandler.php` | Messenger (`sync` transport in `config/packages/messenger.yaml`) | Reloads `Event` and calls `YouTubeVideoMetadataService::updateVideo()` |
| `src/EventListener/AttachmentMetadataDeletedNotifier.php` | Entity `preRemove` (`AttachmentMetadata`) | Deletes physical file `<uuid>` via `WecFilesystem::remove()` |
| `src/EventListener/UserLoginEvent.php` | `LoginSuccessEvent` (`main` firewall) | For `ROLE_ADMIN`/`ROLE_API`, refreshes Google OAuth token or redirects to `/connect/google` |

## CLI Commands (`src/Command/`)

| Command | File | Notes |
| --- | --- | --- |
| `app:renewoauth2` | `RenewOAuth2Command.php` | Proactively refreshes Google OAuth2 token (prod cron every 30 min) |
| `app:datestampseries` | `DatestampSeriesCommand.php` | Backfills `Series` `startDate`, `endDate`, `complete`, and `Author` from linked events |
| `app:user <user> promote --add-role=ROLE_...` | `UserCommand.php` | Promotes an existing user to a role via `UserService` |
| `app:pullyoutubetitlescommand` | `PullyoutubetitlesCommand.php` | Pulls titles/captions from YouTube API onto events |
| `app:init` | `InitCommand.php` | **Dev/test only**; seeds Bible books, series, and optional local `UsersFixture` |

## Templates & Frontend Assets

- **Layouts:** `templates/base-core.html.twig` -> `templates/base.html.twig`; 404 override in `templates/bundles/TwigBundle/Exception/error404.html.twig`.
- **Views:** `templates/sermons/index.html.twig`, `templates/sermons/list_of_series.html.twig`, `templates/security/login.html.twig`.
- **Components:** `templates/components/{button-item,button-item-conditional-show,menu-item}.html.twig`.
- **Assets (AssetMapper + ImportMap):** `importmap.php` defines `app` (`assets/app.js`), Stimulus, Turbo, Bootstrap 5.3.7, Popper; CSS in `assets/styles/app.css`.

## Test Suite (`tests/`)

- **Unit (`--testsuite unit`, no DB):**
  - `tests/App/Entity/UploadedContentRangeTest.php`
  - `tests/Unit/Controller/GoogleControllerOAuthTest.php`
  - `tests/Unit/Entity/{AttachmentMetadataTest,EventTest,SeriesTest}.php`
  - `tests/Unit/EventListener/EventUpdateYouTubeNotifierTest.php`
  - `tests/Unit/Services/{WecFilesystemTest,YouTubeVideoMetadataServiceTest}.php`
- **Functional (`--testsuite functional`, MariaDB required):**
  - Base class: `tests/Functional/DatabaseWebTestCase.php`
  - Controllers: `tests/Functional/Controller/AdminDashboardTest.php`, `tests/Functional/Controller/{Api,ApiFilesResumableRest,Attachment,PublicSermons,Security,Sermons}ControllerTest.php`
  - Doctrine & CLI: `tests/Functional/Doctrine/LifecycleAndSoftDeleteTest.php`, `tests/Functional/Command/ConsoleCommandsTest.php`

## Config, CI & Deployment Key Files

- `config/services.yaml` — parameter bindings (`$filesystemBasePath`, Google OAuth env vars, mail addresses), `dev`/`test` fixture registration.
- `config/services_test.yaml` — overrides `WecFilesystem.$filesystemBasePath` to `var/test-media/`.
- `config/packages/{security,doctrine,messenger,knpu_oauth2_client,nelmio_cors,asset_mapper}.yaml` — core runtime config.
- `.github/workflows/ci.yml` — PHP 8.4 + MariaDB 10.11 lint, PHPStan, PHPUnit pipeline.
- `.github/workflows/deploy.yml` + `server-setup/deploy-release.sh` — runs CI, compiles prod AssetMapper, rsyncs to `/data/web/members.wecmk.org/releases/<sha>`, runs migrations, atomically symlinks `project`.
