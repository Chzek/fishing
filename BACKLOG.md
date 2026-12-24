# Application Backlog & Modernization Roadmap

This backlog tracks technical debt resolution, architecture refactoring, and feature initiatives for the **Fishing Logbook** application, continuously audited and prioritized by our specialized agent team (`laravel-architect`, `livewire-architect`, `query-profiler-optimizer`, `nas-sync-architect`, `phpunit-test-architect`, `playwright-e2e-tester`, `seasoned-angler-advisor`, `ui-ux-auditor`).

---

## 🎯 Active Priority Roadmap (Ranked by Impact & Value)

### 🏆 Priority 1 (P1): Navigation Ergonomics, UI Polish, Security & Authentication

_All Priority 1 initiatives and Security/Operations Waves 1–3 are completed. See Completed Milestones #65–#67 and #75–#78 below._

---

### 🚀 Priority 2 (P2): Tactical Intelligence, UI/UX & Spatial Visualizations

_Completed P2 initiatives: Interactive JavaScript Telemetry Visualizations (#68), Lake Show Query Consolidation, `AnglerTelemetryService`, Action Class Standardization (`UpdateCatchRecordAction`, `CreateLakeAction`, `UpdateLakeAction`), Catch Directory Weather Hydration Optimization (#71), Wave 3 Query/Index Optimization (#78), Map Explorer Context Menu: 1-Click "Create Lake" & "Quick Catch" Pinning (#83), Fullscreen Catch & Expedition Media Lightbox / Multi-Photo Carousel (`<x-media-lightbox />`) (#86), and Secondary Views & Entity Forms Dark Mode Completion (#87)._

#### 1. Lake & Expedition Dossier Spatial Map Rebalancing (2-Column Taller Aspect Layout)
- **Agents**: `ui-ux-auditor`, `seasoned-angler-advisor`
- **Impact**: **Medium** (Dossier Layout & Cartographic Usability)
- **Description**:
  - Restructure map presentation on `/lake/{id}` and `/expedition/{id}` from narrow, full-width strips (420px) to a responsive 2-column grid layout (e.g. 2/3 map canvas + 1/3 companion telemetry/trophy card stack).
  - Increase map height to 520px–600px for expanded bathymetric and track visibility without excessive page scrolling.

#### 2. Lake Directory Species Biodiversity Columns, Filtering & Map Popovers
- **Agents**: `laravel-architect`, `ui-ux-auditor`
- **Impact**: **Medium** (Fishery Intelligence & Search)
- **Description**:
  - Add a `Species Present` aggregate column to the Lake Directory (`/lake`) displaying species avatar chips for verified catches logged in each waterbody.
  - Integrate a "Filter by Species" dropdown in `GenericDataTable` for lakes.
  - Enhance Map Explorer push-pin popovers with species avatar badges to quickly identify target fisheries on the water.

#### 3. FMZ Fishing Regulations Warning & Slot Limit Compliance Alerts
- **Agents**: `seasoned-angler-advisor`, `laravel-architect`
- **Impact**: **High** (Legal & Conservation Compliance)
- **Description**: Connect existing `FishingRule` and `FishingZone` relations to the Quick Catch Modal and Lake Dossier to provide real-time slot limit compliance warnings (e.g., Ontario FMZ 2 / FMZ 4 Walleye slot: *None between 16.1" and 22.0"*) and season open/close indicators during catch logging.

#### 4. Outdoor Boat Usability & Responsive Table-to-Card Stack
- **Agents**: `ui-ux-auditor`, `livewire-architect`, `seasoned-angler-advisor`
- **Impact**: **Medium-High** (Mobile & Boat Cockpit Usability)
- **Description**: Optimize user experience for open-water boat navigation under direct sunlight and high glare:
  * **Mobile Card Stack**: Automatically collapse dense data tables into vertical card feeds on viewports `< 640px` to eliminate horizontal panning on mobile devices.
  * **44px Tap Target Enforcement**: Audit and expand touch boundaries on all mobile filter pills, table sorting chevrons, and pagination buttons.
  * **WCAG AAA Sunlight Contrast**: Elevate secondary text contrast ratios to $\ge 7:1$ to prevent washout on polarized mobile screens.

#### 5. Fish Species Illustration Asset Pipeline: Alpha Transparency & WebP/PNG Conversion
- **Agents**: `ui-ux-auditor`, `laravel-architect`
- **Impact**: **Medium** (Visual Polish & Dark Mode Aesthetic)
- **Description**: Upgrade the fish species and lure asset library with true alpha transparency:
  * **Background Removal**: Strip solid white JPEG backgrounds from all 18+ species side-profile illustrations (`public/images/fish/`) and avatar thumbnails (`public/images/fish/avatars/`).
  * **Modern Alpha Format**: Convert assets to transparent `.webp` / `.png` with lossless compression, updated in `FishBreed` model fallback resolution.
  * **Subtle Dark Mode Glow / Drop Shadow**: Apply subtle ambient illumination filters so dark-scaled species (e.g., Largemouth Bass, Walleye) remain distinctly visible against dark slate backgrounds.

---

### 🛠️ Priority 3 (P3): Gamification, AI Intelligence, Architecture, Synology NAS & DevOps

_Completed P3 initiatives: PHP 8.3.37 Runtime Alignment & Zero-SSH Pull Deployment (#74), and NAS Database Queue Worker & Automated `schedule:work` Nightly Backups (#77)._

#### 1. In-Browser Cabin Journal Page Upload & Live AI Transcription UI (`/journal/create`)
- **Agents**: `laravel-architect`, `ui-ux-auditor`
- **Impact**: **Medium** (Post-2026 Trip Archive Workflow)
- **Description**:
  - Extend the completed 264-page historical Cabin Journal pipeline (`JournalTranscriptionService`) with an authenticated browser upload workflow for photographing and transcribing new physical cabin journal pages at the end of future trips.

#### 2. Low-Bandwidth Chunked NAS Outbox Push & Scheduled Sync Health Webhook
- **Agents**: `nas-sync-architect`
- **Impact**: **Medium** (Remote Data Integrity)
- **Description**: Add chunked outbox streaming (50 records per payload) for low-bandwidth cellular / boat satellite connections, and add a scheduled health monitor triggering notifications if NAS sync is unreachable or failing for >24 hours.

#### 3. Automated Backup Verification & Restore Drill Command (`backup:verify`)
- **Agents**: `laravel-architect`
- **Impact**: **Low-Medium** (Disaster Recovery Verification)
- **Description**: Create an `artisan backup:verify` command that unzips recent Spatie backup archives in a temporary staging environment to verify SQL dump validity and image asset completeness.

#### 4. Controller & Sync Service Deduplication Refactoring
- **Agents**: `laravel-architect`, `nas-sync-architect`
- **Impact**: **Medium** (Maintainability & Single Source of Truth)
- **Description**:
  - Extract shared upsert and `modelMap` logic duplicated between [`SyncApiController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Api/v1/SyncApiController.php) and [`NasSyncService.php`](file:///home/gmroczek/git/fishing/app/Services/NasSyncService.php).
  - Move aggregation queries in `AnglerStatsController` into `AnglerTelemetryService`, route `LureController` through `CreateLureVariantAction`, and replace the hardcoded 20-species benchmark map in [`FishController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/FishController.php) with database-backed `FishBreed` attributes.

#### 5. Frontend Asset Scoping & PWA Vite Precache Optimization
- **Agents**: `ui-ux-auditor`, `livewire-architect`
- **Impact**: **Low-Medium** (Page Load Speed & Offline Resilience)
- **Description**:
  - Page-scope `leaflet.js` and `leaflet.css` out of global [`layouts/app.blade.php`](file:///home/gmroczek/git/fishing/resources/views/layouts/app.blade.php) into map-enabled views (`@push('scripts')` / `@push('styles')`) so non-map pages avoid render-blocking Leaflet downloads.
  - Add Vite `/build/assets/*` bundle precaching to [`public/sw.js`](file:///home/gmroczek/git/fishing/public/sw.js) for true cold-boot offline rendering.

#### 6. NAS Container Hardening & Sync Matrix Query Batching
- **Agents**: `laravel-architect`, `nas-sync-architect`, `query-profiler-optimizer`
- **Impact**: **Low-Medium** (Defense-in-Depth & Production Efficiency)
- **Description**:
  - ~~Move `laravel/telescope` from `require` to `require-dev`~~ *(Completed in #81 — DB-1)*.
  - Narrow `fishinglog_web` volume mounts in [`synology-nas-deploy/docker-compose.yml`](file:///home/gmroczek/git/fishing/synology-nas-deploy/docker-compose.yml) to read-only `public/` and `storage/app/public/` paths.
  - Batch `NasSyncService::getDetailedModelMatrix()` (currently 85 queries across 17 models) into grouped conditional-sum queries.

---

### ⏳ Deferred / Future Epics (Postponed for Future Consideration)

#### 1. Trophy Catch Brag Card Generator & Chartplotter GPX/CSV Export *(Deferred from P2.2)*
- **Agents**: `ui-ux-auditor`, `laravel-architect`
- **Impact**: **Medium-High** (Social Sharing & Marine Navigation Integration)
- **Description**: Generate a downloadable high-resolution branded brag card (catch length/weight, lake, lure, solunar rating, photo) for social sharing, and implement 1-click GPX/CSV waypoint export formatted specifically for Garmin, Humminbird, and Lowrance chartplotters.

#### 2. Humminbird Helix AutoChart Live & Custom Sonar Bathymetry Ingestion *(Deferred Multi-Sprint GIS Epic)*
- **Agents**: `seasoned-angler-advisor`, `laravel-architect`, `ui-ux-auditor`
- **Impact**: **High** (Custom Fishery Intelligence & Depth Mapping)
- **Description**: Build an ingestion pipeline for personal Humminbird Helix AutoChart Live sonar data (`acdata` folder / AutoChart Zero Line SD card, AutoChart PC exports, CSV/XYZ soundings, and GeoJSON contour vectors):
  * **File Ingestion & Parsing**: Support uploading AutoChart exports (XYZ soundings `[Lat, Lng, Depth, Hardness]`, `.acd` track logs, and shapefile/GeoJSON contour layers).
  * **Lake Association & Storage**: Link imported contour maps and depth points directly to specific `Lake` records in the database.
  * **Interactive Map Layer**: Render private, high-definition (1-foot / 3-foot) bathymetric contours on both the **Map Explorer** (`/map/explorer`) and **Lake Dossier** (`/lake/{id}`) with custom color ramping, depth labels in feet, and bottom hardness / weedline overlays.
  * **Offline Support**: Integrate custom lake contours into the Offline Region Downloader (`/map/offline`) for 100% offline navigation out on the water.

#### 3. UUID Primary/Foreign Key `ascii_bin` Collation Optimization *(DB-9 — Deferred Until 10k+ Catches)*
- **Agents**: `query-profiler-optimizer`, `laravel-architect`
- **Impact**: **Low** (Index Footprint & Multi-Table Join CPU at Large Scale)
- **Description**: Convert `char(36)` UUID PK/FK columns from `utf8mb4_unicode_ci` (144 bytes/UUID in indexes) to `ascii_bin` (36 bytes/UUID) along with a custom Blueprint macro so future Laravel `foreignUuid()` migrations match the collation without triggering MySQL Error 3780. Deferred while total domain tables remain `< 5 MB`.

---

## 📦 Laravel & Livewire Ecosystem Package Evaluation

| Package | Category | Primary Benefit | Recommended Priority |
| :--- | :--- | :--- | :--- |
| [`spatie/laravel-backup`](https://github.com/spatie/laravel-backup) | DB Safety / DevOps | Automated, scheduled timestamped database and media directory backups to `storage/app/backups/` & NAS. | **Completed** |
| [`blade-ui-kit/blade-lucide-icons`](https://github.com/blade-ui-kit/blade-lucide-icons) | Blade / UI | Server-rendered Lucide icons (`<x-lucide-fish />`) eliminating JS DOM injection delays & SVG duplication. | **Completed** |
| [`larastan/larastan`](https://github.com/larastan/larastan) *(dev)* | Static Analysis | Strict level typing, Eloquent relationship validation, and null safety checks across all 17 models & services. | **Completed** |
| [`matanyadaev/laravel-eloquent-spatial`](https://github.com/matanyadaev/laravel-eloquent-spatial) | GIS / Mapping | Native MySQL 8 spatial geometry (`Point`, `Polygon`) with spherical distance scopes (`whereDistanceSphere`) for sub-millisecond waypoint & nearby radius lookups. | **Completed** |
| [`livewire/livewire`](https://livewire.laravel.com/) | Livewire 4 | Reactive full-stack components, URL history state synchronization, and computed DTO caching. | **Completed** |
| [`chart.js`](https://www.chartjs.org/) | Frontend / Charts | Hardware-accelerated, lightweight HTML5 canvas telemetry charts (Barometer vs Strike, Species Donuts, Radar). | **Completed** |
| [`laravel/boost`](https://github.com/laravel/boost) *(dev)* | AI Tooling / MCP | Embedded MCP server and AI guidelines/skills for Antigravity-assisted development. | **Completed** |

---

## 🏆 Completed Milestones (Merged into `master`)

<details>
<summary><strong>View Earlier Completed Milestones (#1–#64)</strong></summary>

1. **Admin Overview Notifications & Activity Alerts Hub (P1.1)**:
   - Upgraded `/admin` notifications into a polymorphic, multi-source **Notifications & Activity Alerts Hub** displaying both user registration alerts and angling trophy milestones with live badge counters.
   - Built client-side Alpine.js filtering tabs (`All`, `Milestones`, `Registrations`), contextual icons/badges (All-Time Record, Lake Record, Personal Best, User Registration), and direct deep-action links (`View Catch →`, `Pair Profile →`).
   - Implemented individual single notification dismissal (`POST /admin/notifications/{id}/mark-read`) alongside bulk dismissal (`POST /admin/notifications/mark-all-read`).
   - Verified with dedicated feature tests in [`AdminNotificationsHubTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/AdminNotificationsHubTest.php).
2. **Logbook-Wide All-Time & Lake Record Milestone Detection (P1.2)**:
   - Upgraded [`Record::checkTrophyMilestone()`](file:///home/gmroczek/git/fishing/app/Models/Record.php) with a 4-tier milestone detection hierarchy:
     1. `all_time_record`: All-Time Logbook Record across all anglers and waterbodies.
     2. `lake_record`: Waterbody-specific record for that fish breed.
     3. `species_pb`: Individual Angler Personal Best.
     4. `first_species_catch`: First logged specimen of a species.
   - Enhanced [`TrophyCatchLogged.php`](file:///home/gmroczek/git/fishing/app/Notifications/TrophyCatchLogged.php) to render tailored notification copy for catching anglers vs system administrators.
   - Extended [`CheckTrophyMilestoneListener.php`](file:///home/gmroczek/git/fishing/app/Listeners/CheckTrophyMilestoneListener.php) to dispatch trophy milestone notifications to catching anglers and all active Admin users.
   - Fully covered with feature tests in [`TrophyNotificationTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/TrophyNotificationTest.php).
3. **Application Timezone Parity & Quick Catch Date Drift Fix (`America/Detroit`) (P1.3)**:
   - Configured `config('app.timezone')` and `APP_TIMEZONE` in `.env` and `.env.example` to `America/Detroit` (Eastern Time).
   - Eliminated late evening catch date drift where catches logged after 8:00 PM EDT in Michigan/Ontario rolled over into UTC tomorrow.
   - Standardized `QuickCatchModal.php` default mount date to `now()->format('Y-m-d')`.
   - Verified with unit tests in [`TimezoneTest.php`](file:///home/gmroczek/git/fishing/tests/Unit/TimezoneTest.php).
4. **Full Codebase Exception Catching & Logging Audit**:
   - Audited and hardened exception handling across `AdminBackupController`, `AdminInviteController`, `AdminQuickAddController`, `AdminController`, `LivewireConsoleComponent`, `NasSyncApiPushController`, `NasSyncApiPullController`, `NasSyncApiMediaVerifyController`, `NasSyncApiMediaDownloadController`, `NasSyncApiMediaChunkController`, and `OfflineCatchSyncApiController`.
   - Added structured contextual logging (`Log::error()`, `Log::warning()`) and `report($e)` integration without breaking end-user response flows.
5. **Multi-Day Solunar Forecast & Astronomical Trip Planner (P1.1 prior)**:
   - Extended [`SolunarService.php`](file:///home/gmroczek/git/fishing/app/Services/SolunarService.php) with multi-day predictive window engine (`getMultiDayForecast`) computing 1–5 star ratings, peak trip feeding days, moon illumination/phases, and major/minor windows for 1 to 14 days.
   - Upgraded `@livewire('widgets.solunar-forecast')` with a compact, single-line horizontal trip outlook strip and reactive day switching across Expedition Dossiers (`/expedition/{id}`) and Lake Dossiers (`/lake/{id}`).
   - Covered with dedicated unit & feature tests in [`SolunarMultiDayForecastTest.php`](file:///home/gmroczek/git/fishing/tests/Unit/SolunarMultiDayForecastTest.php) and [`ExpeditionSolunarPlannerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/ExpeditionSolunarPlannerTest.php).
6. **Barometric Pressure Velocity & Tactical Weather Trigger Badges (P1.2)**:
   - Extended [`WeatherTelemetryService.php`](file:///home/gmroczek/git/fishing/app/Services/WeatherTelemetryService.php) and [`LakeDailyWeather.php`](file:///home/gmroczek/git/fishing/app/Models/LakeDailyWeather.php) with 3-hour pressure velocity calculation ($\Delta P = P_{\text{hour}} - P_{\text{hour}-3}$) and 5-category tactical feeding classifications (Rapid Drop, Falling, Stable, Rising, Rapid Rise).
   - Created `<x-tacticalPressureBadge />` and upgraded `<x-barometerTrend />` with outdoor-tested badges, target depths, and lure/presentation recommendations across Catch Records (`/record/{id}`), Lake Dossiers (`/lake/{id}`), and Expedition recaps.
   - Tested with dedicated unit tests in [`BarometricPressureVelocityTest.php`](file:///home/gmroczek/git/fishing/tests/Unit/BarometricPressureVelocityTest.php).
7. **AI Governance & Durable Codebase Conventions Bootstrap (`.ai/rules/`)**:
   - Established permanent, path-scoped rule registry in [`.ai/rules/index.md`](file:///home/gmroczek/git/fishing/.ai/rules/index.md) and area rule files for Models, Actions & Services, Controllers & Form Requests, Livewire 3 & Frontend, Testing with Sail, and remote Synology NAS Synchronization.
   - Fully aligned with Antigravity's on-demand skills architecture in `.agents/skills/` and global project safety rules in `.agents/AGENTS.md`.
8. **Native MySQL 8 Spatial Engine & Eloquent Geometry Integration (`matanyadaev/laravel-eloquent-spatial`)**:
   - Integrated `matanyadaev/laravel-eloquent-spatial:^4.8` with native MySQL 8 `POINT` geometries (SRID 4326 WGS 84) on `lakes` and `records` tables.
   - Added `HasSpatial` trait and `'location' => Point::class` casting across [`Lake.php`](file:///home/gmroczek/git/fishing/app/Models/Lake.php) and [`Record.php`](file:///home/gmroczek/git/fishing/app/Models/Record.php).
   - Wired bidirectional automatic lifecycle synchronization between traditional `latitude`/`longitude` floats and spatial `Point` objects for 100% backward compatibility with existing web forms, APIs, and two-way Synology NAS synchronization.
   - Refactored `Lake::nearby()` to execute native spherical distance queries (`whereDistanceSphere`, `withDistanceSphere`, `orderByDistanceSphere`), eliminating legacy CPU-bound Haversine trigonometry.
   - Verified with dedicated feature tests ([`SpatialModelTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/SpatialModelTest.php) and [`OfflineMapTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/OfflineMapTest.php)).
9. **Personal Best & Brag Board Trophy Cards Grayscale Watermark Graphics**:
   - Engineered scalable, vector Blade components ([`watermarkTapeMeasure.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/watermarkTapeMeasure.blade.php), [`watermarkDialScale.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/watermarkDialScale.blade.php), [`watermarkTopRod.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/watermarkTopRod.blade.php), [`watermarkLure.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/watermarkLure.blade.php), and [`watermarkPouringCan.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/watermarkPouringCan.blade.php)).
   - Features diagonal tape ribbons, vintage platform scale dials, deep-flex rod blanks with fly reels, tacklebox lure category watermarks (crankbait, spinnerbait, spoon, jig), and a clean minimalist pouring beer can homage ("BLUE") for empty bait states.
   - Seamlessly integrated across Personal Best cards on Lake Show, Expedition Show, Angler Profile, and User Profile views.
   - Covered with full Blade component test assertions in [`BladeComponentsTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/BladeComponentsTest.php).
10. **AI Development Infrastructure & Agent Skills Integration (`laravel/boost`)**:
   - Installed `laravel/boost:^2.8` and `laravel/mcp` as development dependencies within Laravel Sail.
   - Configured [`boost.json`](file:///home/gmroczek/git/fishing/boost.json) and [`AGENTS.md`](file:///home/gmroczek/git/fishing/AGENTS.md) scoped specifically for **Antigravity**.
   - Integrated and synced upstream standard agent skills into [`.agents/skills/`](file:///home/gmroczek/git/fishing/.agents/skills) (`infer-conventions`, `laravel-best-practices`, `testing-best-practices`, `tailwindcss-development`, `pulse-development`, `deploying-to-cloud`).
   - Wired automated post-update synchronization hook (`"@php artisan boost:update --ansi"`) into [`composer.json`](file:///home/gmroczek/git/fishing/composer.json).
11. **NAS Sync Multi-Chunk Media Streaming & SHA-256 Deduplication (`MediaSyncManager`)**:
   - Engineered dedicated [`MediaSyncManager`](file:///home/gmroczek/git/fishing/app/Services/MediaSyncManager.php) service for high-performance two-tier synchronization between local instances and the Synology NAS server.
   - Replaced bloated in-memory base64 encoding with 1 MB binary chunk slicing (`/api/v1/sync/media/chunk`) and streaming downloads (`/api/v1/sync/media/download`), reducing peak PHP memory consumption by >75% and eliminating +33% base64 network overhead.
   - Integrated SHA-256 checksum verification and pre-upload hash comparison (`/api/v1/sync/media/verify`) for zero-overhead deduplication.
   - Maintained full backward compatibility with legacy `_base64` payloads from older sync clients.
   - Fully tested with comprehensive feature tests in [`NasMediaChunkSyncTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/NasMediaChunkSyncTest.php), [`NasSyncServiceTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/NasSyncServiceTest.php), and [`NasSyncApiTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/NasSyncApiTest.php).
12. **Species Tactical Angler Intelligence Hub & Trophy Records Hall of Fame (`/fish/{id}`)**:
   - Transformed species dossier (`/fish/{id}`) into an Angler Intelligence Hub with unified dark hero styling (`bg-slate-900 border-slate-800`) and a 4-column KPI telemetry metrics row (Total Logged, Record Length, Record Weight, C&R Conservation rate).
   - Added Ontario Master Angler Benchmark bar, All-Time Length & Weight Champion spotlight cards, and Top 5 All-Time specimens ranking strip.
   - Built 4-Quadrant Tactical Matrix: Productive Tackle & Lures (categories, top models with PB, colorways), Waterbody Hotspot Rankings, Seasonal & Weather Triggers (water temp ranges, monthly catch curves, sky conditions), and Species Master Angler & C&R Ethics.
   - Integrated Waterbody Directory Table and direct link to pre-filtered Catch Logbook Directory (`/record/directory?species={id}`).
   - Covered with PHPUnit Feature tests ([`FishBreedControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/FishBreedControllerTest.php)) and Playwright E2E browser tests ([`species-dossier.spec.js`](file:///home/gmroczek/git/fishing/tests/e2e/species-dossier.spec.js)).
13. **Interactive Tacklebox Category Trays & Color Variant Grid (`@livewire('tacklebox.lure-catalog')`)**:
   - Built full-featured Telemetry & Depth-Tier Workstation Livewire 3 component in [`app/Livewire/Tacklebox/LureCatalog.php`](file:///home/gmroczek/git/fishing/app/Livewire/Tacklebox/LureCatalog.php) and [`resources/views/livewire/tacklebox/lure-catalog.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/tacklebox/lure-catalog.blade.php).
   - Features real-time multi-dimensional search & filtering (debounced query, category pills, brand selector, depth-zone pills: Surface 0ft, Shallow 1–5ft, Mid 6–10ft, Deep 10–20ft, Deep 20ft+).
   - Expandable Category Drawer Trays and Lure Model Cards with technical specs (Length, Weight, Depth range), Catch Efficiency Bars (verified catches & PB badges), and interactive Colorway Variant Grid powered by an intelligent tactical colorway swatch resolver on [`Lure.php`](file:///home/gmroczek/git/fishing/app/Models/Lure.php) (handling Coppertreuse, Twilight, Mud Minnow, Craw, Perch, etc.).
   - Integrated 1-Click "+ Log Catch" buttons on every variant firing `open-quick-catch` with pre-filled `lure_id` into the Global Quick Catch Modal.
   - Built inline "+ Add Colorway Variant" modal with comma-separated batch color creation via [`CreateLureVariantAction.php`](file:///home/gmroczek/git/fishing/app/Actions/Lures/CreateLureVariantAction.php), with automated brand prefix normalization to prevent duplicate brand entries in the `name` column.
   - Covered with PHPUnit Unit & Feature tests ([`LureTest.php`](file:///home/gmroczek/git/fishing/tests/Unit/LureTest.php), [`LureCatalogLivewireTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/LureCatalogLivewireTest.php)) and Playwright E2E browser tests ([`tacklebox.spec.js`](file:///home/gmroczek/git/fishing/tests/e2e/tacklebox.spec.js)).
14. **Global Quick Catch Slide-Over Drawer Modal (`@livewire('modals.quick-catch-modal')`)**:
    - Created reactive Livewire 3 slide-over modal drawer mounted globally in [`resources/views/layouts/app.blade.php`](file:///home/gmroczek/git/fishing/resources/views/layouts/app.blade.php) with dark frosted backdrop and Option C Telemetry v2 styling.
    - Connected 1-tap catch logging triggers across Desktop Sidebar, Mobile Sticky Header, Floating Navigation Bar (+), Map Explorer Lake Drawer, and Expedition Trip Dossier via `$dispatch('open-quick-catch', { lake_id, expedition_id, ... })` and global keyboard shortcut (`Alt + C` or `Q`).
    - Built with lazy-loaded dropdown options, device geolocation GPS acquisition, tacklebox lure selector integration, and instant trophy personal best celebration notifications.
    - Dispatches reactive `catch-saved`, `refresh-records`, and `refresh-map` events to parent pages upon logging.
    - Covered with PHPUnit tests ([`QuickCatchModalLivewireTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/QuickCatchModalLivewireTest.php)) and Playwright E2E browser tests ([`quick-catch-modal.spec.js`](file:///home/gmroczek/git/fishing/tests/e2e/quick-catch-modal.spec.js)).
15. **Static Analysis & Strict Typing Auditing (`larastan/larastan`)**:
    - Configured `larastan/larastan:^3.0` (PHPStan 2.x Level 5) in [`phpstan.neon`](file:///home/gmroczek/git/fishing/phpstan.neon) scanning `app/` and `routes/`.
    - Hardened all 13 Eloquent models with complete `@property` / `@property-read` docblocks and explicit relationship return types (`: BelongsTo`, `: HasMany`, `: HasManyThrough`, `: HasOne`, `: MorphMany`).
    - Hardened [`HasUuidAndSyncTracking`](file:///home/gmroczek/git/fishing/app/Traits/HasUuidAndSyncTracking.php) with `setAttribute()` to eliminate dynamic property mutations across all models.
    - Replaced all non-config `env()` calls with `config('services.nas.*')` for production config cache safety.
    - Annotated all JsonResource classes with `/** @mixin \Fishinglog\Models\<Model> */`.
    - Standardized controller docblock return types and eliminated 340+ typing bugs down to **0 static analysis errors**.
    - Integrated `"analyse": "vendor/bin/phpstan analyse --memory-limit=2G"` composer command and documented usage in `README.md` and `laravel-architect` skill.
16. **Catches Logbook `/record` Latency Optimization & Telemetry Caching**:
    - Profiled and eliminated 34 synchronous SQL queries on `/record` down to 0 queries on cached hits and 19 queries on cold misses (~98.5% execution speedup from ~1.2s to ~1.8ms).
    - Removed dead-weight 10-item pagination and deep `lake.dailyWeather` eager loading from [`RecordController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/RecordController.php).
    - Consolidated duplicate weather telemetry aggregation scans into a single SQL query and optimized macro target species shifts with single-query conditional sums in [`CatchTelemetryService.php`](file:///home/gmroczek/git/fishing/app/Services/CatchTelemetryService.php).
    - Wired automatic cache invalidation across `Record` model lifecycle events (`saved`, `deleted`, `restored`) in [`Record.php`](file:///home/gmroczek/git/fishing/app/Models/Record.php).
    - Added dedicated cache and invalidation feature tests in [`RecordSummaryDashboardTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/RecordSummaryDashboardTest.php) with 100% test pass rate.
17. **Automated Database & Media Backup Package (`spatie/laravel-backup`)**:
    - Integrated `spatie/laravel-backup:^9.0` configured for full MySQL dumps, uploaded media assets (`storage/app/public`), and multi-tier grandfather-father-son retention rules (7 days all, 30 days daily, 8 weeks weekly, 12 months monthly, 2 years yearly, 5 GB storage ceiling).
    - Configured production-only automated Console schedules in [`routes/console.php`](file:///home/gmroczek/git/fishing/routes/console.php) (`backup:clean` at 01:00, `backup:run --only-db` at 02:00, full `backup:run` on Sundays at 03:00).
    - Hooked automated pre-migration safety snapshots into [`synology-nas-deploy/update_nas.sh`](file:///home/gmroczek/git/fishing/synology-nas-deploy/update_nas.sh).
    - Documented all CLI backup commands and disaster recovery restoration procedures in [`README.md`](file:///home/gmroczek/git/fishing/README.md).
18. **Codebase Usage Cleanup, Dead Code Elimination & Action Class Wiring**:
    - Pruned dead/unrendered legacy Blade components (`stat-card.blade.php`, `components/form/input.blade.php`, `resources/views/vendor/log-viewer/`).
    - Injected and wired [`CreateCatchRecordAction`](file:///home/gmroczek/git/fishing/app/Actions/Records/CreateCatchRecordAction.php) and [`ProcessPhotoUploadAction`](file:///home/gmroczek/git/fishing/app/Actions/Media/ProcessPhotoUploadAction.php) into [`RecordController`](file:///home/gmroczek/git/fishing/app/Http/Controllers/RecordController.php), [`RecordApiController`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Api/v1/RecordApiController.php), and [`PhotoController`](file:///home/gmroczek/git/fishing/app/Http/Controllers/PhotoController.php).
    - Removed empty/unimplemented stub routes and methods in [`routes/web.php`](file:///home/gmroczek/git/fishing/routes/web.php) (`CrewController`, `PostController`, `FishFamilyController`, `FishBreedController`).
    - Cleaned up obsolete Laravel Mix artifacts (`public/mix-manifest.json`, `public/js/app.js`, `public/css/app.css`).
    - Pruned redundant packages (`spatie/laravel-html`, `laravel/helpers`, `lucide`, `alpinejs`) and aliases.
19. **Automated NAS Deployment Synchronization (`synology-nas-deploy/update_nas.sh`)**:
    - Added automated `composer install --no-dev --optimize-autoloader --no-interaction` execution inside the `fishinglog_app` Docker container on every GitHub Actions deployment, eliminating missing package 500 errors on the Synology NAS.
20. **Test Suite Execution Performance Optimization (Playwright Session Caching & Fast Target)**:
    - Implemented `globalSetup` in [`tests/e2e/global-setup.js`](file:///home/gmroczek/git/fishing/tests/e2e/global-setup.js) generating pre-authenticated storage state (`playwright/.auth/user.json`), eliminating redundant per-test `/login` cycles across all 56 E2E tests.
    - Added dedicated `"test:e2e:fast"` npm target in [`package.json`](file:///home/gmroczek/git/fishing/package.json) executing Desktop Chromium suite in **1.4 minutes (84 seconds)** down from 3.5+ minutes (over 60% speed reduction).
    - Configured robust DOM and client-side validation assertions in [`tests/e2e/auth.spec.js`](file:///home/gmroczek/git/fishing/tests/e2e/auth.spec.js) and Livewire helpers for rock-solid deterministic execution in Laravel Sail.
21. **Playwright Interactive E2E Front-End Test Suite Expansion & Master README Consolidation**:
    - Built an automated 8-spec end-to-end testing suite (56 multi-viewport tests across Desktop Chromium and Google Pixel 10 Pro touch emulation).
    - Validated full coverage across Authentication, Catch Directory Generic Data Table (search, sorting, density, column picker), Tacklebox (KPIs, categories, lures, telemetry), Boat Quick Catch Logger & Leaflet Lake Explorer, Species Dossier, and Autocomplete Lure Selector.
    - Merged and consolidated `readme.md` and `README.md` into a unified master documentation guide detailing all 10 core subsystems, offline boat Wi-Fi SSL architectures, and test execution procedures.
22. **Searchable Autocomplete Lure & Tackle Selector (`@livewire('ui.lure-selector')`)**:
    - Built a reactive Livewire 3 autocomplete component with real-time debounced query filtering, category pill headers, 2-tier grouped tackle lists, manufacturer badges, technical specs, and verified catch stats.
    - Replaced static HTML select dropdowns in Standard Catch Logger (`/record/create`), Edit Catch (`/record/{id}/edit`), and boat Quick Catch (`/record/quick`).
    - Covered with PHPUnit Feature tests (`tests/Feature/LureSelectorLivewireTest.php`) and Playwright E2E browser tests (`tests/e2e/lure-selector.spec.js`).
23. **Blade Lucide Icon Native Migration (`mallardduck/blade-lucide-icons`)**:
    - Replaced all runtime client-side JavaScript icon injection (`<i data-lucide="...">` + `createIcons()`) across 72 Blade templates with server-rendered `<x-lucide-...>` and `<x-dynamic-component :component="'lucide-' . $icon" />` tags.
    - Stripped client-side JS bundle overhead, removed Livewire DOM morph and SPA navigation re-scan event listeners, eliminating icon flickering and layout shifts.
24. **Complete 18-Species Fish Avatar Library & Prompt Architecture**:
    - Generated high-resolution vector artwork with cel-shading and unified slate-blue badge styling for all 18 freshwater species in [`public/images/fish/avatars/`](file:///home/gmroczek/git/fishing/public/images/fish/avatars/).
    - Documented master style guide and prompts in [`public/images/fish/avatars/PROMPTS.md`](file:///home/gmroczek/git/fishing/public/images/fish/avatars/PROMPTS.md).
    - Removed legacy `.svg` files and integrated `<x-fishAvatar>` across Species Index, Catches Directory, User & Angler Profile Personal Bests, and Admin Portal.
25. **Species Dossier Direct Catch Directory Banner**:
    - Replaced redundant recent catch cards on [`/fish/{id}`](file:///home/gmroczek/git/fishing/resources/views/fish/show.blade.php) with an interactive **Catches Logbook Directory** banner link pre-filtered to the species.
26. **Admin User-Angler Linking & Account Management**:
    - Added `admin_user_actions` column to `GenericDataTable` allowing administrators to pair registered users to Angler profiles, toggle admin roles, and manage accounts.
27. **App-Wide Generic Livewire 3 Data Table (`@livewire('components.generic-data-table')`)**:
    - Created unified data table with dynamic columns, instant search, multi-column Shift-click sorting, relation counts, soft-delete views, and custom query scopes across Lakes, Anglers, Catches, Expeditions, Trash, and Admin Users.
28. **Controller Refactoring into Action Classes & Domain Services**:
    - Extracted business logic from fat controllers into single-responsibility Action classes and Domain Services ([`CreateLureVariantAction`](file:///home/gmroczek/git/fishing/app/Actions/Lures/CreateLureVariantAction.php), [`ExpeditionAnalyticsService`](file:///home/gmroczek/git/fishing/app/Services/ExpeditionAnalyticsService.php)).
29. **Expedition & Species Dossier Query Optimization**:
    - Eliminated N+1 queries across trip dashboards, lake distribution tables, and monthly telemetry charts.
30. **Offline Catch Queue Sync Indicator & Background Resync Worker (`@livewire('ui.offline-sync-indicator')`)**:
    - Built a reactive Livewire 3 top navigation bar indicator badge monitoring IndexedDB offline catches logged while on the water.
    - Integrated background resync worker with exponential backoff and client-side offline catch intercept in Global Quick Catch modal and Quick Logger.
    - Hardened PWA offline dropdown rehydration and Service Worker asset pre-caching with `Promise.allSettled()`.
    - Covered with feature tests in [`OfflineSyncIndicatorTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/Livewire/OfflineSyncIndicatorTest.php) and [`OfflineSyncApiTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/OfflineSyncApiTest.php).
31. **Angler Name Normalization & Filter Dropdown Resolution (`/map/explorer`)**:
    - Standardized Angler name rendering across filter dropdowns, omnibox search, and map explorer controls.
    - Fixed attribute case sensitivity in [`explorer.blade.php`](file:///home/gmroczek/git/fishing/resources/views/map/explorer.blade.php) using `$angler->full_name` instead of raw UUID fallback (`Angler #...`).
    - Added defensive property accessors on [`Angler.php`](file:///home/gmroczek/git/fishing/app/Models/Angler.php) (`firstname`, `lastname`, `middlename`, `name`, `full_name`, `formal_name`).
    - Verified with unit and feature tests in [`AnglerTest.php`](file:///home/gmroczek/git/fishing/tests/Unit/AnglerTest.php) and [`MapExplorerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/MapExplorerTest.php).
32. **Solunar & Moon Phase Feeding Forecast Matrix (`@livewire('widgets.solunar-forecast')`)**:
    - Engineered offline-first pure mathematical astronomical calculation engine in [`SolunarService.php`](file:///home/gmroczek/git/fishing/app/Services/SolunarService.php) utilizing Julian Date celestial algorithms, synodic lunar cycles (29.53058867 days), solar declination, and observer GPS coordinates to compute peak 2-hour Major feeding periods (moon overhead/underfoot), 1-hour Minor feeding periods (moonrise/moonset), exact sunrise/sunset, 1-5 star day ratings, and 24-hour hour-by-hour feeding activity levels.
    - Created reactive Livewire 3 component [`SolunarForecast.php`](file:///home/gmroczek/git/fishing/app/Livewire/Widgets/SolunarForecast.php) and Tailwind Blade view [`solunar-forecast.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/widgets/solunar-forecast.blade.php) featuring date stepping controls (prev/today/next), a 4-metric overview ribbon, and an interactive 24-hour visual activity bar with glowing Major (gold) and Minor (teal) peak window indicators.
    - Integrated seamlessly into the Lake Dossier view ([`lake/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lake/show.blade.php)) with collapsible accordion card layout and zero external network dependencies.
    - Verified with 3 unit tests ([`SolunarServiceTest.php`](file:///home/gmroczek/git/fishing/tests/Unit/SolunarServiceTest.php)) and 5 feature tests ([`SolunarForecastTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/Livewire/SolunarForecastTest.php)).
33. **Synology NAS Connectivity & Real-Time Sync Diagnostic Console (`/admin/sync`)**:
    - Built dedicated Remote Synchronization & Diagnostic Console view (`/admin/sync`) and reactive Livewire 3 console ([`SyncDiagnosticConsole.php`](file:///home/gmroczek/git/fishing/app/Livewire/Admin/SyncDiagnosticConsole.php) and [`sync-diagnostic-console.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/admin/sync-diagnostic-console.blade.php)).
    - Provides real-time network latency probes (`checkConnectivity`), peer TLS / SSL certificate inspection (issuer, validity, expiration countdown), Bearer token authorization checks, and 1MB chunked binary media diagnostics.
    - Implemented comprehensive 13-Model Outbox & Sync Health matrix tracking entity synchronization percentage progress, local modification times, and pending outbox queues with "Filter Pending Only" toggle.
    - Wired interactive admin controls for Live Ping probes, Incremental Sync execution, Full Baseline pull reconcile, and Mark All Synced state clearing.
    - Added direct navigation hooks from the Admin Dashboard header and Two-Way Sync Engine card.
    - Verified with 32 comprehensive tests across [`AdminNasSyncConsoleTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/AdminNasSyncConsoleTest.php), [`NasSyncServiceTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/NasSyncServiceTest.php), and [`NasSyncApiTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/NasSyncApiTest.php).
34. **Database Composite Index Optimization & Query Profiling Audit (`records` table)**:
    - Added 6 targeted MySQL composite indexes to the `records` table in [`2026_09_12_000002_add_composite_indexes_to_records_table.php`](file:///home/gmroczek/git/fishing/database/migrations/2026_09_12_000002_add_composite_indexes_to_records_table.php):
      * `records_anglers_caught_idx` (`['anglers_id', 'caught']`): Accelerates angler profile timeline history and chronologically sorted catch tables.
      * `records_lakes_fish_breeds_idx` (`['lakes_id', 'fish_breeds_id']`): Accelerates lake biodiversity queries and waterbody species breakdowns.
      * `records_fish_breeds_length_idx` (`['fish_breeds_id', 'length']`): Accelerates species length trophy leaderboards and PB evaluations.
      * `records_fish_breeds_weight_idx` (`['fish_breeds_id', 'weight']`): Accelerates species heavyweight trophy leaderboards.
      * `records_lakes_caught_idx` (`['lakes_id', 'caught']`): Accelerates lake chronological catch logs and seasonal activity curves.
      * `records_anglers_fish_breeds_idx` (`['anglers_id', 'fish_breeds_id']`): Accelerates angler species life-list calculations and per-species personal bests.
    - Verified with dedicated feature tests in [`DatabaseCompositeIndexTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/DatabaseCompositeIndexTest.php).
35. **Test Suite Architecture Modernization & Strict Assertion Refactoring (`testing-best-practices`)**:
    - Modernized backend PHPUnit test suite to align with upstream Laravel Boost `testing-best-practices` standards.
    - Refactored unit tests in [`RecordTest.php`](file:///home/gmroczek/git/fishing/tests/Unit/RecordTest.php), [`CrewTest.php`](file:///home/gmroczek/git/fishing/tests/Unit/CrewTest.php), and [`LakeTest.php`](file:///home/gmroczek/git/fishing/tests/Unit/LakeTest.php) from fragile reflection methods (`method_exists()`, `get_class()`) into behavioral Eloquent relationship integration tests.
    - Removed mutable `$this->angler` and `$this->lake` fixtures from `setUp()` in [`AnglerTest.php`](file:///home/gmroczek/git/fishing/tests/Unit/AnglerTest.php) and [`LakeTest.php`](file:///home/gmroczek/git/fishing/tests/Unit/LakeTest.php) for fully isolated, self-contained test execution.
    - Upgraded assertions across unit and feature tests to strict `$this->assertSame()` and adopted database state assertions (`$this->assertDatabaseCount()`, `$this->assertDatabaseHas()`).
    - Pruned obsolete starter boilerplate stub (`ExampleTest.php`).
36. **Complete P2 Architecture Modernization, Caching & Performance Consolidation**:
    - **P2.1**: Extracted [`CatchTelemetryService.php`](file:///home/gmroczek/git/fishing/app/Services/CatchTelemetryService.php) consolidating `RecordController@index` multi-query telemetry (lifetime catches, totals, averages, leaderboards, top 5 anglers/lakes, macro species shifts, weather distributions, and weather matrix) into a reusable service class.
    - **P2.2**: Implemented reference data caching in [`LureSelector.php`](file:///home/gmroczek/git/fishing/app/Livewire/Ui/LureSelector.php) with `Cache::remember('lure_categories', 86400, ...)` and automatic invalidation via `Lure::booted()` lifecycle hooks and [`CreateLureVariantAction.php`](file:///home/gmroczek/git/fishing/app/Actions/Lures/CreateLureVariantAction.php).
    - **P2.3**: Added `scopeWithDailyWeather($query)` in [`Record.php`](file:///home/gmroczek/git/fishing/app/Models/Record.php) eliminating N+1 daily weather lookups in record collections.
    - **P2.4**: Centralized image optimization and resizing into [`ProcessPhotoUploadAction.php`](file:///home/gmroczek/git/fishing/app/Actions/Media/ProcessPhotoUploadAction.php) (`optimizeAndSave()`) and refactored [`AnglerController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Angler/AnglerController.php) and [`FishBreedController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/FishBreedController.php) to use it.
    - **P2.5**: Modernized all 14 Eloquent models (`Lake`, `Record`, `Angler`, `Lure`, `Photo`, `Expedition`, `FishingRule`, `FishingZone`, `LakeDailyWeather`, `FishBreed`, `FishFamily`, `Crew`, `Post`, `User`) to native Laravel 12 `protected function casts(): array`.
    - **P2.6**: Standardized [`PhotoController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/PhotoController.php) with dedicated [`StorePhotoRequest.php`](file:///home/gmroczek/git/fishing/app/Http/Requests/StorePhotoRequest.php).
    - Reached **257 passing tests (1049 assertions)** with **0 failures** and **0 PHPStan errors (level 5)**.
37. **Canada Garmin GPX Extraction & Interactive Map Explorer Layer**:
    - Converted and extracted 100% of Garmin GPX coordinates (`Canada.gpx`) into a structured GeoJSON FeatureCollection ([`canada-gps-layer.geojson`](file:///home/gmroczek/git/fishing/public/json/canada-gps-layer.geojson)).
    - Extracted 138 waypoints categorized with custom Garmin symbol metadata (`Fishing Area`, `Boat Ramp`, `Reef`, `Lodging`, `Trail Head`, `Water Source`, etc.) including elevations and timestamps.
    - Extracted 31 navigation/lake tracks and routes spanning Catfish Lake, access trails, and regional corridors (3,896 coordinate track points).
    - Integrated as an interactive overlay layer (`📍 Canada GPS (Waypoints & Tracks)`) in the Leaflet Map Explorer ([`explorer.blade.php`](file:///home/gmroczek/git/fishing/resources/views/map/explorer.blade.php)) with dynamic custom divIcons, rich waypoint detail popups, track polylines, and layer switcher controls.
    - Verified with feature tests in [`MapExplorerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/MapExplorerTest.php) with the full test suite passing at **270 tests (1173 assertions)**.
38. **Weather Telemetry Sync Open-Meteo Date Normalization Bugfix**:
    - Fixed Open-Meteo HTTP 400 Bad Request error caused by Carbon datetime string casting (`YYYY-MM-DD HH:MM:SS`) in [`WeatherTelemetryService.php`](file:///home/gmroczek/git/fishing/app/Services/WeatherTelemetryService.php).
    - Added strict date normalization (`YYYY-MM-DD`) and regex validation supporting both string dates and `\DateTimeInterface` objects.
    - Optimized [`FetchMissingWeatherCommand.php`](file:///home/gmroczek/git/fishing/app/Console/Commands/FetchMissingWeatherCommand.php) to deduplicate distinct `(lakes_id, DATE(caught))` queries at the SQL layer.
    - Verified all 878 mappable historical catches are now 100% weather-synced (0 pending fetchable), with dedicated feature tests in [`WeatherTelemetryTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/WeatherTelemetryTest.php).
39. **Synology NAS Sync Spatial Location Geometry Push Bugfix**:
    - Resolved HTTP 500 error during upstream push of `lakes` and `records` caused by raw array serialization of spatial `location` geometry (`['type' => 'Point', 'coordinates' => [...]]`).
    - Updated [`NasSyncService.php`](file:///home/gmroczek/git/fishing/app/Services/NasSyncService.php) and [`SyncApiController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Api/v1/SyncApiController.php) to omit raw array spatial payloads and let the model's `saving` lifecycle hook automatically build `Point($latitude, $longitude, 4326)`.
    - Executed live two-way sync against Synology NAS successfully syncing all pending outbox records (3 pushed, 5 pulled, 0 remaining pending).
    - Verified with all 37 NAS feature tests passing in [`AdminNasSyncConsoleTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/AdminNasSyncConsoleTest.php), [`NasMediaChunkSyncTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/NasMediaChunkSyncTest.php), [`NasSyncApiTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/NasSyncApiTest.php), and [`NasSyncServiceTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/NasSyncServiceTest.php).
40. **Soft-Deleted Entity Synchronization Tracking & Outbox Integration**:
    - Hooked `static::deleted` and `static::restored` in [`HasUuidAndSyncTracking.php`](file:///home/gmroczek/git/fishing/app/Traits/HasUuidAndSyncTracking.php) to automatically flip database `sync_status` to `pending_upstream` when models are soft-deleted or restored.
    - Updated `scopePendingUpstream` and `scopeSynced` to include `withTrashed()` so soft-deleted records are properly surfaced in Outbox counts and pushed to the NAS server.
    - Added `withTrashed()` resolution when finding existing models during push and pull ingest in [`NasSyncService.php`](file:///home/gmroczek/git/fishing/app/Services/NasSyncService.php) and [`SyncApiController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Api/v1/SyncApiController.php), preventing SQL duplicate key exceptions.
41. **GenericDataTable & Expeditions Date Formatting Polish**:
    - Enhanced `'type' => 'date'` column rendering in [`generic-data-table.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/components/generic-data-table.blade.php) using Carbon to format dates cleanly as `M j, Y` without unwanted time components (`00:00:00`), resolving issue on `/expeditions` and other date-bearing data tables.
    - Updated expedition details header date range in [`expedition/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/show.blade.php) to format `start` and `finish` as clean dates.
    - Updated feature assertions in [`GenericDataTableLivewireTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/GenericDataTableLivewireTest.php).
42. **Map Explorer, Lake Dossier & Offline Downloader Bathymetry Basemap Integration**:
    - Integrated OpenTopoMap Bathymetry & Relief basemap (`🌊 Bathymetry & Contours`) into [`explorer.blade.php`](file:///home/gmroczek/git/fishing/resources/views/map/explorer.blade.php) and [`lake/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lake/show.blade.php).
    - Removed synthetic vector overlay lines and OpenSeaMap nautical soundings from map views to maintain clean, focused data accuracy across backcountry Algoma waters.
    - Added Bathymetry & Contours Pack to the Offline Region Map Downloader ([`map/offline.blade.php`](file:///home/gmroczek/git/fishing/resources/views/map/offline.blade.php)) enabling seamless pre-caching for boat/offline usage.
    - Optimized [`ExplorerController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/ExplorerController.php) seasons query using fast distinct SQL year selection (`Record::whereNotNull('caught')->selectRaw('DISTINCT YEAR(caught) as yr')...`).
    - Verified with all 275 tests (1,200 assertions) passing cleanly.
43. **Livewire GenericDataTable Preferences Persistence (P2.2)**:
    - Added `#[Url(history: true)]` URL query syncing to `$perPage` in [`GenericDataTable.php`](file:///home/gmroczek/git/fishing/app/Livewire/Components/GenericDataTable.php) alongside dynamic pagination reset (`updatedPerPage()`) to prevent out-of-bounds pagination slicing.
    - Added interactive `perPage` dropdown selector (`15`, `25`, `50`, `100` items/page) to the pagination toolbar ribbon in [`generic-data-table.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/components/generic-data-table.blade.php).
    - Modernized [`data-table.js`](file:///home/gmroczek/git/fishing/resources/js/components/data-table.js) Alpine controller to guarantee immediate reactive column toggling (`visibleColumns` object immutability) and `localStorage` persistence across all table instances.
    - Added comprehensive Livewire tests in [`GenericDataTableLivewireTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/GenericDataTableLivewireTest.php).
44. **Form Modernization for Lake, Angler, and Expedition Entities (P2.3)**:
    - Upgraded [`angler/create.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/create.blade.php) and [`angler/edit.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/edit.blade.php) to incorporate `<x-photo-upload-input>` with client-side canvas compression for angler avatars.
    - Standardized design tokens, error alert banners, and action buttons across [`lake/create.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lake/create.blade.php), [`lake/edit.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lake/edit.blade.php), [`expedition/create.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/create.blade.php), and [`expedition/edit.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/edit.blade.php).
    - Expanded test coverage across [`LakeControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/LakeControllerTest.php), [`AnglerControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/AnglerControllerTest.php), and [`ExpeditionControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/ExpeditionControllerTest.php).
    - Full test suite passing at **281 tests (1,224 assertions)**.
45. **Decoupled Domain Event Pipeline (`CatchLoggedEvent`) (P3.1)**:
    - Implemented [`CatchLoggedEvent`](file:///home/gmroczek/git/fishing/app/Events/CatchLoggedEvent.php) dispatched by [`CreateCatchRecordAction.php`](file:///home/gmroczek/git/fishing/app/Actions/Records/CreateCatchRecordAction.php) whenever a catch is registered across any system entry point.
    - Created dedicated listeners in `app/Listeners/`:
      * [`CheckTrophyMilestoneListener.php`](file:///home/gmroczek/git/fishing/app/Listeners/CheckTrophyMilestoneListener.php): Evaluates personal bests/trophy benchmarks and dispatches `TrophyCatchLogged` notification to the appropriate angler user account.
      * [`InvalidateTelemetryCacheListener.php`](file:///home/gmroczek/git/fishing/app/Listeners/InvalidateTelemetryCacheListener.php): Clears `angler_stats_overview` and flushes `CatchTelemetryService` leaderboards.
      * [`FetchCatchWeatherListener.php`](file:///home/gmroczek/git/fishing/app/Listeners/FetchCatchWeatherListener.php): Automatically triggers Open-Meteo daily weather synchronization for the catch's waterbody and timestamp.
    - Streamlined [`RecordController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/RecordController.php), [`QuickCatchModal.php`](file:///home/gmroczek/git/fishing/app/Livewire/Modals/QuickCatchModal.php), and [`RecordApiController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Api/v1/RecordApiController.php) to eliminate duplicated secondary side-effects.
    - Added dedicated feature tests in [`CatchLoggedEventPipelineTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/CatchLoggedEventPipelineTest.php) with the full test suite passing at **286 tests (1,230 assertions)** and **0 PHPStan errors (Level 5)**.
46. **Design Token & Blade Component Standardization (`<x-card>`, `<x-badge>`, `<x-pageHero>`) (P2.1)**:
    - Designed and implemented universal encapsulated Blade UI components with dark mode support (`dark:`) and outdoor boat high-contrast tokens:
      * [`card.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/card.blade.php): Surface card container with support for header titles, subtitles, dynamic Lucide icons, icon tinting, pill badges, action links/slots, and footer telemetry ribbons.
      * [`badge.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/badge.blade.php): Standardized pill badges supporting 8 distinct palette variants (`teal`, `emerald`, `amber`, `sky`, `purple`, `rose`, `indigo`, `slate`), 3 sizes (`sm`, `md`, `lg`), `font-mono` numeric typography, and inline dynamic icons.
      * [`pageHero.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/pageHero.blade.php): Standardized page-level dark telemetry hero banner with support for action buttons, badge pill indicators, and custom telemetry metric slots.
    - Refactored all major application views to adopt these standardized components:
      * Angler Profile & Account Dossier ([`profile/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/profile/show.blade.php))
      * Angler Analytics & Production Summary ([`angler/stats.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/stats.blade.php))
      * Angler Directory Index ([`angler/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/index.blade.php))
      * Catches Analytics & Production Dashboard ([`record/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/record/index.blade.php))
      * Lake Dossier & Bathymetric Telemetry ([`lake/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lake/show.blade.php))
      * Lake Directory Index ([`lake/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lake/index.blade.php))
      * Expedition Detail & Multi-Day Log ([`expedition/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/show.blade.php))
      * Expedition Directory Index ([`expedition/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/index.blade.php))
    - Expanded unit and feature test coverage in [`BladeComponentsTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/BladeComponentsTest.php).
    - Verified entire test suite passing cleanly at **289 passing tests (1,249 assertions)** and **0 PHPStan errors (Level 5)**.
47. **System / Light / Dark 3-Way Theme Engine & Livewire Switcher (P2.2)**:
    - Implemented instant Zero-FOUC `<head>` theme engine in [`layouts/app.blade.php`](file:///home/gmroczek/git/fishing/resources/views/layouts/app.blade.php) with real-time `matchMedia` listeners for dynamic OS system dark/light switching.
    - Added database migration (`2026_09_20_000001_add_theme_preference_to_users_table.php`) adding `theme_preference` column (`system`, `light`, `dark`) with model defaults in [`User.php`](file:///home/gmroczek/git/fishing/app/Models/User.php) and [`UserFactory.php`](file:///home/gmroczek/git/fishing/database/factories/UserFactory.php).
    - Built reactive 3-way Livewire theme switcher component ([`ThemeSwitcher.php`](file:///home/gmroczek/git/fishing/app/Livewire/Ui/ThemeSwitcher.php) and [`theme-switcher.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/ui/theme-switcher.blade.php)) with sub-second Alpine client DOM sync.
    - Mounted switcher in Desktop Sidebar footer, Mobile Drawer, and User Account Preferences ([`profile/edit.blade.php`](file:///home/gmroczek/git/fishing/resources/views/profile/edit.blade.php)).
    - Updated [`ProfileController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/ProfileController.php) to validate and save user theme preferences.
    - Configured class-based dark mode selector `@variant dark (&:where(.dark, .dark *));` in [`resources/css/app.css`](file:///home/gmroczek/git/fishing/resources/css/app.css).
    - Added comprehensive feature tests in [`ThemeEngineTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/ThemeEngineTest.php).
    - Verified with all **294 tests passing (1,265 assertions)** and **0 PHPStan errors (Level 5)**.
48. **GenericDataTable & Sub-Tables Dark Mode Overhaul (P2.3)**:
    - Applied comprehensive `dark:` styling across [`generic-data-table.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/components/generic-data-table.blade.php) covering the interactive top toolbar, search input, clear button, dynamic filter selects, operator number inputs, date range popovers, row counter pills, and column visibility picker.
    - Reinforced table headers (`<thead>`, `<tr>`, `<th>`) with solid dark backgrounds (`dark:bg-slate-950`), high-contrast column labels (`dark:text-slate-300`), active sort indicators (`dark:bg-teal-950/80 dark:text-teal-300`), and subtle borders (`dark:border-slate-800`).
    - Styled all 15+ column cell formatters (species/angler avatars, links, family badges, unlinked pills, user role badges, GPS coordinates, weather and pressure badges, and admin user assignment forms).
    - Overhauled bottom pagination footer and per-page / density toggles in [`tailwind.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/pagination/tailwind.blade.php).
    - Standardized static table styling and empty states in [`emptyState.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/emptyState.blade.php), [`lure/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lure/show.blade.php), [`lure/model.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lure/model.blade.php), [`lure/category.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lure/category.blade.php), and [`sync-diagnostic-console.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/admin/sync-diagnostic-console.blade.php).
    - Compiled production Tailwind CSS assets (`public/build/assets/app-*.css`) with zero layout shifts.
    - Maintained 100% test pass rate (**294 passing tests, 1,265 assertions**) and **0 PHPStan errors (Level 5)**.
49. **NAS & Spatie Backup Management & Monitoring Console (`/admin/backups`)**:
    - Engineered dedicated Admin Backup Console in [`AdminBackupController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Admin/AdminBackupController.php) utilizing `Spatie\Backup\Config\Config` and `BackupDestinationStatusFactory` for deep runtime inspection of configured backup disks.
    - Built comprehensive telemetry dashboard ([`resources/views/admin/backups/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/admin/backups/index.blade.php)) with dark mode support (`dark:`):
      * **Reachability & Health Banner**: Real-time status badge (`● Healthy & Reachable` / `● Action Required`), failure causes, and disk indicator (`nas_backups` / `local_backups`).
      * **KPI Metric Cards**: Total snapshot count, storage quota gauge bar (`usedStorage` vs `megabytesInTotal`), latest snapshot timestamp with relative time, and oldest retention archive timestamp.
      * **Spatie Config & Retention Breakdown**: Visual summary of database engines (`mysql`), source paths (`storage/app/public`), gzip compression, and multi-tier pruning rules (7d all, 30d daily, 8w weekly, 12m monthly, 2y yearly).
      * **Snapshot Archive Table**: Granular listing of `.zip` archive filenames, exact file sizes in MB/GB, modification timestamps, safe direct download action, and confirmation modal deletion.
      * **Manual On-Demand Backup Triggers**: 1-click execution for "Backup DB Now" (`backup:run --only-db`), "Full Backup" (`backup:run`), and "Run Cleanup" (`backup:clean`).
    - Integrated NAS Backups overview card and navigation link with dynamic snapshot counter into Main Admin Portal ([`admin/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/admin/index.blade.php)), Sync Console ([`admin/sync/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/admin/sync/index.blade.php)), User Linking ([`admin/users/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/admin/users/index.blade.php)), and Trash Bin ([`admin/trash/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/admin/trash/index.blade.php)).
    - Added 10 dedicated feature tests in [`AdminBackupsTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/AdminBackupsTest.php) covering auth gates, admin authorization, telemetry rendering, overview card counters, DB & full manual backup execution, cleanup execution, safe archive downloads, path traversal protection (`..`), and archive deletion.
    - Verified 100% test pass rate across the full test suite (**304 passing tests, 1,300 assertions**) and **0 PHPStan errors (Level 5)**.
50. **Catch Edit Route Wildcard Fix, Field Data Repairs & Sticky Paper Logbook Pre-Population (P1.1 & P1.2)**:
    - Fixed 405 Method Not Allowed error on catch edits by registering `Route::match(['put', 'patch'], '/{record}', [RecordController::class, 'update'])->name('record.update')` in [`routes/web.php`](file:///home/gmroczek/git/fishing/routes/web.php).
    - Added **Paper Logbook Fast Mode** on [`record/create.blade.php`](file:///home/gmroczek/git/fishing/resources/views/record/create.blade.php): upon saving a catch, sequentially retains previous values for Angler, Lake, Fish Species, Lure/Tackle (`<livewire:ui.lure-selector />`), and Catch Date while clearing unique catch fields (weight, length, temperature, notes, coordinates) and adding a 1-tap "Clear Defaults" button.
    - Executed database field updates:
      * Created & linked **Acme Little Cleo (Orange / Silver)** lure to Geren Mroczek's Northern Pike catch on 9/26/2026.
      * Linked **Rapala Shad Rap (Red, White)** to all 4 catches by Danny Brauer on 9/27/2026.
      * Updated surface water temperature to **61°F** on all 6 catches in Davies Lake on 9/27/2026.
    - Created full pre-update database backup snapshot via Spatie (`backup:run --only-db`).
    - Added feature tests in [`RecordControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/RecordControllerTest.php) covering parameterized PUT updates and sticky pre-population rendering.
    - Verified with **305 passing tests (1,306 assertions)** with **0 failures** and **0 PHPStan errors (Level 5)**.
51. **Angler Soft-Deletion Management, Dark Mode Visual Polish & 2-Decimal Scale Alignment (P1.3, P1.4, P1.5)**:
    - **Angler Soft-Deletion & Management Actions**:
      * Added Danger Zone card with confirmation dialog to [`angler/edit.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/edit.blade.php) invoking `DELETE /angler/{id}`.
      * Enhanced [`generic-data-table.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/components/generic-data-table.blade.php) with dedicated Angler row actions (View Profile, Edit Details, and Soft-Delete Angler) hooked into Synology NAS sync outbox tracking.
      * Registered standard named routes (`angler.update`, `angler.destroy`, etc.) in [`routes/web.php`](file:///home/gmroczek/git/fishing/routes/web.php).
      * Added test assertions in [`AnglerControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/AnglerControllerTest.php) verifying soft-deletion and unlinking safeguards.
    - **Dark Mode Form & Watermark Visual Polish**:
      * Resolved white-on-white text clash during input focus in Tacklebox Colorway Variant modal within [`resources/views/livewire/tacklebox/lure-catalog.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/tacklebox/lure-catalog.blade.php) (`dark:focus:bg-slate-800 dark:text-white`).
      * Overhauled [`resources/views/components/watermarkTapeMeasure.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/watermarkTapeMeasure.blade.php) with high-contrast metallic amber styling (`dark:fill-amber-400/[0.08]`, `dark:stroke-amber-400/30`, `dark:fill-amber-300/80`), replacing the washed out grey stripe with crisp ruler ticks and legible inch markings.
    - **Fish Scale 2-Decimal Weight Precision Alignment**:
      * Updated all catch logging forms and slide-over drawers to `step="0.01"` and `placeholder="e.g. 4.25"` in [`quick-catch-modal.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/modals/quick-catch-modal.blade.php) and [`record/quick.blade.php`](file:///home/gmroczek/git/fishing/resources/views/record/quick.blade.php).
      * Standardized weight formatting to 2 decimal places (`number_format(..., 2)`) across all leaderboards and dossier cards ([`profile/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/profile/show.blade.php), [`expedition/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/show.blade.php), [`lake/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lake/show.blade.php), [`fish/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/fish/show.blade.php)).
      * Updated [`FishBreedControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/FishBreedControllerTest.php) assertions.
    - Verified entire test suite passing with **306 passing tests (1,310 assertions)** and **0 PHPStan errors (Level 5)**.
52. **Exception Catching & Diagnostic Logging Audit & Enhancements**:
    - Performed comprehensive audit of exception handling patterns across background jobs, event listeners, domain services, controllers, Livewire components, and REST API endpoints.
    - Integrated structured exception logging (`Log::error()`, `Log::warning()`, and `report($e)`) across:
      * [`AdminBackupController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Admin/AdminBackupController.php): `create()` and `clean()` actions to record `mysqldump` and retention prune errors in `laravel.log`.
      * [`AdminController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Admin/AdminController.php): `index()`, `triggerSync()`, `triggerBaselineSync()`, `markAllSynced()`, and `triggerWeatherSync()` actions.
      * [`SyncDiagnosticConsole.php`](file:///home/gmroczek/git/fishing/app/Livewire/Admin/SyncDiagnosticConsole.php): `triggerSync()`, `triggerBaselineSync()`, and `markAllSynced()` actions.
      * [`SyncApiController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Api/v1/SyncApiController.php): wrapped per-entity outbox push processing in defensive `try/catch` blocks with model and entity UUID logging.
    - Added dedicated error logging regression tests in [`AdminBackupsTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/AdminBackupsTest.php) and [`AdminWeatherSyncTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/AdminWeatherSyncTest.php).
    - Verified entire test suite passing cleanly with **309 passing tests (1,325 assertions)** and **0 failures**.
53. **Expedition Distinct Anglers Calculation & Table Alignment (P1.1)**:
    - Unified expedition angler identification across registered rosters and logged catches into a clean, low-maintenance distinct union:
      * **Expedition Model Distinct Accessors** ([`Expedition.php`](file:///home/gmroczek/git/fishing/app/Models/Expedition.php)): Added `$expedition->angler_ids`, dynamic `$expedition->anglers` collection accessor, and `$expedition->anglers_count` attribute to compute all unique anglers associated with a trip (from registered `crews` table or catches during the expedition date window).
      * **ExpeditionAnalyticsService Architecture** ([`ExpeditionAnalyticsService.php`](file:///home/gmroczek/git/fishing/app/Services/ExpeditionAnalyticsService.php)): Updated service to return `totalAnglersCount`, `daysFishedCount`, `totalTripDays`, `dailyAvgCatches`, and a unified `crewLeaderboard` for all distinct expedition anglers.
      * **Expedition Dossier UI Clean Up** ([`expedition/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/show.blade.php)): Streamlined trip header and Trip Crew Leaderboard to display a clean single metric (`X Anglers`) without splitting members into separate roster vs guest groups.
      * **GenericDataTable Expedition Column Type** ([`GenericDataTable.php`](file:///home/gmroczek/git/fishing/app/Livewire/Components/GenericDataTable.php) & [`generic-data-table.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/components/generic-data-table.blade.php)): Optimized SQL subquery union (`count(distinct angler_id)`) to calculate and sort by total unique trip anglers (`anglers_count`) with a single high-contrast pill badge.
    - Added comprehensive feature tests in [`ExpeditionAnalyticsTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/ExpeditionAnalyticsTest.php) and [`GenericDataTableLivewireTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/GenericDataTableLivewireTest.php).
54. **`/fish/{id}` Top 5 All-Time Specimens Weight Metric Prominence & Layout Polish (P1.1)**:
    - Redesigned the Top 5 All-Time Specimens strip in [`resources/views/fish/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/fish/show.blade.php):
      * **Length & Weight Stacked on Right**: Rendered prominent amber monospace length badge (`38.0"`) with bold emerald scale weight (`14.50 lbs`) stacked directly underneath when weight telemetry is recorded, eliminating unnecessary placeholder text.
      * **Angler & Waterbody Hierarchy**: Standardized high-contrast typography (`text-sm font-bold` for angler name, `text-xs` for lake waterbody) with subtle hover color transitions.
      * **Centered Catch Date Footer**: Positioned larger `text-xs font-mono` catch date centered across a subtle top border line.
    - Added feature test in [`FishBreedControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/FishBreedControllerTest.php).
    - Verified with all **324 tests passing (1,402 assertions)** and **0 PHPStan errors (Level 5)**.
55. **Reusable `<x-specimenCard>` Blade Component & `/lake/{id}` Top 5 Catches Integration (P1.1)**:
    - Built reusable Blade component [`resources/views/components/specimenCard.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/specimenCard.blade.php) featuring:
      * Standardized layout: #1 gold ring rank badge on top-left, length (`38.0"`) & scale weight (`14.50 lbs`) stacked on top-right, angler name and adaptive subtitle in center, and centered catch date in footer.
      * Context-adaptive subtitle logic: supports `:showLake="true"` (renders lake name on species view), `:showSpecies="true"` (renders fish breed on lake view), `:showLake="true" :showSpecies="true"` (renders `Species • Lake` for future `/expedition/{id}` trips), and custom `subtitle` overrides.
    - Refactored [`resources/views/fish/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/fish/show.blade.php) to use `<x-specimenCard :rank="$rank" :record="$trophy" :showLake="true" />`.
    - Modernized [`resources/views/lake/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lake/show.blade.php) and [`app/Http/Controllers/LakeController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/LakeController.php):
      * Replaced the old "Species Statistics" section with a "Top 5 Lake Catches" strip using `<x-specimenCard :rank="$rank" :record="$catch" :showSpecies="true" />`.
      * Backed by eager-loaded `$topCatches` query (`Record::with(['angler', 'fishBreed', 'lake'])->where('lakes_id', $lake->id)->orderBy('length', 'desc')->limit(5)->get()`).
    - Added comprehensive unit and feature test coverage in [`BladeComponentsTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/BladeComponentsTest.php), [`LakeControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/LakeControllerTest.php), and [`FishBreedControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/FishBreedControllerTest.php).
    - Verified entire test suite (**326 passing tests, 1,420 assertions**) with **0 failures** and **0 PHPStan errors (Level 5)**.
56. **Species-Normalized Trophy Scoring Engine ("Expedition Best Catch") (P3.2)**:
    - Built comprehensive length-normalized scoring system ($\text{Score} = (\text{Length} / L_{bench}) \times 100$) eliminating apex predator bias across mixed-species waters and trips.
    - **Database Migration & Backfill**:
      * Added `trophy_length_bench` and `trophy_weight_bench` to `fish_breeds` table.
      * Backfilled official Ontario Master Angler benchmark sizes across all 18 freshwater species.
    - **`TrophyScoringService` Architecture** ([`app/Services/TrophyScoringService.php`](file:///home/gmroczek/git/fishing/app/Services/TrophyScoringService.php)):
      * Implemented `calculateScore()`, `getTrophyTier()` (Master Angler 🏆, Gold Class 🥇, Silver Class 🥈, Standard), `getTopNormalizedCatches()`, and `estimateWeight()` biological power-curve regressions.
      * Multi-tier tie-breakers: `trophy_score DESC` $\to$ `weight DESC` $\to$ `length DESC` $\to$ `caught DESC`.
    - **UI Touchpoints & Component Enhancements**:
      * Enhanced `<x-specimenCard>` with `:showScore="true"` prop to render high-contrast score pills (`105.0 pts`).
      * Upgraded `/lake/{id}` (Lake Dossier) to rank Top 5 Lake Catches by normalized trophy score.
      * Upgraded `/expedition/{id}` (Expedition Dossier) with the new **"Expedition Best Catches"** trophy-normalized strip using `<x-specimenCard :showSpecies="true" :showLake="true" :showScore="true" />`.
    - **Documentation**: Documented the full scoring methodology, formula, benchmarks, and tier standards in [`README.md`](file:///home/gmroczek/git/fishing/README.md).
    - **Comprehensive Test Suite**: Added `TrophyScoringServiceTest.php` and feature tests in `ExpeditionControllerTest.php`, `LakeControllerTest.php`, and `BladeComponentsTest.php`.
    - Verified entire test suite (**332 passing tests, 1,466 assertions**) with **0 failures** and **0 PHPStan errors (Level 5)**.
57. **Specimen Card Ergonomic Redesign & Dedicated Metrics Tower (P1.1)**:
    - Redesigned [`resources/views/components/specimenCard.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/specimenCard.blade.php) to match the approved multi-section layout:
      * **Header Banner**: Full-width top tier/rank header banner across the card (e.g. `🏆 #1 Master Angler Specimen` with award badge icon).
      * **Left Story Column**: Prominent rank badge icon on top-left, angler name in middle, and Lake/Species & Date side-by-side on bottom row.
      * **Right Metrics Tower**: Dedicated right-hand vertical stack (Length $\to$ Weight $\to$ Normalized Score) keeping all numerical catch telemetry aligned.
    - Verified with all **332 tests passing (1,466 assertions)** and **0 PHPStan errors (Level 5)**.
58. **`<x-specimenCard>` Row Layout & Angler Profile Top 5 Trophies Integration (P1.1, P3.2)**:
    - Extended [`resources/views/components/specimenCard.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/specimenCard.blade.php) with flexible `layout="row"` (or `layout="list"`) support:
      * **Horizontal Row Ergonomics**: Renders a compact, sleek flex row with rank badge (`#1`), primary title (Species Name when `showAngler="false"`, or Angler Name), subtitle (`Lake • Date`), and right-hand metrics tower (Length, Weight, and Trophy Score pill).
      * **Dynamic Title Resolution**: Automatically swaps primary title to species name when `showAngler="false"`, avoiding redundant angler display on personal profiles.
    - Added **"Top 5 All-Time Trophies"** card in a balanced 2-column Trophy Intelligence Grid alongside **"Species Personal Bests (PB)"**:
      * **Angler Profile** ([`resources/views/profile/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/profile/show.blade.php) & [`app/Http/Controllers/ProfileController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/ProfileController.php)): Displays the authenticated user's career-best catches ranked across species by normalized trophy score side-by-side with their Species PBs in a 2-column grid (`grid grid-cols-1 lg:grid-cols-2 gap-6 items-start`), eliminating wide horizontal empty space and matching the compact reference mockup card proportions.
      * **Public Angler Profile** ([`resources/views/angler/profile.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/profile.blade.php) & [`app/Http/Controllers/Angler/AnglerProfileController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Angler/AnglerProfileController.php)): Displays any registered angler's career-best catches and Species PBs side-by-side.
      * Maintained clean card title `"Top 5 All-Time Trophies"` without cluttering the header with normalized scoring notation.
    - Added unit and feature tests in [`BladeComponentsTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/BladeComponentsTest.php), [`ProfileControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/ProfileControllerTest.php), and [`AnglerControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/AnglerControllerTest.php).
    - Verified entire test suite (**332 passing tests, 1,480 assertions**) with **0 failures** and **0 PHPStan errors (Level 5)**.
59. **Handwritten Expedition Journal AI OCR & Structured Transcription Pipeline (P3.2)**:
    - **Permanent Asset Repository & Ingestion Pipeline**:
      * Ingested 264 high-resolution physical cabin journal image scans (`1301.jpg` to `1565.jpg`) into permanent app storage at `storage/app/public/journals/raw/`.
      * Created [`app/Console/Commands/IngestJournalPagesCommand.php`](file:///home/gmroczek/git/fishing/app/Console/Commands/IngestJournalPagesCommand.php) (`php artisan journal:ingest`) to catalog raw images into `journal_pages` with sequence ordering and page numbers.
    - **Database Architecture & Multi-Page Relationship Schema**:
      * Created migration [`database/migrations/2026_10_04_095534_create_journal_entries_and_pages_tables.php`](file:///home/gmroczek/git/fishing/database/migrations/2026_10_04_095534_create_journal_entries_and_pages_tables.php) establishing:
        - `journal_entries`: Centralized logbook entry with `entry_date`, `start_date`, `end_date`, `title`, `body_markdown`, `highlights`, `weather_summary`, `location_summary`, `template_type`, and `notes`.
        - `journal_pages`: Multi-page scan attachments (`journal_entry_id`, `page_number`, `sequence_order`, `filename`, `photo_path`, `raw_ocr_text`, `structured_metadata`).
        - `journal_entry_anglers` & `journal_entry_lakes`: Many-to-many pivot tables tagging crew members and visited waterways per entry.
      * Created Eloquent models [`JournalEntry`](file:///home/gmroczek/git/fishing/app/Models/JournalEntry.php) and [`JournalPage`](file:///home/gmroczek/git/fishing/app/Models/JournalPage.php) with full bi-directional relationships on [`Expedition`](file:///home/gmroczek/git/fishing/app/Models/Expedition.php), [`Angler`](file:///home/gmroczek/git/fishing/app/Models/Angler.php), and [`Lake`](file:///home/gmroczek/git/fishing/app/Models/Lake.php).
    - **Historical Integrity & Entity Tagging Engine**:
      * Implemented strict, exact full-name matching for anglers in [`app/Services/JournalTranscriptionService.php`](file:///home/gmroczek/git/fishing/app/Services/JournalTranscriptionService.php) to eliminate false historical tagging (e.g. historical nickname "Red Brauer" or relatives not mistakenly linking younger anglers like Simon Brauer).
      * Preserved clean historical independence: journal entries link to verified existing expeditions covering dates via [`ExpeditionDiscoveryService`](file:///home/gmroczek/git/fishing/app/Services/ExpeditionDiscoveryService.php) without synthesizing unverified trips or auto-assigning crews.
    - **Split-Screen High-Res Scan Zoom Viewer & Transcriptions UI**:
      * Created [`resources/views/journal/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/journal/index.blade.php) featuring live text search across titles, markdown bodies, highlights, and weather summaries, alongside year filters.
      * Created [`resources/views/journal/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/journal/show.blade.php) featuring a split-screen interactive high-resolution scan zoom viewer with multi-page thumbnail switching, verified markdown transcription, highlight callouts, weather telemetry, tagged crew members, and visited lakes.
      * Integrated **"Trip Journal & Cabin Logs"** card into the Expedition Dossier ([`resources/views/expedition/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/show.blade.php)).
      * Added "Trip Journals" navigation links in desktop sidebar and mobile navigation drawer ([`resources/views/layouts/app.blade.php`](file:///home/gmroczek/git/fishing/resources/views/layouts/app.blade.php)).
    - **Comprehensive Test Suite & Quality Assurance**:
      * Created [`tests/Feature/JournalControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/JournalControllerTest.php) and [`tests/Feature/ExpeditionDiscoveryServiceTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/ExpeditionDiscoveryServiceTest.php).
      * Verified entire test suite (**340 passing tests, 1,515 assertions**) with **0 failures** and **0 PHPStan errors (Level 5)**.
60. **Canadian Cabin Physical Handwritten Journal Complete Ingestion & Structured Transcription (100% Coverage)**:
    - **Total Ingestion of All 264 Physical Page Scans (`1327.jpg` to `1617.jpg`)**:
      * Structured, transcribed, and cataloged all 264 handwritten Canadian cabin journal page scans into **108 distinct, rich `JournalEntry` records** spanning 2006 through 2026.
      * Maintained 100% page link integrity: verified 264/264 `JournalPage` rows linked to parent entries with sequential page numbering, `is_processed = true`, and **0 unlinked pages**.
    - **Historical Integrity & Exact-Match Entity Resolution**:
      * Enforced strict domain invariant: `expeditions_id` maintained strictly as `null` on all created entries (zero unverified expedition synthesis).
      * Tagged registered `Angler` models in `journal_entry_anglers` (385 total angler-entry associations) via exact full-name matching.
    - **Safety & Verification**:
      * Created full Spatie database backup prior to execution (`fishing_backup_*.zip`).
      * Ingestion script executed via Laravel Sail transaction (`database/ingest_cabin_journals.php`).
      * Verified 0 unassigned pages, 0 unlinked records, and 100% database invariant compliance.
61. **Two-Way Synology NAS Synchronization for Cabin Journals & High-Res Scan Assets (P3.1)**:
    - **15-Model Two-Way Sync Matrix Integration**:
      * Added `JournalEntry` and `JournalPage` to the core model map and labels in [`NasSyncService.php`](file:///home/gmroczek/git/fishing/app/Services/NasSyncService.php) and [`SyncApiController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Api/v1/SyncApiController.php), expanding the two-way sync matrix to 15 total database models.
      * Integrated many-to-many pivot synchronization for journal crew members (`journal_entry_anglers`) and visited lakes (`journal_entry_lakes`) across push and pull sync payloads.
    - **Chunked Binary Media Streaming & SHA-256 Deduplication**:
      * Integrated `journal_pages` raw scan images (`storage/app/public/journals/raw/XXXX.jpg`) into the chunked `MediaSyncManager` pipeline.
      * Added automated SHA-256 hash calculation, batch verification (`/api/v1/sync/media/batch-verify`), chunked streaming upload/download (`/api/v1/sync/media/chunk`), and base64 payload fallback.
      * Enhanced `getMediaDiagnosticStatus()` in `NasSyncService` to monitor `journal_pages_count` and total media asset synchronization.
    - **Livewire Diagnostic Console**:
      * Updated [`SyncDiagnosticConsole.php`](file:///home/gmroczek/git/fishing/app/Livewire/Admin/SyncDiagnosticConsole.php) to support full 15-model matrix telemetry and batch state resolution.
    - **Automated Test Coverage**:
      * Created [`tests/Feature/NasSyncJournalTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/NasSyncJournalTest.php) verifying two-way push/pull orchestration, pivot tagging, chunked media validation, and REST API endpoints.
      * Updated [`tests/Feature/NasSyncServiceTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/NasSyncServiceTest.php) model matrix test assertions.
      * Verified entire test suite (**340 passing tests, 1,537 assertions**) with **0 failures** and **0 PHPStan errors**.
62. **Synology NAS MySQL & MariaDB Dump Configuration (P3.1)**:
    - **Configurable `mysqldump` / `mariadb-dump` Binary Path & Flags**:
      * Added `dump` configuration array with `array_filter` to `config/database.php` under both `mysql` and `mariadb` connections supporting `DUMP_BINARY_PATH`, `DUMP_TIMEOUT`, `DUMP_EXTRA_OPTIONS`, `DUMP_SKIP_SSL`, and `DUMP_SSL_FLAG`.
      * Configured `config/backup.php` databases to follow `env('DB_CONNECTION', 'mysql')` dynamically.
      * Added `DbDumperFactory::extend` in [`AppServiceProvider.php`](file:///home/gmroczek/git/fishing/app/Providers/AppServiceProvider.php) allowing native `mariadb-dump` via `DUMP_DRIVER=mariadb` while preserving standard `DB_CONNECTION=mysql` for Laravel PDO Eloquent queries.
      * Automatically enables `skip-ssl` credentials to resolve `TLS/SSL error: self-signed certificate in certificate chain` on containerized databases.
      * Automatically strips empty keys to prevent Spatie `DbDumperFactory` from invoking zero-argument dumper setter methods (`addExtraOption()`, `setDumpBinaryPath()`).
      * Eliminates `mysqldump: unknown variable 'column-statistics=0'`, deprecation exit failures, and `ArgumentCountError` on MariaDB/Synology NAS environments.
    - **Automated Test Coverage**:
      * Added `test_mysql_dump_configuration_is_defined`, `test_mariadb_dump_configuration_is_defined`, and `test_dump_driver_mariadb_extends_mysql_connection_dumper` in [`tests/Feature/SpatieBackupTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/SpatieBackupTest.php).
      * Verified all backup tests passing (17 tests, 69 assertions).
63. **Angler Achievement Badges & Gamification Engine (P3.1)**:
    - **1980s/90s Boy Scout Merit Badge System & Catalog Architecture**:
      * Built authentic embroidered patch artwork pipeline in [`public/images/badges/`](file:///home/gmroczek/git/fishing/public/images/badges/) and high-fidelity twill/stitch CSS/SVG fallback.
      * Generated all 42 authentic Boy Scout merit badge patches (100% catalog coverage with 1024x1024 master PNGs and 256x256 antialiased WebP assets): First Cast, Century Club, Around the Cabin, High Seas, Biologist, The Skunk, Walleye Stalker, Pike Hunter, Bronzeback Boss, First Release, Weathered Iron, Iron Logbook, Maverick, Touchdown, Goose, Pressure Drop, New Water Pioneer, Grand Slam, DEI Specialist, Master Angler, Walleye Maestro, Deep Cold Veteran, Going the Mile, Century Conservation, Guardian of Waters, The Nomad, Pathfinder, Decade on the Water, Voyageur, High Five, Tenth Strike, Quarter Century, Half Hundred, Tackle Box Sampler, Weekend Warrior, River Rat, Back-to-Back, Five-Season Veteran, Lake Hopper, Cross-Border Angler, River Steward, and Honor Roll Release.
      * Created database migrations and models [`Badge`](file:///home/gmroczek/git/fishing/app/Models/Badge.php) and [`AnglerBadge`](file:///home/gmroczek/git/fishing/app/Models/AnglerBadge.php) adhering to `HasUuidAndSyncTracking` and foreign key cascade rules.
      * Seeded complete master badge catalog via [`BadgeCatalogSeeder`](file:///home/gmroczek/git/fishing/database/seeders/BadgeCatalogSeeder.php) covering 42 badges across 11 categories, including `div_dei_specialist` (DEI Specialist: 4 distinct fish families).
    - **Gamification Engine & Historical Recalculation**:
      * Implemented [`BadgeEvaluatorService`](file:///home/gmroczek/git/fishing/app/Services/BadgeEvaluatorService.php) evaluating 17 rule types with transactional safety and context trigger generation.
      * Integrated [`EvaluateAnglerBadgesListener`](file:///home/gmroczek/git/fishing/app/Listeners/EvaluateAnglerBadgesListener.php) on `CatchLoggedEvent` for real-time unlock detection and session notifications.
      * Created `php artisan badges:recalculate` command ([`RecalculateBadgesCommand`](file:///home/gmroczek/git/fishing/app/Console/Commands/RecalculateBadgesCommand.php)) backfilling historical catch logs across 41 anglers with 301 awarded badges.
    - **Interactive Popover UI & Dedicated Merit Badge Sash Showcase (Option 1)**:
      * Enhanced [`meritBadge.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/meritBadge.blade.php) Blade component with a `size` prop (`'sm'`, `'md'`, `'lg'`, `'xl'`) dynamically adjusting twill borders, dimensions, icon scaling, and tier status pips.
      * Built dedicated [`meritBadgeSash.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/meritBadgeSash.blade.php) showcase component featuring `#merit-badge-sash` anchor, completion tally (X of 42 Earned), career points badge, tier trophy chips (Platinum, Gold, Silver, Bronze), reactive Alpine.js category filter bar (`activeCategory`), and a responsive grid (`grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6`) with `<x-meritBadge size="lg" />`, badge metadata, and award timestamps.
      * Modernized hero profile headers on both [`profile/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/profile/show.blade.php) and [`angler/profile.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/profile.blade.php) replacing the cluttered full rack with Option 1: a compact single-row "Honor Roll" preview (`X Badges · Y Pts` summary chip + top 5 highest-tier badges + `+N more →` toggle button).
      * Integrated bidirectional Alpine.js toggle behavior (`showSash`): clicking either the summary badge pill or the `+N more` button smoothly toggles the Sash showcase open/closed with rotating indicator chevrons, dynamic label changes (`Hide Sash ↑`), smooth scrolling (`$nextTick`), and a dedicated "Hide Sash" collapse button inside the showcase header.
    - **Automated Test Coverage & Static Analysis**:
      * Updated [`tests/Feature/AnglerMeritBadgeTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/AnglerMeritBadgeTest.php) adding test coverage for `<x-meritBadgeSash>` rendering, telemetry calculations, category pills, and tier badges.
      * Passed Larastan static analysis level 5 with zero errors (`[OK] No errors` across 153 files).
      * Verified entire test suite (**352 passing tests, 1,600 assertions**) with **0 failures**.

64. **Runtime & Infrastructure Upgrades (PHP 8.2.35 Security Release)**:
    - **Local Sail Environment**:
      * Upgraded PHP packages inside the Sail development container to **PHP 8.2.35** (`8.2.35-1+ubuntu24.04.1+deb.sury.org+1`).
      * Verified CLI runtime: `PHP 8.2.35 (cli) (built: Oct 21 2026 14:30:30) (NTS)` with OPcache and Xdebug `v3.5.0`.
    - **Synology NAS Production Environment**:
      * Pinned base image to `php:8.2.35-fpm-alpine` in both [`synology-nas-deploy/Dockerfile.nas`](file:///home/gmroczek/git/fishing/synology-nas-deploy/Dockerfile.nas) and [`synology-nas-deploy/Dockerfile`](file:///home/gmroczek/git/fishing/synology-nas-deploy/Dockerfile).
      * Updated deployment configuration documentation in [`README_NAS.md`](file:///home/gmroczek/git/fishing/synology-nas-deploy/README_NAS.md) and [`SYNOLOGY_NAS_DEPLOYMENT.md`](file:///home/gmroczek/git/fishing/synology-nas-deploy/SYNOLOGY_NAS_DEPLOYMENT.md).

</details>

### Recent Completed Milestones (#65–#88)

65. **Security Maintenance & Dependency Hygiene (P1.3)**:
    - **NPM Vulnerability Remediation**:
      * Ran `npm audit fix` resolving 5 vulnerabilities across `axios`, `vite`, `follow-redirects`, `nanoid`, and `source-map-js`.
      * Verified `npm audit` returns 0 vulnerabilities.
      * Recompiled production assets via `npm run build` using Vite v6.4.5.
    - **Composer Dependency Upgrades**:
      * Updated direct dependencies: `laravel/framework` to 12.70.1, `larastan/larastan` to 3.13.2, `doctrine/dbal` to 4.5.0, `laravel/boost` to 2.10.3, and `mallardduck/blade-lucide-icons` to 2.0.33.
      * Upgraded `livewire/livewire` to 4.4.8 resolving security advisory PKSA-xhv3-nr94-h8db.
      * Audited PHP packages via `composer audit`: 0 security vulnerability advisories found.
    - **Container Security & PHP Runtime**:
      * Confirmed Sail container runs **PHP 8.2.35**, immune to the recent CVSS 9.2 "PHP2Shell" RCE vulnerabilities (CVE-2026-109618, CVE-2026-109619).
      * Updated all remaining container PHP packages (`php8.2-xdebug`, `php8.2-swoole`, `php8.2-mongodb`) to latest builds.

66. **Self-Service Password Reset Flow & Admin User Password Management (P1.2)**:
    - **Self-Service Authentication Routes & Views**:
      * Registered guest password reset routes in [`routes/web.php`](file:///home/gmroczek/git/fishing/routes/web.php): `password.request`, `password.email`, `password.reset`, and `password.update` backed by [`ForgotPasswordController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Auth/ForgotPasswordController.php) and [`ResetPasswordController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Auth/ResetPasswordController.php).
      * Activated "Forgot Password?" entrypoint on [`login.blade.php`](file:///home/gmroczek/git/fishing/resources/views/auth/login.blade.php).
      * Styled [`email.blade.php`](file:///home/gmroczek/git/fishing/resources/views/auth/passwords/email.blade.php) and [`reset.blade.php`](file:///home/gmroczek/git/fishing/resources/views/auth/passwords/reset.blade.php) with modern Tailwind tokens and Lucide iconography.
    - **Admin Password Management Tooling (`/admin/users`)**:
      * Added `resetUserPassword()` action to [`AdminController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Admin/AdminController.php) and route `admin.users.reset-password`.
      * Supported 3 administrative actions: `reset_link` (instant cryptographic reset URL), `temporary_password` (generates and hashes a 12-character secure temporary password), and `email_link` (dispatches reset notification to user's inbox).
      * Added an Alpine.js Reset dropdown to each user row in [`generic-data-table.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/components/generic-data-table.blade.php).
      * Added an interactive credentials banner with 1-click clipboard copy to [`resources/views/admin/users/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/admin/users/index.blade.php) supporting both NAS network URLs and localhost URLs.
67. **`/fish` Directory View Unification & Reactive Encapsulation (P1.1)**:
    - **Reactive Livewire Directory Component (`FishDirectory`)**:
      * Created [`app/Livewire/Directory/FishDirectory.php`](file:///home/gmroczek/git/fishing/app/Livewire/Directory/FishDirectory.php) encapsulating both **Grid View** and **Table View** into a single reactive Livewire component with instant DOM morphing.
      * Unified live search input (`wire:model.live.debounce.300ms="search"`), matching on species names and taxonomic family classifications.
      * Built reactive Biological Family Filter Pills with species tally badges; clicking pills toggles filtering instantly with sub-second Livewire response and without reloading the page.
      * Fully eliminated the dual pagination artifact where legacy Blade pagination (`$fishes->links()`) rendered beneath the table pagination.
      * Provided synchronized column sorting in Table View across species name, family, total logged catches, longest record, and heaviest record.
      * Synchronized view mode, search, family, sort order, and page state into browser URL history (`view`, `family`, `search`, `sort_by`, `sort_order`).
    - **View & Controller Optimization**:
      * Refactored [`app/Http/Controllers/FishController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/FishController.php) `index` method to avoid redundant database pagination, supplying clean overview telemetry to the hero section.
      * Updated [`resources/views/fish/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/fish/index.blade.php) to embed `@livewire('directory.fish-directory')`.
      * Formatted length and weight metrics (`+ 0`) to cleanly strip trailing database decimal zeros (`54.5″` instead of `54.50″`).
    - **Automated Test Coverage & Static Analysis**:
      * Created [`tests/Feature/FishDirectoryLivewireTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/FishDirectoryLivewireTest.php) verifying view mode switching (grid/table), search filtering, biological family pill toggling, column sorting, filter clearing, and telemetry metrics.
      * Verified all existing controller tests in [`tests/Feature/FishBreedControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/FishBreedControllerTest.php) and [`tests/Feature/GenericDataTableLivewireTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/GenericDataTableLivewireTest.php) pass cleanly.
      * Passed Larastan static analysis level 5 with zero errors (`[OK] No errors` across 154 files).
      * Verified full test suite (**367 passing tests, 1,657 assertions**) with **0 failures**.
68. **Interactive JavaScript Telemetry Visualizations (Chart.js & Livewire/Alpine) (P2.5)**:
    - **Modular Alpine.js + Blade Component Architecture**:
      * Engineered dedicated `<x-chart :type="$type" :data="$data" :options="$options" :centerText="$centerText" :height="$height" />` Blade wrapper in [`resources/views/components/chart.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/chart.blade.php) equipped with `wire:ignore` for Livewire 3 DOM morphing resilience.
      * Built Alpine component `telemetryChart` in [`resources/js/charts/telemetry-chart.js`](file:///home/gmroczek/git/fishing/resources/js/charts/telemetry-chart.js) managing Chart.js lifecycle, canvas garbage collection on unmount, and dynamic theme switching via MutationObserver on `<html class="dark">`.
      * Designed Telemetry v2 design tokens and color resolvers in [`resources/js/charts/theme.js`](file:///home/gmroczek/git/fishing/resources/js/charts/theme.js), including custom `centerText` doughnut plugin in [`resources/js/charts/plugins/center-text.js`](file:///home/gmroczek/git/fishing/resources/js/charts/plugins/center-text.js).
    - **Species Ratio Interactive Doughnut Modernization**:
      * Replaced static CSS `conic-gradient` elements in [`expedition/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/show.blade.php), [`profile/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/profile/show.blade.php), and [`angler/profile.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/profile.blade.php) with interactive, hardware-accelerated doughnut charts featuring slice hover expansion and center cutout metrics (`X Species · Y Catches`).
    - **Cadence & Monthly Volume Bar Charts**:
      * Replaced manual flexbox percentage divs in [`expedition/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/show.blade.php) (Daily Catch Cadence with peak day highlights), [`angler/stats.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/stats.blade.php) (12-Month Logbook Distribution), and [`fish/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/fish/show.blade.php) (Species Seasonal Activity Curve) with animated Chart.js bar charts.
    - **Tactical Barometric Pressure vs Catch Velocity Dual Y-Axis Spline/Bar Chart**:
      * Extended [`CatchTelemetryService.php`](file:///home/gmroczek/git/fishing/app/Services/CatchTelemetryService.php) to aggregate catches and mean length across 5 atmospheric pressure bands.
      * Integrated dual Y-axis Chart.js bar/spline visualization on [`record/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/record/index.blade.php) correlating pressure drops with bite velocity.
    - **Angler Multi-Skill Radar**:
      * Extended [`AnglerStatsController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Angler/AnglerStatsController.php) to calculate normalized 5-axis crew comparison metrics (Volume, Lunker Max, C&R Rate, Species Diversity, Active Waters) rendered as an interactive radar chart in [`angler/stats.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/stats.blade.php).
    - **Automated Verification**:
      * Added unit and feature tests in [`CatchTelemetryServiceTest.php`](file:///home/gmroczek/git/fishing/tests/Unit/CatchTelemetryServiceTest.php) and verified controller chart view responses.
69. **Interactive Overlapping Merit Badge Carousel (`@livewire('components.merit-badge-carousel')`)**:
    - **Livewire 3 Component Architecture (`MeritBadgeCarousel.php`)**:
      * Created [`app/Livewire/Components/MeritBadgeCarousel.php`](file:///home/gmroczek/git/fishing/app/Livewire/Components/MeritBadgeCarousel.php) supporting dynamic data ingestion via `$badges` collection/array or `$angler` model/ID.
      * Built lightweight computed DTO normalization (`#[Computed]`) avoiding heavy Eloquent model serialization over the wire.
      * Added flexible layout support via `:boxed="false"` (for seamless integration inside hero banners) and `:showHeader="false"` (to suppress nested titles/action bars).
      * Handled tier styling, points tallying, awarded dates, trigger summaries, and overflow slice calculations (`$maxVisible`).
    - **Blade & Alpine.js View Layer (`merit-badge-carousel.blade.php`)**:
      * Engineered [`resources/views/livewire/components/merit-badge-carousel.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/components/merit-badge-carousel.blade.php) with `wire:ignore.self` and immutable `wire:key` item bindings for DOM morphing resilience.
      * Solved hit-box jitter and mouse hysteresis loops via a two-tier DOM architecture: stationary hit-box layout anchors with decoupled, GPU-accelerated inner visual presenters (`transform-gpu will-change-transform pointer-events-none`).
      * Enhanced `size="lg"` dimensions to large, crisp circular badges (`w-16 h-16 md:w-20 md:h-20 lg:w-[86px] lg:h-[86px]`) with calibrated overlap (`-ml-5 md:-ml-7 lg:-ml-8`) and wide curtain shifts (`+48px`).
      * Removed synthetic CSS circle borders, black rings, and corner tier pip dots, allowing badge graphics to fill the circular area 100% with unobstructed embroidered patch artwork.
      * Implemented smooth "curtain expansion effect": items to the left shift left, items to the right shift right, and active item scales up (`1.25x`), lifts vertically (`-12px`), and elevates to `z-50` with high-dimensional drop shadows.
      * **Continuous Mouse Scrolling & Scrubbing**:
        - Integrated bidirectional edge auto-scroll scrubbing driven by mouse position zones and smooth `requestAnimationFrame`.
        - Added mouse wheel horizontal scrolling translation (`@wheel.prevent="handleWheel($event)"`).
        - Implemented intuitive grab-and-drag panning across the track (`mousedown`, `mousemove`, `mouseup`).
        - Displays the full earned badge collection continuously without arbitrary truncation or forcing users into separate cards.
        - Fully eliminated native browser scrollbars cross-browser using `.no-scrollbar` in `resources/css/app.css`, scoped `.merit-scroll-track` CSS rules, and inline styling.
      * **Dynamic Merit Badge Telemetry Inspector Strip**:
        - Streamlined inspector telemetry into a sleek, ultra-compact single-line row displaying **Title**, **Points pill** (`+X pts`), and **Awarded Date** (`Awarded M j, Y`).
        - Drastically reduced vertical gap and component height: tightened `scrollTrack` padding from `py-4` to `pt-2.5 pb-0.5`, reduced top margin to `mt-1`, and shrunk inspector padding to `py-1.5 px-3`.
        - Isolated JSON dataset and methods into a dedicated `window.meritBadgeCarousel` controller function encoded with `JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT`.
        - Direct DOM elements pre-rendered on the server, guaranteeing immediate visibility and instantaneous reactivity on hover.
        - Removed `overflow-hidden` on hero center column wrappers in [`resources/views/angler/profile.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/profile.blade.php) and [`resources/views/profile/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/profile/show.blade.php) to prevent clipping.
      * **Interactive Full Badge & Catch Photo Modal Window**:
        - Implemented an accessible modal window teleported to `body` (`<template x-teleport="body">`), triggered by selecting any carousel badge (click or `Enter`/`Space`) or clicking the inspector strip.
        - Displays a large, full-size merit badge patch (112px on desktop) enveloped in an ambient radial glow matched to the badge's tier (Platinum, Gold, Silver, Bronze).
        - Rich badge metadata: Name, category chip, tier pill, points pill (`+X pts`), index counter (`#X of Y`), and complete description lore.
        - Scouting criteria & trigger context: Displays the exact qualification criteria (`trigger_summary`), award date (`Awarded M j, Y`), and angler attribution.
        - **Qualifying Catch Photo & Telemetry Showcase**: If the earned badge is linked to a catch record with an uploaded photo, displays the full catch photograph with dark-glass telemetry overlay (species, length in inches, and waterbody).
        - Direct action button to navigate to the associated catch record (`/record/{id}`).
        - Modal navigation: Includes Previous / Next buttons for cycling through earned badges within the modal, keyboard navigation (`ArrowLeft`, `ArrowRight`, `Escape`), and backdrop click-to-close with smooth enter/leave transitions.
        - Drag-distance guard (>6px) ensuring panning/scrubbing gestures do not trigger accidental modal openings.
      * Full accessibility and keyboard navigation (`ArrowLeft`, `ArrowRight`, `Escape`) with focus-trap protection.
    - **Target View Integrations & Hero Header Modernization**:
      * **Angler Profile (`/angler/{id}`)**: Refactored the hero header card in [`resources/views/angler/profile.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/profile.blade.php) to embed the expanded `size="lg"` continuous carousel directly into the center horizontal span, alongside avatar, name, telemetry subtitle, and points badge. Eliminated the redundant 5-badge preview and removed the lower standalone carousel card.
      * **User Profile (`/profile`)**: Mirrored the hero banner modernization in [`resources/views/profile/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/profile/show.blade.php).
      * **Expedition Cleanliness**: Confirmed merit badges belong to anglers rather than trips; removed carousel from [`resources/views/expedition/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/show.blade.php).
    - **Automated Verification**:
      * Updated [`tests/Feature/Livewire/MeritBadgeCarouselTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/Livewire/MeritBadgeCarouselTest.php) with 12 feature tests (53 assertions) covering empty states, collection props, angler binding, unboxed hero header mode, telemetry inspector strips, modal window teleportation markup, and catch photo / telemetry extraction.
      * Verified related controller regression suites pass cleanly (21 passed, 67 assertions across `AnglerControllerTest`, `ProfileControllerTest`, and `ExpeditionControllerTest`).
      * Verified Vite production bundle compilation via `./vendor/bin/sail npm run build` (built cleanly in 2.25s).

70. **Two-Way Synology NAS Synchronization for Merit Badges & Awarded Angler Badges (P3.1)**:
    - **17-Model Two-Way Sync Matrix Integration**:
      * Expanded the synchronization engine from 15 models to all 17 database models by adding `Badge` (`badges`) and `AnglerBadge` (`angler_badges`) into [`NasSyncService.php`](file:///home/gmroczek/git/fishing/app/Services/NasSyncService.php) and [`SyncApiController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Api/v1/SyncApiController.php).
      * Resolved the root cause of merit badges missing on the Synology NAS instance: 42 catalog badges and 301 awarded badges were queued locally with `pending_upstream` but were omitted from the sync serialization maps.
      * Enforced dependency ordering in `$modelMap` ensuring `badges` and prerequisite models (`anglers`, `records`, `expeditions`) sync before dependent `angler_badges` pivot records.
    - **Cross-Instance Resilience & Integrity Protection**:
      * Added `awarded_at` datetime parsing across push and pull ingestion pipelines.
      * Implemented fallback slug-based resolution (`$itemData['slug']`) for `badges` and composite key resolution (`['anglers_id', 'badge_id']`) for `angler_badges` to prevent duplicate key constraint violations when databases are seeded independently with different UUIDs.
      * Attached `badge_slug` metadata in `angler_badges` sync payloads, allowing target instances to automatically resolve matching local badge primary keys.
      * Protected existing records during sync by unsetting incoming `id` from update attributes to ensure existing primary keys remain immutable.
    - **Automated Test Coverage**:
      * Updated detailed model matrix assertions in [`tests/Feature/NasSyncServiceTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/NasSyncServiceTest.php) for all 17 models and added `it_syncs_badges_and_awarded_angler_badges_two_ways`.
      * Added `admin_can_push_and_pull_badges_and_angler_badges` in [`tests/Feature/NasSyncApiTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/NasSyncApiTest.php).
      * Updated `nas-sync-architect` skill and `.ai/rules/nas-sync.md` to reflect 17 synchronized database models.
      * Verified entire test suite passing: **383 passed (1,743 assertions)** with 0 failures and 0 errors.

71. **Wave 1 Architecture Standardization, `AnglerTelemetryService` Extraction & Query Consolidation (P2.8, P2.9, P2.10)**:
    - **`AnglerTelemetryService` Extraction & N+1 Elimination**:
      * Created [`app/Services/AnglerTelemetryService.php`](file:///home/gmroczek/git/fishing/app/Services/AnglerTelemetryService.php) unifying ~180 lines of duplicated career statistics, personal best calculations, MVP lure/peak month/top waters telemetry, species breakdowns, and normalized trophy rankings across [`ProfileController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/ProfileController.php) and [`AnglerProfileController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Angler/AnglerProfileController.php).
      * Replaced the N+1 per-species personal best loop (`$speciesPbs`) with a single `joinSub` aggregation query and removed unused full-table `$records` / `$anglerRecords` queries from both profile controllers.
      * Wired interactive `@click="$dispatch('toggle-merit-sash')"` toggle onto the hero header Points pill in [`angler/profile.blade.php`](file:///home/gmroczek/git/fishing/resources/views/angler/profile.blade.php) and [`profile/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/profile/show.blade.php) so `<x-meritBadgeSash>` can be expanded on demand.
    - **Action Class Standardization (`UpdateCatchRecordAction`, `CreateLakeAction`, `UpdateLakeAction`)**:
      * Created [`app/Actions/Records/UpdateCatchRecordAction.php`](file:///home/gmroczek/git/fishing/app/Actions/Records/UpdateCatchRecordAction.php) wrapping catch updates and [`ProcessPhotoUploadAction`](file:///home/gmroczek/git/fishing/app/Actions/Media/ProcessPhotoUploadAction.php) attachments inside a database transaction, and dispatching [`CatchLoggedEvent`](file:///home/gmroczek/git/fishing/app/Events/CatchLoggedEvent.php) when catch metrics change.
      * Created [`app/Actions/Lakes/CreateLakeAction.php`](file:///home/gmroczek/git/fishing/app/Actions/Lakes/CreateLakeAction.php) and [`app/Actions/Lakes/UpdateLakeAction.php`](file:///home/gmroczek/git/fishing/app/Actions/Lakes/UpdateLakeAction.php) centralizing coordinate persistence and automated GIS fishing zone detection (`GeoZoneDetector::detectZone()`).
      * Refactored [`RecordController@update`](file:///home/gmroczek/git/fishing/app/Http/Controllers/RecordController.php), [`LakeController@store`](file:///home/gmroczek/git/fishing/app/Http/Controllers/LakeController.php), and [`LakeController@update`](file:///home/gmroczek/git/fishing/app/Http/Controllers/LakeController.php) into thin HTTP coordinators.
    - **Lake Show, Catch Directory & Weather Hydration Query Optimization**:
      * Consolidated separate count, distinct visit, and distinct angler queries in [`LakeController@show`](file:///home/gmroczek/git/fishing/app/Http/Controllers/LakeController.php) into a single aggregate query, eager-loaded `['fishBreed', 'angler']` on `$longest` and `$fattest`, and removed unused `$stats` / `$nearbyLakes` queries from `show()`.
      * Added [`Record::hydrateDailyWeatherForCollection()`](file:///home/gmroczek/git/fishing/app/Models/Record.php) and wired it into [`GenericDataTable.php`](file:///home/gmroczek/git/fishing/app/Livewire/Components/GenericDataTable.php) and [`RecordController@show`](file:///home/gmroczek/git/fishing/app/Http/Controllers/RecordController.php), replacing unbounded `lake.dailyWeather` eager-loading with targeted `(lakes_id, DATE(caught))` batch hydration and eliminating duplicate pre-Livewire queries in `RecordController@directory`.
    - **Static Analysis & Automated Verification**:
      * Resolved 15 PHPStan Level 5 warnings across `MeritBadgeCarousel`, `AnglerStatsController`, and `GenericDataTable` down to **0 errors across 159 files**.
      * Added unit and feature tests in [`tests/Feature/P0ArchitectureRefactoringTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/P0ArchitectureRefactoringTest.php).
      * Verified full test suite passing: **387 passed (1,765 assertions)** with 0 failures and 0 PHPStan errors.

72. **Runtime & Infrastructure Security Upgrades (PHP 8.2.36 & NGINX 1.30.7 — Nov 2026 RCE Mitigations)**:
    - **Local Sail Environment**:
      * Rebuilt `sail-8.2/app` cleanly (`./vendor/bin/sail build --no-cache`) with **PHP 8.2.36** (`8.2.36-2+debsuryorg24.04.1+php+1`), remediating the November 2026 PHP RCE wave (`CVE-2026-126714`, `CVE-2026-115560`, `CVE-2026-129289`, `CVE-2026-129496`, `CVE-2026-129481`, `CVE-2026-129474`).
      * Verified CLI runtime: `PHP 8.2.36 (cli) (built: Nov 18 2026 15:43:40) (NTS)` with Zend OPcache `v8.2.36` and Xdebug `v3.5.3`.
    - **Synology NAS Production Environment**:
      * Upgraded base image to `php:8.2.36-fpm-alpine` in both [`synology-nas-deploy/Dockerfile.nas`](file:///home/gmroczek/git/fishing/synology-nas-deploy/Dockerfile.nas) and [`synology-nas-deploy/Dockerfile`](file:///home/gmroczek/git/fishing/synology-nas-deploy/Dockerfile), and added defense-in-depth `/usr/local/etc/php/conf.d/security.ini` (`session.upload_progress.enabled = Off`, `zend.exception_ignore_args = On`, `expose_php = Off`).
      * Pinned `webserver` in [`synology-nas-deploy/docker-compose.yml`](file:///home/gmroczek/git/fishing/synology-nas-deploy/docker-compose.yml) from floating `nginx:alpine` to **`nginx:1.30.7-alpine`** to remediate the November 2026 NGINX2Root RCE advisories (`CVE-2026-123007`, `CVE-2026-123633`).
      * Updated deployment documentation in [`README_NAS.md`](file:///home/gmroczek/git/fishing/synology-nas-deploy/README_NAS.md) and [`SYNOLOGY_NAS_DEPLOYMENT.md`](file:///home/gmroczek/git/fishing/synology-nas-deploy/SYNOLOGY_NAS_DEPLOYMENT.md).
      * Verified `Dockerfile.nas` container build locally (`PHP 8.2.36 (built: Nov 19 2026 14:44:51)` and hardened ini directives active).
    - **Automated Test Coverage & Static Analysis**:
      * Passed Larastan static analysis level 5 with zero errors (`[OK] No errors` across 159 files).
      * Passed full PHPUnit test suite on PHP 8.2.36 (**387 passed, 1,765 assertions**) with **0 failures**.

73. **Dependabot & Composer/npm Security Patches + NAS Deploy Sync Fix**:
    - **npm Lockfile (`package-lock.json`)**:
      * Resolved High-severity Dependabot alert (`GHSA-mrwp-f3q8-3g9p`) by upgrading `follow-redirects` from `1.16.1` to `1.16.3` via `npm audit fix` (**0 vulnerabilities**).
      * Rebuilt production Vite bundle cleanly (`public/build/`).
    - **Composer Lockfile (`composer.lock`)**:
      * Upgraded `laravel/framework` (`v12.70.1` → `v12.73.0`) addressing `CVE-2026-128083` (`GHSA-63hm-g96r-2m2q`).
      * Upgraded `symfony/*` components (`v7.4.17–21` → `v7.4.22–23`) addressing 8 Symfony security advisories (`GHSA-5mx8-mwrp-5693`, `CVE-2026-121619`, `CVE-2026-118514`, `GHSA-3h27-hjv7-fqjx`, `CVE-2026-123339`, `CVE-2026-45070`, `CVE-2026-118516`, `CVE-2026-123792`), bringing `composer audit` to **0 advisories**.
    - **Synology NAS Deploy Script Fix**:
      * Updated [`synology-nas-deploy/update_nas.sh`](file:///home/gmroczek/git/fishing/synology-nas-deploy/update_nas.sh) and [`update_nas.sh`](file:///home/gmroczek/git/fishing/update_nas.sh) to sync both `Dockerfile.nas` and `Dockerfile` into the NAS project root on deploy so `docker-compose.yml` never builds against a stale `Dockerfile.nas`.
    - **Automated Verification**:
      * Passed `composer audit` (0 advisories) and `npm audit` (0 vulnerabilities).
      * Passed Larastan static analysis level 5 with zero errors (`[OK] No errors` across 159 files).
      * Passed full PHPUnit test suite (**387 passed, 1,765 assertions**) with **0 failures**.

74. **Zero-SSH Test-Gated Pull Deployment Migration & PHP 8.3.37 Runtime Alignment (P3.1)**:
    - **GitHub Actions Test-Gated Promotion (`.github/workflows/deploy-synology.yml`)**:
      * Removed `appleboy/ssh-action` and all legacy NAS SSH secrets (`NAS_HOST`, `NAS_PORT`, `NAS_USER`, `NAS_SSH_KEY`, `NAS_PROJECT_PATH`).
      * Replaced the `deploy` job with a test-gated `promote` job (`needs: test`, `permissions: contents: write`, `concurrency: promote-production`) using the built-in `GITHUB_TOKEN` to safely create or fast-forward `refs/heads/production` without re-triggering CI.
    - **Synology NAS Pull Deployment & Permission Hardening (`synology-nas-deploy/`)**:
      * Refactored [`synology-nas-deploy/update_nas.sh`](file:///home/gmroczek/git/fishing/synology-nas-deploy/update_nas.sh) (and delegated root [`update_nas.sh`](file:///home/gmroczek/git/fishing/update_nas.sh)) to target `origin/production` by default (overridable via arg/`DEPLOY_BRANCH`), detect infra diffs (`Dockerfile.nas`, `Dockerfile`, `docker-compose.yml`, `nginx.conf`) to rebuild containers or validate/reload Nginx in-place, preserve the full Laravel deploy flow (`composer install --no-dev`, `optimize:clear`, pre-migration `backup:run`, `migrate --force`, `storage:link`, cache clears), and tighten `storage/` and `bootstrap/cache/` permissions from `777` to `www-data:www-data` (`775` dirs / `664` files).
      * Created [`synology-nas-deploy/poll_nas_deploy.sh`](file:///home/gmroczek/git/fishing/synology-nas-deploy/poll_nas_deploy.sh) for DSM Task Scheduler (every 2–5 min) with exclusive locking (`flock` + atomic `mkdir` stale-lock fallback and `EXIT` trap), silent no-op checks, and size-bounded rotating timestamped logs (`storage/logs/nas-deploy.log`).
      * Updated [`synology-nas-deploy/SYNOLOGY_NAS_DEPLOYMENT.md`](file:///home/gmroczek/git/fishing/synology-nas-deploy/SYNOLOGY_NAS_DEPLOYMENT.md) and [`synology-nas-deploy/README_NAS.md`](file:///home/gmroczek/git/fishing/synology-nas-deploy/README_NAS.md) with DSM Task Scheduler setup, log inspection, rollback procedure, private-repo fine-grained PAT notes, and the Post-Cutover Security Decommission Checklist.
    - **PHP 8.3.37 Alignment Across CI, Local Sail & NAS Production**:
      * Upgraded [`synology-nas-deploy/Dockerfile.nas`](file:///home/gmroczek/git/fishing/synology-nas-deploy/Dockerfile.nas) and [`synology-nas-deploy/Dockerfile`](file:///home/gmroczek/git/fishing/synology-nas-deploy/Dockerfile) to `php:8.3.37-fpm-alpine` (adding `mariadb-client`, `mariadb-connector-c`, and `/etc/my.cnf.d/client.cnf` with `ssl-verify-server-cert=0` and `no-tablespaces` so Spatie `backup:run --only-db` dumps MySQL 8.0 cleanly) and local Sail ([`docker-compose.yml`](file:///home/gmroczek/git/fishing/docker-compose.yml)) to `sail-8.3/app`, matching CI (`php-version: '8.3'`).
    - **Automated Verification**:
      * Verified `bash -n`, GitHub Actions YAML schema, and a 9-scenario simulated deploy suite (silent no-op, normal deploy, idempotency, Nginx reload + inode preservation, container rebuild ordering, failure logging + lock release on both `flock` and `mkdir`, stale-lock cleanup, log rotation, and concurrent lock contention).
      * Verified `Dockerfile.nas` build locally (`PHP 8.3.37`, OPcache, and hardened `security.ini` directives active).
      * Passed Larastan Level 5 with **0 errors across 159 files** on PHP 8.3.37.
      * Passed full PHPUnit test suite on Sail PHP 8.3.37 (**387 passed, 1,765 assertions**) with **0 failures**.

75. **Wave 1 Critical Security Hardening (S1–S4: API Auth, Upload & Nginx Lockdown, Livewire Property Locking & Persistent Middleware)**:
    - **S1 — Authenticated `/api/v1/*` Endpoints**:
      * Added `'api.session'` middleware group (`EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`, `VerifyCsrfToken`, `auth`) in [`app/Http/Kernel.php`](file:///home/gmroczek/git/fishing/app/Http/Kernel.php) and protected all non-sync `/api/v1/*` routes in [`routes/api.php`](file:///home/gmroczek/git/fishing/routes/api.php) while keeping `/api/v1/sync/*` stateless for Bearer-token `sync:nas`.
      * Updated [`Authenticate.php`](file:///home/gmroczek/git/fishing/app/Http/Middleware/Authenticate.php) to return `null` (JSON `401`) for `/api/*` and JSON requests, enforced `auth()->check()` in `StoreRecordRequest` / `UpdateRecordRequest`, and added `credentials: 'same-origin'` + `Accept: application/json` to all browser `fetch()` callers.
    - **S2 — Upload Validation, MIME Extension Enforcement & Nginx Script Lockdown**:
      * Added raster image validation rules (`photos`, `photos.*`, `avatar`) to [`StoreRecordRequest.php`](file:///home/gmroczek/git/fishing/app/Http/Requests/StoreRecordRequest.php), [`UpdateRecordRequest.php`](file:///home/gmroczek/git/fishing/app/Http/Requests/UpdateRecordRequest.php), [`UpdateAnglerRequest.php`](file:///home/gmroczek/git/fishing/app/Http/Requests/UpdateAnglerRequest.php), and [`UpdateAnglerAvatarRequest.php`](file:///home/gmroczek/git/fishing/app/Http/Requests/UpdateAnglerAvatarRequest.php) (excluding `svg`).
      * Hardened [`ProcessPhotoUploadAction.php`](file:///home/gmroczek/git/fishing/app/Actions/Media/ProcessPhotoUploadAction.php) and [`AnglerController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Angler/AnglerController.php) to derive stored extensions strictly from MIME detection (`$file->extension()`) against a raster allowlist (`jpg`, `jpeg`, `png`, `webp`, `gif`).
      * Locked down [`synology-nas-deploy/nginx.conf`](file:///home/gmroczek/git/fishing/synology-nas-deploy/nginx.conf) to serve `/storage/` strictly as static files, execute FastCGI **only** on `location = /index.php`, reject all other `.php` paths (`404`), disable `server_tokens`, and deny hidden dotfiles except `/.well-known`.
    - **S3 — Livewire `GenericDataTable` & `FishDirectory` Hardening**:
      * Locked all 16 server-configured properties on [`GenericDataTable.php`](file:///home/gmroczek/git/fishing/app/Livewire/Components/GenericDataTable.php) with `#[Locked]`, enforced strict `ALLOWED_MODELS` and per-model `ALLOWED_SCOPES` allowlists, admin-gated `User::class` and `onlyTrashed`, validated sort/filter column identifiers, and clamped `perPage` (`5–100`) on both `GenericDataTable` and [`FishDirectory.php`](file:///home/gmroczek/git/fishing/app/Livewire/Directory/FishDirectory.php).
    - **S4 — Livewire `PersistentMiddleware` & Component Action Authorization**:
      * Registered `Authenticate::class` and `IsAdmin::class` via `Livewire::addPersistentMiddleware(...)` in [`AppServiceProvider.php`](file:///home/gmroczek/git/fishing/app/Providers/AppServiceProvider.php).
      * Fixed null-safety and added JSON/Livewire `403` handling in [`IsAdmin.php`](file:///home/gmroczek/git/fishing/app/Http/Middleware/IsAdmin.php), and enforced explicit auth/admin checks in [`SyncDiagnosticConsole.php`](file:///home/gmroczek/git/fishing/app/Livewire/Admin/SyncDiagnosticConsole.php), [`QuickCatchModal.php`](file:///home/gmroczek/git/fishing/app/Livewire/Modals/QuickCatchModal.php), and [`LureCatalog.php`](file:///home/gmroczek/git/fishing/app/Livewire/Tacklebox/LureCatalog.php).
    - **Automated Verification**:
      * Added 10 comprehensive regression tests in [`tests/Feature/SecurityWaveOneHardeningTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/SecurityWaveOneHardeningTest.php) and verified `nginx -t` on `nginx:1.30.7-alpine`.
      * Passed Larastan Level 5 with **0 errors across 159 files** on PHP 8.3.37.
      * Passed full PHPUnit test suite on Sail PHP 8.3.37 (**397 passed, 1,809 assertions**) with **0 failures**.

76. **Wave 2 High-Severity Security Hardening (S5–S10: Dependency CVEs, Eloquent Policies, Invite/Sync/Backup Hardening & XSS Remediation)**:
    - **S5 — Composer Security Advisories Patched**:
      * Upgraded `laravel/framework` (`v12.73.0` → `v12.76.0`), `symfony/*` (`v7.4.22–23` → `v7.4.26`), `nesbot/carbon` (`3.15.0` → `3.15.2`), `guzzlehttp/guzzle` (`7.15.5` → `7.17.5`), `league/commonmark` (`2.10.4` → `2.10.11`), and `laravel/mcp` (`v1.1.1` → `v1.3.0`), eliminating all **7 High/Symfony advisories** (`CVE-2026-142610`, `CVE-2026-142612`, `CVE-2026-133743`, `CVE-2026-133751`, `CVE-2026-133755`, `CVE-2026-133746`, `CVE-2026-133754`) plus both Carbon CVEs (**0 High advisories remaining**).
    - **S6 — Eloquent Policies, IDOR Remediation & RESTful Route Binding**:
      * Created and registered 7 Policies in [`app/Policies/`](file:///home/gmroczek/git/fishing/app/Policies/) and [`AuthServiceProvider.php`](file:///home/gmroczek/git/fishing/app/Providers/AuthServiceProvider.php) (`RecordPolicy`, `PhotoPolicy`, `AnglerPolicy`, `ExpeditionPolicy`, `LakePolicy`, `LurePolicy`, `FishBreedPolicy`).
      * Wired `$this->authorize(...)` across `RecordController`, `PhotoController`, `AnglerController`, `ExpeditionController`, `LakeController`, `LureController` (including admin-only `importCatalog`), and `FishBreedController`; restricted `User` email listing and `angler.user_id` linking to admins; removed legacy parameterless `PUT /` routes in [`routes/web.php`](file:///home/gmroczek/git/fishing/routes/web.php) and `$request->id` route-binding overrides across all 6 edit forms/controllers.
    - **S7 — Invited Registration Email Binding & Single-Use Invalidation**:
      * Hardened [`AdminInviteController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Admin/AdminInviteController.php) to bind registration strictly to the signed query-string email (rejecting POST body overrides with `403`) and invalidate signed invite links after first consumption while preserving cross-machine laptop→NAS signed invites.
    - **S8 — NAS Sync API Media, Token & Log Hardening**:
      * Hardened [`SyncApiController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Api/v1/SyncApiController.php) to reject query-string `api_token` (header-only auth), fix the `auth('api')->user()` `Unknown column 'api_token'` crash on bad tokens, enforce allowed media directory prefixes (`photos/`, `avatars/`, `fish/`, `journals/`) and raster extensions (`jpg`, `jpeg`, `png`, `webp`, `gif`), validate `upload_id` and chunk bounds, and redact credentials/base64 payloads from error logs.
    - **S9 — Stored XSS Vectors & SVG Upload Removal**:
      * Configured `Str::markdown(..., ['html_input' => 'strip', 'allow_unsafe_links' => false])` in [`journal/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/journal/show.blade.php), replaced inline JS string interpolation in [`generic-data-table.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/components/generic-data-table.blade.php) with `data-confirm-message`, replaced `innerHTML` with DOM text nodes in [`map/explorer.blade.php`](file:///home/gmroczek/git/fishing/resources/views/map/explorer.blade.php), and removed `svg` from `StoreFishBreedRequest` and `UpdateFishBreedRequest`.
    - **S10 — AdminBackupController Disk Allowlist & Archive Path Check**:
      * Hardened [`AdminBackupController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Admin/AdminBackupController.php) to restrict `disk` via `Rule::in(config('backup.backup.destination.disks'))` and reject traversal/non-`.zip` archive paths.
    - **Automated Verification**:
      * Added 7 comprehensive security regression tests in [`tests/Feature/SecurityWaveTwoHardeningTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/SecurityWaveTwoHardeningTest.php).
      * Passed Larastan Level 5 with **0 errors across 166 files**.
      * Passed full PHPUnit test suite on Sail PHP 8.3.37 (**404 passed, 1,852 assertions**) with **0 failures**.

77. **Wave 1 & Wave 2 Security Completion & Synology NAS Operations (Auth Throttling, Security Headers, Database Queues & Automated Scheduler)**:
    - **Medium & Defense-in-Depth Security Hardening**:
      * Added brute-force rate limiting (`throttle:5,1` on `POST /login`, `/password/email`, `/password/reset`; `throttle:10,1` on `/register/invited`) in [`routes/web.php`](file:///home/gmroczek/git/fishing/routes/web.php).
      * Set `session.same_site` default to `'lax'` in [`config/session.php`](file:///home/gmroczek/git/fishing/config/session.php), defaulted Telescope disabled outside `local` in [`config/telescope.php`](file:///home/gmroczek/git/fishing/config/telescope.php), replaced wildcard `TrustProxies = '*'` with RFC1918/loopback subnets in [`TrustProxies.php`](file:///home/gmroczek/git/fishing/app/Http/Middleware/TrustProxies.php) and [`config/app.php`](file:///home/gmroczek/git/fishing/config/app.php).
      * Removed privileged fields (`type`, `id`, `sync_status`, `synced_at`) from `User::$fillable` ([`User.php`](file:///home/gmroczek/git/fishing/app/Models/User.php)), standardized `min:8` password length in `AdminQuickAddController` and `ResetPasswordController`, added HTTP security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`) to [`synology-nas-deploy/nginx.conf`](file:///home/gmroczek/git/fishing/synology-nas-deploy/nginx.conf), and excluded sensitive admin/sync/auth/livewire paths from Service Worker caching in [`public/sw.js`](file:///home/gmroczek/git/fishing/public/sw.js) (`fishinglog-v4`).
    - **Dependency Hygiene & Synology NAS Background Infrastructure**:
      * Declared `"livewire/livewire": "^4.0"` explicitly in [`composer.json`](file:///home/gmroczek/git/fishing/composer.json) (no longer solely transitive via `laravel/pulse`).
      * Added idempotent `jobs` and `failed_jobs` migrations, added `QUEUE_CONNECTION=sync` to [`phpunit.xml`](file:///home/gmroczek/git/fishing/phpunit.xml), queued [`FetchCatchWeatherListener.php`](file:///home/gmroczek/git/fishing/app/Listeners/FetchCatchWeatherListener.php) (`ShouldQueue`), and added `$timeout = 300` to [`SyncNasJob.php`](file:///home/gmroczek/git/fishing/app/Jobs/SyncNasJob.php).
      * Updated [`synology-nas-deploy/docker-compose.yml`](file:///home/gmroczek/git/fishing/synology-nas-deploy/docker-compose.yml) to bind Nginx to loopback (`127.0.0.1:8085:80`) and add shared-image `fishinglog_worker` (`queue:work`) and `fishinglog_scheduler` (`schedule:work` enabling automated nightly Spatie backups) containers; updated [`synology-nas-deploy/update_nas.sh`](file:///home/gmroczek/git/fishing/synology-nas-deploy/update_nas.sh) with `queue:restart`, container `safe.directory`, and `--no-deps app` for `Dockerfile.nas`-only rebuilds.
    - **Automated Verification**:
      * Verified `nginx -t`, `docker compose config -q`, `bash -n`, and Larastan Level 5 (**0 errors across 166 files**).
      * Passed full PHPUnit test suite on Sail PHP 8.3.37 (**406 passed, 1,866 assertions**) with **0 failures**.

78. **Wave 3 Performance, Correctness & Codebase Hygiene (N+1 Elimination, 24 Core DB Indexes, Sync Probe & Dead-Code Cleanup)**:
    - **NAS Sync Probe, Schema Caching & Admin Query Deduplication**:
      * Updated [`SyncApiController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Api/v1/SyncApiController.php) to honor `limit` on `/api/v1/sync/pull` (returning a lightweight `['status' => 'ok', 'server_timestamp' => ...]` connectivity probe for `limit=1` without `since` instead of dumping the full database + base64 media) and cache `Schema::getColumnListing()` per table during push/pull (also cached in [`NasSyncService.php`](file:///home/gmroczek/git/fishing/app/Services/NasSyncService.php)).
      * Deduplicated pending-sync counting in [`AdminController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Admin/AdminController.php) (saving 17 redundant queries on `/admin`) and moved admin notification/unlinked-user layout badge queries into a shared `View::composer('layouts.app', ...)` in [`ViewServiceProvider.php`](file:///home/gmroczek/git/fishing/app/Providers/ViewServiceProvider.php) (eliminating 10 redundant queries per admin page load in [`layouts/app.blade.php`](file:///home/gmroczek/git/fishing/resources/views/layouts/app.blade.php)).
    - **Badge Evaluator Correctness & N+1 Elimination**:
      * Refactored [`BadgeEvaluatorService.php`](file:///home/gmroczek/git/fishing/app/Services/BadgeEvaluatorService.php) to batch-hydrate catch-date weather via `Record::hydrateDailyWeatherForCollection($records)`, fixing both N+1 queries and the weather false-positive bug where storms or pressure drops on unrelated dates matched every catch on that lake; replaced N+1 loops in `evaluateNewWater()` and `evaluateCrewRank()` with batched aggregate queries.
    - **API Weather Hydration, Trophy Scoring, Weather Backfill & Offline Sync Throttling**:
      * Replaced unbounded `lake.dailyWeather` eager loads in [`RecordApiController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Api/v1/RecordApiController.php) with `Record::hydrateDailyWeatherForCollection(...)`.
      * Deferred eager-loading `angler`, `lake`, `lure`, and `photos` in [`TrophyScoringService.php`](file:///home/gmroczek/git/fishing/app/Services/TrophyScoringService.php) to only the final top `N` winners; eliminated per-record `Lake::find()` N+1 in [`FetchMissingWeatherCommand.php`](file:///home/gmroczek/git/fishing/app/Console/Commands/FetchMissingWeatherCommand.php); added a 15-minute `localStorage` TTL (`fishinglog_ref_data_ts`) to [`public/js/offline-sync.js`](file:///home/gmroczek/git/fishing/public/js/offline-sync.js).
    - **Database Indexing & Sargable SQL**:
      * Added 24 idempotent performance and sync-tracking indexes across `records`, `lakes`, `lures`, `anglers`, `expeditions`, `photos`, `fish_breeds`, `lake_daily_weather`, and `users` in [`2026_12_10_122725_add_performance_and_sync_indexes_to_core_tables.php`](file:///home/gmroczek/git/fishing/database/migrations/2026_12_10_122725_add_performance_and_sync_indexes_to_core_tables.php).
      * Removed non-sargable `DATE(records.caught)` wrappers across [`AdminController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Admin/AdminController.php), [`FishController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/FishController.php), [`FetchMissingWeatherCommand.php`](file:///home/gmroczek/git/fishing/app/Console/Commands/FetchMissingWeatherCommand.php), and [`GenericDataTable.php`](file:///home/gmroczek/git/fishing/app/Livewire/Components/GenericDataTable.php) (also switching joined-sort `->select()` to `->addSelect()` so `withCount` aggregates are preserved).
    - **Dead-Code Removal & Hygiene**:
      * Removed unused legacy artifacts (`webpack.mix.js`, `resources/js/components/ExampleComponent.vue`, `server.php`, `Envoy.blade.php`, `RegisterController.php`, `VerificationController.php`), dropped unused `lodash` from [`resources/js/bootstrap.js`](file:///home/gmroczek/git/fishing/resources/js/bootstrap.js) and rebuilt Vite assets (`public/build/`), removed unused `Notifiable` trait from [`RecordController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/RecordController.php), fixed the broken `GET /records` redirect in [`routes/web.php`](file:///home/gmroczek/git/fishing/routes/web.php) (`/catches` 404 → `route('record.directory')`), and switched [`BackupDatabase.php`](file:///home/gmroczek/git/fishing/app/Console/Commands/BackupDatabase.php) from CLI `-p` password flags to `MYSQL_PWD`.
    - **Automated Verification**:
      * Added 4 targeted regression tests in [`tests/Feature/WaveThreePerformanceAndCorrectnessTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/WaveThreePerformanceAndCorrectnessTest.php).
      * Verified Vite production build (`public/build/assets/app-BUUEoenq.js`), Larastan Level 5 (**0 errors across 164 files**), and full PHPUnit test suite on Sail PHP 8.3.37 (**410 passed, 1,878 assertions**) with **0 failures**.

79. **Synology DSM Graceful Container Stops & In-Container Queue Worker Supervision**:
    - **Graceful Container Manager Pre-Stop (`synowebapi`)**:
      * Added `graceful_stop_synology_containers()` to [`synology-nas-deploy/update_nas.sh`](file:///home/gmroczek/git/fishing/synology-nas-deploy/update_nas.sh) to build updated images first (keeping the live site up during builds) and then gracefully stop target containers via Synology's native `synowebapi --exec api=SYNO.Docker.Container version=1 method=stop` before `docker compose up -d --no-build` recreates them, preventing false-positive DSM *"Container stopped unexpectedly"* alert emails while preserving real crash notifications.
    - **In-Container Worker Supervision Loop**:
      * Updated `fishinglog_worker` in [`synology-nas-deploy/docker-compose.yml`](file:///home/gmroczek/git/fishing/synology-nas-deploy/docker-compose.yml) to wrap `php artisan queue:work --max-time=3600` in a POSIX `/bin/sh` loop with `TERM`/`INT`/`QUIT` signal forwarding so hourly memory recycles and deploy-time `queue:restart` recycle the PHP worker process inside the running container without stopping PID 1.
    - **Verification**:
      * Verified `bash -n`, `docker compose config`, runtime Docker Compose `$$` escaping, Alpine BusyBox `sh` recycle + `SIGTERM` forwarding (`exit 0`), and mocked `synowebapi` stop ordering.

80. **December 2026 Runtime & Dependency Security Patch Wave (PHP 8.3.38, NGINX 1.30.9, 29 Composer CVEs & Vite RCE Fix)**:
    - **Runtime & Container Security Upgrades**:
      * Upgraded [`synology-nas-deploy/Dockerfile.nas`](file:///home/gmroczek/git/fishing/synology-nas-deploy/Dockerfile.nas) and [`synology-nas-deploy/Dockerfile`](file:///home/gmroczek/git/fishing/synology-nas-deploy/Dockerfile) from `php:8.3.37-fpm-alpine` to **`php:8.3.38-fpm-alpine`** (Dec 17, 2026 security release patching 15 vulnerabilities including 5 Critical CVEs: `CVE-2026-128988`, `CVE-2026-151070`, `CVE-2026-150691`, plus `CVE-2026-150739`).
      * Upgraded [`synology-nas-deploy/docker-compose.yml`](file:///home/gmroczek/git/fishing/synology-nas-deploy/docker-compose.yml) from `nginx:1.30.7-alpine` to **`nginx:1.30.9-alpine`** (Dec 9, 2026 security release patching FastCGI buffer overflow `CVE-2026-141132`, `$document_root` memory disclosure `CVE-2026-141133`, `CVE-2026-137663`, `CVE-2026-141128`, `CVE-2026-141135`, and `CVE-2026-141138`).
    - **Composer & npm Vulnerability Remediation (30 Advisories → 0)**:
      * Upgraded `laravel/framework` (`v12.76.0` → `v12.77.0`), `livewire/livewire` (`v4.4.8` → `v4.4.13`, patching persistent middleware Host-header bypass `GHSA-vw9g-2c4c-g767`), `laravel/pulse` (`v1.8.1` → `v1.12.0`), `guzzlehttp/guzzle` (`7.17.5` → `7.19.1`), and all `symfony/*` packages (`v7.4.26` → `v7.4.27`, patching multipart `FileBag` arbitrary file CVE `CVE-2026-149603`, `UriSigner` bypass `CVE-2026-149628`, and 23 additional advisories).
      * Patched Critical `vite` dev-server RCE (`GHSA-p4f5-76q4-ffq7`) to **`vite@6.4.6`** via `npm audit fix` and rebuilt Vite production assets (`public/build/`).
    - **Automated Verification**:
      * Verified `Dockerfile.nas` builds cleanly (`PHP 8.3.38` with Zend OPcache `8.3.38`) and `nginx:1.30.9-alpine` passes `nginx -t`.
      * Verified `composer audit` (**0 advisories**) and `npm audit` (**0 vulnerabilities**).
      * Passed Larastan Level 5 (**0 errors across 164 files**) and full PHPUnit test suite (**410 passed, 1,878 assertions**, 0 failures).

81. **Database Schema Audit Hardening & Optimization (`DB-1`–`DB-8` & `DB-10`)**:
    - **DB-1 — Dev-Only Telescope, Backup Exclusion & 1.24 GB Space Reclaim**:
      * Moved `laravel/telescope` from `require` to `require-dev` in [`composer.json`](file:///home/gmroczek/git/fishing/composer.json) with `extra.laravel.dont-discover`, removed unconditional registration from [`config/app.php`](file:///home/gmroczek/git/fishing/config/app.php), and registered Telescope conditionally in [`AppServiceProvider.php`](file:///home/gmroczek/git/fishing/app/Providers/AppServiceProvider.php) for `local` environments only.
      * Excluded `telescope_entries`, `telescope_entries_tags`, and `telescope_monitoring` from MySQL/MariaDB Spatie dumps in [`config/database.php`](file:///home/gmroczek/git/fishing/config/database.php), and added idempotent truncation in [`2026_12_18_093001_reclaim_telescope_space_and_drop_legacy_trip_id.php`](file:///home/gmroczek/git/fishing/database/migrations/2026_12_18_093001_reclaim_telescope_space_and_drop_legacy_trip_id.php) — shrinking Telescope tables from **1.24 GB → 144 KB** and cutting `backup:run --only-db` from **1m 09s (183.59 MB zip)** to **1.68s (278.1 KB zip)** (**41× faster, 675× smaller**).
    - **DB-2 (Option A) — Date-Window Expedition Badges & Dead `records.trip_id` Removal**:
      * Dropped the legacy `int` `records.trip_id` column and removed its broken relation from [`Record.php`](file:///home/gmroczek/git/fishing/app/Models/Record.php).
      * Refactored [`BadgeEvaluatorService.php`](file:///home/gmroczek/git/fishing/app/Services/BadgeEvaluatorService.php) (`evaluateSkunkedTrip()`, `evaluateCrewRank()`, and `resolveExpeditionForRecord()`) to match catches via expedition `start..finish` date windows (aligned with `ExpeditionAnalyticsService`), fixing previously unreachable Crew Rank & Skunked Trip badges and populating `angler_badges.expedition_id`.
    - **DB-3 — Orphan Cleanup, `UNIQUE` Constraints & 15 Restored Foreign Keys**:
      * Added [`2026_12_18_093002_enforce_referential_integrity_and_unique_constraints.php`](file:///home/gmroczek/git/fishing/database/migrations/2026_12_18_093002_enforce_referential_integrity_and_unique_constraints.php) to remove 22 orphaned `fishing_rules` rows, 2 orphaned `lake_daily_weather` rows, and 2 duplicate `crews` rows, backfill 1:1 `fishing_rules.fish_breed_id` links, add `UNIQUE` constraints on `crews(expeditions_id, anglers_id)` and `anglers(user_id)`, and restore all **15 missing foreign keys** (total FKs: **12 → 27**).
      * Reordered `'fishing_zones'` above `'lakes'` in `$modelMap` across [`SyncApiController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/Api/v1/SyncApiController.php) and [`NasSyncService.php`](file:///home/gmroczek/git/fishing/app/Services/NasSyncService.php) for FK-safe topological NAS sync order.
    - **DB-4, DB-5, DB-6, DB-7, DB-8 & DB-10 — Indexes, Weather Velocity Column, Column Types & Hygiene**:
      * Added [`2026_12_18_093003_optimize_indexes_weather_velocity_and_column_types.php`](file:///home/gmroczek/git/fishing/database/migrations/2026_12_18_093003_optimize_indexes_weather_velocity_and_column_types.php) implementing: `records(deleted_at, caught)` + pruning **7 strict left-prefix duplicate indexes** (DB-4); shrinking `sync_status` to `varchar(24)`, fixing `photos.sync_status` default to `'pending_upstream'`, and indexing the remaining **9 synced tables** (DB-5); adding & backfilling `lake_daily_weather.pressure_velocity_3h` and excluding `hourly_telemetry` JSON from [`Record::hydrateDailyWeatherForCollection()`](file:///home/gmroczek/git/fishing/app/Models/Record.php) + [`LakeDailyWeather.php`](file:///home/gmroczek/git/fishing/app/Models/LakeDailyWeather.php) + [`WeatherTelemetryService.php`](file:///home/gmroczek/git/fishing/app/Services/WeatherTelemetryService.php) + `<x-barometerTrend>` / `<x-tacticalPressureBadge>` (DB-6); converting deprecated `DOUBLE(M,D)` columns to `DECIMAL` and backfilling `Catfish Creek`'s SRID 4326 `location` POINT (DB-7); adding `FULLTEXT` search indexes (`journal_entries`, `journal_pages`, `lakes`, `lures`), covering `notifications(notifiable_type, notifiable_id, read_at)`, and `expeditions(deleted_at, start, finish)` (DB-8); and adding `PRIMARY KEY (email)` on `password_resets`, `char(36)` on `notifications.notifiable_id`, and `varchar(64)` on `records.client_id` (DB-10). *(DB-9 `ascii_bin` UUID collation intentionally deferred to Deferred #3 to preserve Laravel `foreignUuid()` compatibility.)*
    - **Automated Verification**:
      * Added 6 regression tests in [`tests/Feature/DatabaseSchemaHardeningTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/DatabaseSchemaHardeningTest.php) and verified covering `EXPLAIN` plans on `notifications` and `crews`.
      * Passed Larastan Level 5 (**0 errors across 164 files**) and full PHPUnit test suite on Sail PHP 8.3.37 (**416 passed, 1,910 assertions**, 0 failures).

82. **Test Coverage Gap Closure & PHPUnit Suite Hygiene (`testing-best-practices` Audit)**:
    - **High-Value Coverage Gaps Closed (+15 tests, +116 assertions)**:
      * Added [`tests/Feature/Policies/AuthorizationPoliciesTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/Policies/AuthorizationPoliciesTest.php) exercising the complete Owner / Non-Owner / Unlinked / Admin permission matrix across all **7 Eloquent Policies** (`AnglerPolicy`, `ExpeditionPolicy`, `FishBreedPolicy`, `LakePolicy`, `LurePolicy`, `PhotoPolicy`, `RecordPolicy`).
      * Added [`tests/Feature/Jobs/SyncNasJobTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/Jobs/SyncNasJobTest.php) covering `SyncNasJob::handle()` success, retry/backoff/timeout contract, and failure logging + exception rethrow.
      * Added [`tests/Feature/FishBreedCrudTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/FishBreedCrudTest.php) covering `FishBreedController` `create`, `store`, `edit`, `update`, avatar/image uploads, SVG rejection, and non-admin `403` enforcement.
      * Expanded [`tests/Feature/PostControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/PostControllerTest.php) to cover `create` form rendering and linked-angler `store` persistence alongside unlinked `404` handling.
      * Added [`tests/Feature/PhotoAndMediaSyncEdgeCasesTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/PhotoAndMediaSyncEdgeCasesTest.php) covering JSON `store`/`cover`/`destroy`/`avatar` flows in `PhotoController` plus missing-file, 0-byte, HTTP 500/404, and SHA-256 hash mismatch failure modes in `MediaSyncManager`.
    - **Suite Speed & Anti-Brittleness Cleanup**:
      * Converted the last 2 `RefreshDatabase` feature test files ([`AuthenticationTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/Auth/AuthenticationTest.php), [`LureCatalogLivewireTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/LureCatalogLivewireTest.php)) to `DatabaseTransactions` and removed the unused `RefreshDatabase` import in [`SpatieBackupTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/SpatieBackupTest.php), cutting full-suite runtime by ~20 seconds (`154s → 134.5s`) despite adding 15 new tests.
      * Removed brittle Tailwind CSS color & SVG `viewBox` assertions from [`BladeComponentsTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/BladeComponentsTest.php) ahead of P2 #3 Dark Mode Parity, and standardized `#[Test]` naming + guarded `setUp()` catalog seeding in [`MeritBadgeCarouselTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/Livewire/MeritBadgeCarouselTest.php).
    - **Automated Verification**:
      * Passed Larastan Level 5 (**0 errors across 164 files**) and full PHPUnit test suite (**431 passed, 2,026 assertions**, `134.53s`, 0 failures).

83. **Map Explorer Context Menu: 1-Click "Create Lake" & "Quick Catch" Pinning (P2.1)**:
    - **Pre-Populated Lake Creation (`LakeController` & `lake/create.blade.php`)**:
      * Updated [`LakeController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/LakeController.php) to accept validated `lat`/`lng` query params (`-90..90` / `-180..180`), pre-populate the new `Lake` model coordinates, and auto-detect the matching Ontario `FishingZone` via `GeoZoneDetector::detectZone()`.
      * Updated [`lake/create.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lake/create.blade.php) to render pre-filled coordinates, zoom directly to `13`, place the pin marker, and fetch nearby waterbodies automatically on load.
    - **Map-Pinned Coordinates in `QuickCatchModal`**:
      * Updated [`QuickCatchModal.php`](file:///home/gmroczek/git/fishing/app/Livewire/Modals/QuickCatchModal.php) to validate and round pinned `latitude`/`longitude`, auto-select the nearest lake within 2 miles via `Lake::nearby()` when no explicit `lake_id` is provided, and clear stale pins/lakes when reopened without coordinates.
      * Updated [`quick-catch-modal.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/modals/quick-catch-modal.blade.php) with reactive `lat`/`lng` `@entangle` bindings, `Pinned (lat, lng)` display, a `Clear` pin button, and offline queue coordinate capture.
    - **Tactical Option C Context Menu (`resources/views/map/explorer.blade.php`)**:
      * Added Leaflet `contextmenu` (right-click / long-press) dark frosted popover clamped within map bounds with temporary teal crosshair circle marker, `textContent`-safe coordinate readout, `Add Lake Here` link (`/lake/create?lat=...&lng=...`), and `Log Catch Here` button dispatching `open-quick-catch` with `{ params: { latitude, longitude } }` (aligned with Livewire 4's named-parameter event spread; also updated the lake drawer `Quick Catch` button to match).
      * Added automatic dismissal on map `click`, `movestart`, `zoomstart`, `Escape`, and drawer open, plus a subtle desktop toolbar hint (`Right-click map to pin`).
    - **Automated Verification**:
      * Added PHPUnit tests in [`LakeControllerTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/LakeControllerTest.php), [`QuickCatchModalLivewireTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/QuickCatchModalLivewireTest.php), and [`MapExplorerContextMenuTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/MapExplorerContextMenuTest.php), plus a Playwright E2E spec in [`tests/e2e/quick-catch-map.spec.js`](file:///home/gmroczek/git/fishing/tests/e2e/quick-catch-map.spec.js).
      * Rebuilt Vite production assets (`public/build/assets/app-BNfBLPs8.css`), passed Larastan Level 5 (**0 errors across 164 files**), and passed full PHPUnit test suite (**435 passed, 2,049 assertions**, 0 failures). *(Playwright browser binary not installed in Sail container, so E2E spec was not executed here.)*

84. **Livewire 4 `open-quick-catch` Named-Parameter Fix & Security Advisory Patches (`axios` / `league/commonmark`)**:
    - **Livewire 4 Event Dispatch Compatibility (`QuickCatchModal`)**:
      * Updated [`QuickCatchModal::openQuickCatch()`](file:///home/gmroczek/git/fishing/app/Livewire/Modals/QuickCatchModal.php) to accept both `array $params = []` and optional named parameters (`lake_id`, `lakes_id`, `species_id`, `fish_breeds_id`, `expedition_id`, `expeditions_id`, `angler_id`, `anglers_id`, `lure_id`, `latitude`, `longitude`), merging non-null named overrides into `$params` so top-level named dispatches from [`LureCatalog.php`](file:///home/gmroczek/git/fishing/app/Livewire/Tacklebox/LureCatalog.php) and [`expedition/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/show.blade.php) no longer trigger Livewire 4 `Unknown named parameter` errors.
      * Added `syncSelectedLure()` helper and `selectedLureId` watcher in [`quick-catch-modal.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/modals/quick-catch-modal.blade.php) so the selected lure chip syncs automatically when opening with a pre-filled `lure_id`.
    - **Dependency Security Advisories (2 Advisories → 0)**:
      * **npm (High — Dependabot #542):** Upgraded `axios` (`1.20.0` → **`1.23.0`**, removing unused `proxy-from-env` `2.1.0`) via `npm audit fix`, resolving `GHSA-6746-99mh-37fc` and `GHSA-26pv-57r2-4g6r`, and rebuilt Vite production assets (`public/build/assets/app-C0ufPU7O.js`, `public/build/assets/app-BNfBLPs8.css`).
      * **Composer (Medium):** Upgraded `league/commonmark` (`2.10.15` → **`2.11.4`**), resolving `PKSA-pfdn-kcbw-n4m7` / `GHSA-3jp3-hwvj-8g9p`.
    - **Automated Verification**:
      * Added `quick_catch_modal_accepts_livewire_named_event_parameters_from_tacklebox_and_expeditions` in [`QuickCatchModalLivewireTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/QuickCatchModalLivewireTest.php) covering all four dispatch forms.
      * Verified `composer audit` (**0 advisories**), `npm audit` (**0 vulnerabilities**), Larastan Level 5 (**0 errors across 164 files**), targeted tests (**26 passed, 123 assertions**), and full PHPUnit suite (**436 passed, 2,060 assertions**, `199.29s`, 0 failures).

85. **Persistent Playwright E2E Setup in Sail & PWA / Quick Catch Bug Fixes**:
    - **Persistent Chromium Cache in Sail (Option A)**:
      * Configured `PLAYWRIGHT_BROWSERS_PATH=/var/www/html/playwright/.browsers` on `laravel.test` in [`docker-compose.yml`](file:///home/gmroczek/git/fishing/docker-compose.yml) and ignored `playwright/.browsers/` in [`.gitignore`](file:///home/gmroczek/git/fishing/.gitignore) so browser binaries survive `npm` updates and container rebuilds.
      * Added `"test:e2e:install": "playwright install chromium"` to [`package.json`](file:///home/gmroczek/git/fishing/package.json) and updated execution docs in [`README.md`](file:///home/gmroczek/git/fishing/README.md) and [`.agents/skills/playwright-e2e-tester/SKILL.md`](file:///home/gmroczek/git/fishing/.agents/skills/playwright-e2e-tester/SKILL.md).
    - **Real Bugs Caught & Fixed by Restoring E2E Testing**:
      * **Auth/PWA Session-Clobbering Race Condition:** Gated `offline-sync.js` and Service Worker registration behind `@auth` in [`layouts/app.blade.php`](file:///home/gmroczek/git/fishing/resources/views/layouts/app.blade.php), bumped [`public/sw.js`](file:///home/gmroczek/git/fishing/public/sw.js) from `fishinglog-v4` → **`fishinglog-v5`** (removing auth-protected routes from `STATIC_ASSETS` and blocking caching of redirected responses), and deduplicated `initDB()` / `fetchAndCacheReferenceData()` in [`public/js/offline-sync.js`](file:///home/gmroczek/git/fishing/public/js/offline-sync.js) — eliminating post-login redirects to `/map/offline`, cookie clobbering, `401` request storms, and Livewire `419` errors.
      * **`/record/quick` JS `SyntaxError` & Missing Test IDs:** Replaced multi-line `<x-lucide-wifi>` / `<x-lucide-wifi-off>` Blade SVG components inside single-quoted JS strings in [`resources/views/record/quick.blade.php`](file:///home/gmroczek/git/fishing/resources/views/record/quick.blade.php) with pre-rendered hidden spans toggled via `.hidden`, and restored the 5 `data-testid` attributes (`lure-selector-root`, `lure-selected-card`, `lure-search-input`, `lure-dropdown-tray`, `lure-item-{id}`) on the Alpine `offlineLureSelector`.
      * **E2E Seeder & Mobile Viewport Fixes:** Updated [`EnsureE2ETestUserSeeder.php`](file:///home/gmroczek/git/fishing/database/seeders/EnsureE2ETestUserSeeder.php) to assign `$user->type = User::ADMIN_TYPE` explicitly (since `'type'` is no longer fillable), and updated [`tests/e2e/quick-catch-map.spec.js`](file:///home/gmroczek/git/fishing/tests/e2e/quick-catch-map.spec.js) to right-click the computed `boundingBox()` center for responsive desktop and `Pixel 10 Pro` runs.
    - **Automated Verification**:
      * Playwright E2E full suite (`./vendor/bin/sail npm run test:e2e`): **68 passed** (`4.8m`, 0 failures) across both `chromium` and `Pixel 10 Pro` (including `quick-catch-map.spec.js` **10/10 passed** in `53.6s`).
      * Larastan Level 5: **0 errors across 164 files**.
      * Full PHPUnit suite: **436 passed (2,060 assertions)** in `194.85s` (0 failures).

86. **Global Fullscreen Media Lightbox & Multi-Photo Carousel (`<x-media-lightbox />`) with Light & Dark Mode (P2.1 Option 2)**:
    - **Zero-Dependency Blade + Alpine.js Lightbox (`resources/views/components/media-lightbox.blade.php`)**:
      * Built global `<x-media-lightbox />` mounted once in [`layouts/app.blade.php`](file:///home/gmroczek/git/fishing/resources/views/layouts/app.blade.php) with `window.openMediaLightbox(...)`, backwards-compatible `window.openPhotoLightbox(...)`, body scroll locking, and global `q`/`Alt+C` hotkey suppression while open.
      * Implemented full Light & Dark mode Tailwind v4 styling across the overlay, top bar, controls, stage, image frame, floating telemetry HUD, badges, metadata pills, and scrollable bottom thumbnail strip.
      * Added `1× / 2× / 3×` zoom buttons + Reset, double-click zoom toggle, mouse-wheel zoom, clamped pointer drag-to-pan, horizontal touch swipe navigation at `1×`, toggleable telemetry HUD (`I` key), full-res download link, and keyboard shortcuts (`←`, `→`, `+`, `−`, `0`, `I`, `Esc`).
      * Fixed Leaflet map bleed-through by raising the lightbox overlay to `z-[2000]` (above Leaflet's `400–1000` panes) and isolating map stacking contexts (`relative z-0 isolate`) on `#expedition-gps-map` and `#catch-pin-map`.
    - **App-Wide Gallery Integration & Bug Fixes**:
      * **Catch Dossier ([`record/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/record/show.blade.php)):** Removed legacy `#photo-lightbox-modal`, synced primary photo click with active thumbnail index (fixing stale `$primary->url` bug), added SSR `src` fallback, and completed full `dark:` mode parity across the page.
      * **Expedition Dossier ([`ExpeditionController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/ExpeditionController.php), [`expedition/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/show.blade.php)):** Removed legacy modal, wired multi-page journal scan strips, eager-loaded `journalEntries.pages`/relations + in-window trip catch photos, and built a unified `All / Trip Album / Trip Catches` gallery feeding one swipeable lightbox reel.
      * **Journal Reader ([`journal/show.blade.php`](file:///home/gmroczek/git/fishing/resources/views/journal/show.blade.php)):** Fixed `ReferenceError: openPhotoLightbox is not defined`, wired all scanned pages into the amber-themed lightbox synced with page thumbnails, and added SSR `src` fallback.
      * **Catch Edit ([`RecordController.php`](file:///home/gmroczek/git/fishing/app/Http/Controllers/RecordController.php), [`record/edit.blade.php`](file:///home/gmroczek/git/fishing/resources/views/record/edit.blade.php)):** Added click-to-preview lightbox triggers on attached photo cards with `dark:` surface tokens.
    - **Automated Verification**:
      * Added unit/feature tests in [`BladeComponentsTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/BladeComponentsTest.php) and [`MediaLightboxViewsTest.php`](file:///home/gmroczek/git/fishing/tests/Feature/MediaLightboxViewsTest.php), plus Playwright E2E spec [`tests/e2e/media-lightbox.spec.js`](file:///home/gmroczek/git/fishing/tests/e2e/media-lightbox.spec.js) verifying carousel navigation, zoom/pan controls, HUD toggle, Light/Dark mode contrast, `zIndex >= 2000`, and `Esc` close.
      * Rebuilt Vite assets (`public/build/assets/app-DuNLrUIr.css`, `public/build/assets/app-C0ufPU7O.js`), passed Larastan Level 5 (**0 errors across 164 files**), full PHPUnit suite (**441 passed, 2,099 assertions**, `282.86s`, 0 failures), and full Playwright E2E suite (**70 passed**, `5.2m`, 0 failures across `chromium` and `Pixel 10 Pro`).

87. **Secondary Views & Entity Forms Dark Mode Completion (`dark:` Parity) (P2.1)**:
    - **Shared Components & Weather Service Helpers (7 files)**:
      * Added paired Tailwind v4 `dark:` variants (preserving existing light-mode styling) across [`WeatherTelemetryService.php`](file:///home/gmroczek/git/fishing/app/Services/WeatherTelemetryService.php), [`weatherBadge.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/weatherBadge.blade.php), [`tacticalPressureBadge.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/tacticalPressureBadge.blade.php), [`photo-upload-input.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/photo-upload-input.blade.php), [`pageNavigation.blade.php`](file:///home/gmroczek/git/fishing/resources/views/components/pageNavigation.blade.php), [`lure-selector.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/ui/lure-selector.blade.php), and [`vendor/pagination/tailwind.blade.php`](file:///home/gmroczek/git/fishing/resources/views/vendor/pagination/tailwind.blade.php).
    - **Secondary Views, Entity Forms & Auth Pages (19 views + 2 dead auth views removed)**:
      * Completed full light/dark surface, input, badge, and contrast parity across [`search/index.blade.php`](file:///home/gmroczek/git/fishing/resources/views/search/index.blade.php), [`profile/edit.blade.php`](file:///home/gmroczek/git/fishing/resources/views/profile/edit.blade.php), [`sync-diagnostic-console.blade.php`](file:///home/gmroczek/git/fishing/resources/views/livewire/admin/sync-diagnostic-console.blade.php), catch/offline views ([`record/create.blade.php`](file:///home/gmroczek/git/fishing/resources/views/record/create.blade.php), [`record/edit.blade.php`](file:///home/gmroczek/git/fishing/resources/views/record/edit.blade.php), [`record/quick.blade.php`](file:///home/gmroczek/git/fishing/resources/views/record/quick.blade.php), [`record/offline-review.blade.php`](file:///home/gmroczek/git/fishing/resources/views/record/offline-review.blade.php), [`map/offline.blade.php`](file:///home/gmroczek/git/fishing/resources/views/map/offline.blade.php)), lake views ([`lake/create.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lake/create.blade.php), [`lake/edit.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lake/edit.blade.php), [`lake/visits.blade.php`](file:///home/gmroczek/git/fishing/resources/views/lake/visits.blade.php)), expedition views ([`expedition/create.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/create.blade.php), [`expedition/edit.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/edit.blade.php), [`expedition/crew/create.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/crew/create.blade.php), [`expedition/post/create.blade.php`](file:///home/gmroczek/git/fishing/resources/views/expedition/post/create.blade.php)), and auth views ([`auth/login.blade.php`](file:///home/gmroczek/git/fishing/resources/views/auth/login.blade.php), [`auth/invited-register.blade.php`](file:///home/gmroczek/git/fishing/resources/views/auth/invited-register.blade.php), [`auth/passwords/email.blade.php`](file:///home/gmroczek/git/fishing/resources/views/auth/passwords/email.blade.php), [`auth/passwords/reset.blade.php`](file:///home/gmroczek/git/fishing/resources/views/auth/passwords/reset.blade.php)).
      * Added `relative z-0 isolate` to Leaflet map pickers (`#lake-picker-map`, `#review-sync-map`) to prevent map panes bleeding over overlays, and deleted unreferenced legacy `resources/views/auth/register.blade.php` and `resources/views/auth/verify.blade.php`.
    - **Automated Verification**:
      * Added Playwright E2E spec [`tests/e2e/dark-mode-parity.spec.js`](file:///home/gmroczek/git/fishing/tests/e2e/dark-mode-parity.spec.js) verifying light vs. dark surface switching across `/login`, `/search?q=walleye`, `/profile/edit`, `/record/quick`, `/record/create`, `/lake/create`, `/map/offline`, `/expedition/create`, and `/admin/sync`.
      * Rebuilt Vite assets (`public/build/assets/app-CvZhL7dM.css`, `public/build/assets/app-C0ufPU7O.js`), passed Larastan Level 5 (**0 errors across 164 files**), full PHPUnit suite (**441 passed, 2,099 assertions**, `238.57s`, 0 failures), and full Playwright E2E suite (**74 passed**, `5.7m`, 0 failures across `chromium` and `Pixel 10 Pro`).

88. **Test Suite Performance Optimization (PHPUnit & Playwright E2E)**:
    - **Sail Xdebug Default Off**:
      * Added `XDEBUG_MODE: '${SAIL_XDEBUG_MODE:-off}'` and `XDEBUG_CONFIG: '${SAIL_XDEBUG_CONFIG:-client_host=host.docker.internal}'` in [`docker-compose.yml`](file:///home/gmroczek/git/fishing/docker-compose.yml) (still overridable on demand via `SAIL_XDEBUG_MODE=debug,develop`).
      * Verified runtime mode via `xdebug_info("mode")` returns empty (`array(0) {}`) after recreating `laravel.test`.
    - **PHPUnit Overhead Elimination**:
      * Added `PULSE_ENABLED=false` and `DEBUGBAR_ENABLED=false` to [`phpunit.xml`](file:///home/gmroczek/git/fishing/phpunit.xml) alongside `TELESCOPE_ENABLED=false`.
      * Enabled Laravel's in-memory `WithCachedConfig` and `WithCachedRoutes` traits in [`tests/TestCase.php`](file:///home/gmroczek/git/fishing/tests/TestCase.php) (removing unused `Test` attribute import).
    - **Local Playwright Profiler Suppression**:
      * Added `extraHTTPHeaders: { 'X-Playwright-Test': '1' }` in [`playwright.config.js`](file:///home/gmroczek/git/fishing/playwright.config.js) and [`tests/e2e/global-setup.js`](file:///home/gmroczek/git/fishing/tests/e2e/global-setup.js).
      * Updated [`AppServiceProvider.php`](file:///home/gmroczek/git/fishing/app/Providers/AppServiceProvider.php) to disable Debugbar and call `Telescope::stopRecording()` / `Pulse::stopRecording()` during `local` Playwright requests (`X-Playwright-Test` header or `HeadlessChrome` user agent).
    - **Before / After Benchmarks (0 new dependencies)**:
      * **Larastan Level 5**: `[OK] No errors` across 164 files.
      * **PHPUnit (`441 passed, 2,099 assertions`)**: `238.57s` → **`71.42s`** (**3.3× faster**, −70.1%; top 10 slowest tests sum to `9.73s`).
      * **Playwright E2E (`74 passed`, `chromium` + `Pixel 10 Pro`)**: `5.7m` → **`2.2m`** (**2.6× faster**, −61.4%).
      * **Combined verification run (Larastan + PHPUnit + E2E)**: `10m0s` → **`3m44s`**.
