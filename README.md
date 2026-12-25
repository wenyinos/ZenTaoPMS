# WenYinOS ZenTaoPMS 9.12.0

English | [简体中文](README.zh-CN.md)

> **Unofficial build** — this is a community fork maintained by the [WenYin Open Source Community](https://github.com/wenyinos/ZenTaoPMS). Version `9.12.0` does not correspond to any official ZenTao release: it means ZenTao **9.8.3** core with the **10.1** interface ported on top, plus the **22.6** feature ports, four orthogonal light/dark themes & custom avatars, security hardening, and PHP 8.5 / InnoDB / utf8mb4 modernization (see below).
>
> **Maintenance status (2026-10-27)**: 9.10.x has been merged into `main` and is now the maintained line; `9.9.x` is end-of-life and no longer receives fixes. Historical versions remain available as tags/releases.

## Overview
WenYinOS ZenTaoPMS is a PHP + MySQL project management system based on the classic ZenTao monolith architecture. It includes product, project, QA, document, and organization management in one application.

Two upstream generations are combined here:

- **Core & business logic**: ZenTao **9.8.3** — unchanged, feature-frozen. All modules keep their original behaviour.
- **Interface layer**: ZenTao **10.1** — application skeleton (`module/common/view/` header/footer), page templates, skin base (ZUI 1.8.1) and the WenYin purple theme, plus a compatibility layer (`www/theme/default/compat.css`, `www/js/compat.js`) that keeps legacy pages rendering correctly.

Themes (4 styles × light/dark = 8 combinations, zero external dependencies): **Purple** (`purple`, default), **Ocean** (`ocean`), **Forest** (`forest`), and **Amber** (`amber`); legacy cookie names (`wenyin`/`lightblue`/`blackberry`) map automatically.

## Key Capabilities
- Product management: stories, plans, releases
- Project management: tasks, teams, builds, sprint execution
- QA management: bugs, test cases, test tasks
- Document and knowledge management
- User, organization, and daily collaboration support

## What's New (9.11.1 → 9.12.0)

> Adds the **4×2 orthogonal light/dark theme system**, **custom user avatars**, **desktop 4-slot flex header with highlighted search box**, and **comprehensive mobile adaptation** (card list view, redesigned statistic/overview blocks, collapsible sidebar pill). No database schema changes; MCP client stays at `0.7.0`. Full details: [doc/release-notes/9.12.0.md](doc/release-notes/9.12.0.md).

- **Four orthogonal light/dark themes**: `purple` (default), `ocean`, `forest`, `amber`, with one-click light/dark toggle and `prefers-color-scheme` support; adds `www/theme/default/base.css`, `www/theme/wenyin-themes.css`, `www/js/wenyin-themes.js` covering modules, charts, kanban, login, modal iframes, and third-party editors.
- **Custom avatars**: adds a unified default SVG avatar and upload/reset endpoints (GD center-cropped `256×256` PNG, ≤2MB) in both **My → Profile** and **Company → Edit User**, synced across the header, dropdown, and user lists.
- **Header & UX polish**: desktop 4-slot flex header with highlighted search pill; removes duplicate theme controls from the user dropdown; password change redirects straight to SSO profile; fixes Modal `aria-hidden` focus warning.
- **Mobile adaptation**: refined header/sub-header without `.angle-btn` chevrons; viewport-clamped user dropdown; default card view with `Card | Table` toggle on wide lists; redesigned product/project/QA statistic & overview blocks; collapsible `#sidebarHeader` pill (collapsed by default); `overflow-x: clip` and touch-safe dashboard sorting.

## What's New (9.11.0 → 9.11.1)

> Patch release: fixes MySQL `1064` syntax error in `mcp-startTask` caused by unquoted reserved keyword `` `left` `` in `module/mcp/control.php`. No database schema changes; MCP client stays at `0.7.0`. Full details: [doc/release-notes/9.11.1.md](doc/release-notes/9.11.1.md).

## What's New (9.10.7 → 9.11.0)

> This release delivers **comprehensive security hardening, PHP 8.5 compatibility, InnoDB/utf8mb4 database modernization, and the MCP v2 HMAC-SHA256 protocol**. Includes idempotent DDL migrations (back up the database before upgrading). Full details: [doc/release-notes/9.11.0.md](doc/release-notes/9.11.0.md).

- **MCP v2 HMAC-SHA256 & RBAC/ACL**: fixed double `parse_str` auth bypass; enforced v2 header signing with atomic nonce replay protection; added RBAC, doc ACL, state-machine guards and POST-only soft deletes across all 68 endpoints; client upgraded to `0.7.0` with stdlib `unittest` suite.
- **SSO & Core Security**: `!SSO!` sentinel, disabled `identifyByCookie`, `wyauthLocalLogout`, `session_regenerate_id(true)`, blocked GET `zentaosid`; disabled legacy `api`/`editor`, hardened `file`/`doc`/`block`/`ajax*`/`todo` ACL, command/SQLi/XSS/SSRF/CSV/path validation; removed tracked uploads, `ok.txt`, `ioncube.php`, and legacy ext demos.
- **PHP 8.5, Assets & CI**: fixed `PclZip`/`baseDAO`/`language`/`Pdo\Mysql`/`zfile`; added zero-dep `bin/build-assets.php` to deduplicate theme bundles into `theme/default/{theme}.css` (~1.38MB saved) and patched jQuery 1.9.1; added `.github/workflows/ci.yml`.
- **Database Governance**: idempotent migration to `InnoDB` + `utf8mb4`, composite PKs on 6 legacy tables, `zt_user.password VARCHAR(255)`, composite indexes, revoked non-admin `api/getModel`, registered missing `resource.php` entries, and range-indexed annual report queries.

## What's New (9.10.6 → 9.10.7)

> This release is an **MCP onboarding improvement** (client 0.6.3). No database schema changes; extract over an existing deployment.

- **MCP Key page download entry**: a "Download MCP Client Package" button on **My → MCP Key** opens the latest GitHub Release page for the full package and the standalone `zentao-mcp-client-*.zip`.
- **Generic client wording**: page and docs no longer name specific MCP hosts; setup now targets any standard stdio MCP client.
- **Client 0.6.3**: `--keepalive` removed — the client exits immediately on stdin EOF instead of polling every 3 seconds, leaving no orphan processes.

## What's New (9.10.5 → 9.10.6)

> This release is a **mobile template-layer rewrite**. No database schema changes; the desktop layout at ≥1280px is unchanged.

- **Phone/tablet responsive layer**: breakpoint extended to ≤1279px, releasing the 10.1 skin's 1280px minimum width; header, search and user bar stack, while module and page actions each get their own row.
- **Dashboard**: two columns become one; welcome tiles render two per row; the flowchart becomes role cards with numbered steps on phones and keeps the table on tablets.
- **Lists and detail pages**: main/side columns stack; wide tables scroll inside their container; the fixed list bulk-action bar moves after the table; the detail action bar moves to the end of the page.
- **Forms and modals**: table-form labels and controls stack; the "affected builds" multi-select and its create/refresh/all buttons split into separate rows; login/modal pages share the mobile layer; the security notice becomes normal flow.
- **Compatibility**: desktop ≥1280px unchanged; the upgrade only writes the version number (no new tables/columns).

## What's New (9.9.1 → 9.10.0)

> This release is the **22.6 feature-port batch**. It **adds database tables and columns** — run the upgrade (see [Upgrade](#upgrade)). All upgrade steps are idempotent.

### Features
- **Kanban upgrade**: swimlanes by story / module / assignee / priority, drag-to-reorder within a column (order persisted per lane dimension in `zt_config`, no schema change), collapsible lanes.
- **Test-suite export**: export cases by current browse condition or by selection, sharing the import template's field set so "export → edit → import" round-trips.
- **Error log**: an `errorlog` admin page (per-request trace id grouping all errors of one request, level filter, 7-day auto cleanup). Hooked into the framework's `saveError()`; failures to log are swallowed so they never affect the response.
- **Annual summary**: `report|annualData` — logins, actions, todos, effort and contribution radar plus monthly trends.
- **Story track matrix**: a project story page listing each story's iterations and linked tasks/bugs/cases (folded at 3+), plus batch review (with reject reasons), batch assign and batch change-plan on the story list.
- **CSV import/export** for tasks, bugs and stories: download template → import → preview with per-row error reasons → only valid rows are written, with a success/failure summary. UTF-8 exports now carry a BOM (no more mojibake in Excel) and attachment columns emit a plain "title + URL".
- **Docs/knowledge base**: drag-to-sort for both categories and documents, move/copy a document, a "recently visited" list, and **document templates** (category tree, template CRUD, "create document from this template").
- **Pivot tables (read-only)**: seven built-ins (including bug assign / bug create / project deviation / product summary / staff workload) rendered with rowspan and two-level headers; the legacy report pages remain available.

### Fixes
- Case import and case-library import **could not read UTF-8 files with a BOM**; both now go through the shared CSV layer (BOM stripping, encoding detection, exact + loose column matching), which also removes a latent column-misalignment bug when column order differs.
- Fixed the doc list "All" view hiding documents that live in a category, and the "all documents" statistic undercounting them.
- Fixed the burn-down chart 500 on projects with no working days (shipped separately as 9.9.1).

### Platform
- All upgrades are now **idempotent** (information_schema probe + `CREATE TABLE IF NOT EXISTS`, conditional seed rows), so jumping versions and re-running the upgrade are both safe.

## What's New (9.8.3_1 → 9.9.0)

### Interface (ported from ZenTao 10.1)
- **Entirely new UI**: the 10.1 application skeleton, 615 page templates, 126 language files and the skin base, ported wholesale.
- **Front-end framework upgraded**: ZUI 1.7 → 1.8.1, with a compatibility layer (`www/theme/default/compat.css` + `www/js/compat.js`) keeping legacy pages render correctly.
- **Three themes**: WenYin purple (default) / Light Blue / Blackberry.
- **New dashboard layout**: the my/product/project/qa dashboards silently migrate to the 10.1 layout (two columns, statistic tiles, progress rings).
- **Full mobile adaptation**: responsive across all three themes; single-column stacking and horizontally scrollable nav on narrow screens.
- **Switchers moved to the 10.1 dropdown mechanism**: the top-left project / product / branch / case-library / module switchers now use the ZUI `dropdown + search-list` component (ajax-loaded with live filtering). The legacy implementation relied on `showSearchMenu`, which was removed with ZUI 1.8.1 and left the switcher unresponsive and misaligned; `product`/`testsuite` also lost their switcher entirely because the menu key they injected into no longer exists in the 10.1 language pack.

### Features (newly ported onto the 9.8.3 core)
- **Activity stream**: date-grouped dynamics (my/company/product/project/user) with bidirectional paging (older/newer) and highlighted major actions.
- **Document favorites**: star/unstar documents and libraries, with a "My Favorites" browse entry and homepage statistics.
- **Parent task date roll-up**: child task date changes are rolled up to the parent task (earliest start / latest deadline).
- **Project overview statistics**: linked story/task/bug counts plus burn-down chart.
- **Batch close for todos**: select and close finished todos in batch.
- **Test report charts**: case result/type/module/runner distribution charts.
- **Project tree view**: node tree rendering with a story/task detail side panel.

### Platform
- **Upgrade flow (community single channel)**: only 9.8.3_1 and later community builds are accepted; official ZenTao databases are explicitly refused to prevent data corruption; a CLI upgrade channel is available.
- **Automated releases**: GitHub Actions builds the full delivery package (full lint + triple version check + content assertions + SHA256 sums).

## Unified Authentication (wenyinos SSO)

This build integrates with the **WenYin Open Source Community unified authentication center**: the ZenTao login page and logout are redirected to the central auth service, with automatic sign-in when you are already logged in on <https://wenyinos.com/auth/> — one account covers both the community forum and ZenTao. Password/profile changes made in ZenTao are synchronized back to the center.

- Connector: [`module/user/ext/`](./module/user/ext/) — configuration and the **on/off switch** (`'enabled' => true/false` in one config file, which restores the native login instantly) are documented in its [README](./module/user/ext/README.md).
- Requires `$config->framework->extensionLevel = 1;` in `config/my.php`.

## MCP Integration (zentao-mcp)

This build ships an MCP (Model Context Protocol) service that lets AI agents maintain ZenTao project management directly from git commits — linking commits to tasks/stories/bugs, driving task status flow and logging effort.

- Client: [`zentao-mcp-py/`](./zentao-mcp-py/) — a single-file Python client (standard library only; requires just `python3` and `git`). Works with any standard stdio MCP client.
- Server side: [`module/mcp/`](./module/mcp/) — self-contained signed endpoints (double MD5 + timestamp freshness ±300s, no user session). **Personal keys only (single channel)**: every account generates its own key in-app at **My → MCP Key** ([`module/my/ext/`](./module/my/ext/), stored in `zt_config`) and puts it in its client's `MCP_SECRET`. All requests — reads and writes — must be signed with a personal key, writes must use the key of the account they claim as `actor` (so no one can impersonate another account), and an account without a key simply cannot use MCP. There is **no shared/team key and no `MCP_STRICT` switch**. Each client keeps its own account and git-author mapping for attribution; per-repo sync state and commit-log assembly live server-side. Optional `MCP_READONLY` / `MCP_IPS` hardening.
- Setup and the full tool list (68 tools): see [`zentao-mcp-py/README.md`](./zentao-mcp-py/README.md), [`zentao-mcp-py/AGENT-GUIDE.md`](./zentao-mcp-py/AGENT-GUIDE.md) and [`AGENTS.md`](./AGENTS.md).

## Installation (via official install.php wizard)

No SQL import is needed — the built-in wizard creates the database, tables, company and admin account. Verified end-to-end on a clean deployment (54/54 tables reported OK by `admin → checkdb` afterwards).

### Prerequisites
- PHP ≥ 8.4 (enforced by the installer; tested on 8.5) with extensions: `pdo`, `pdo_mysql`, `json`, `openssl`, `mbstring`, `zlib`, `curl`, `filter`, `iconv`
- MySQL 5.x (utf8/utf8mb4; tested on 5.7); a MySQL user able to create databases (or pre-create an empty database)
- A web server: Nginx + php-fpm, Apache, or PHP's built-in server for a quick trial

### Steps
1. Point the web server's document root at the `www/` directory. For a quick local trial:
   ```bash
   php -S 127.0.0.1:8080 -t www
   ```
2. Make sure the following are writable by the PHP process: `config/`, `tmp/`, `www/data/`
   ```bash
   chmod -R 777 tmp www/data config    # tighten to the php-fpm user in production
   ```
3. Open `http://<your-host>/install.php` in a browser and follow the 5-step wizard:
   1. **Welcome** — click "开始安装" (Start)
   2. **License** — accept ZPL 1.2 and continue
   3. **Environment check** — all items should pass (PHP version / PDO / extensions / writable `tmp` and `www/data`)
   4. **Database config** — host, port, user, password, database name, table prefix. The wizard creates the database and all tables automatically; leave "清空现有数据" unchecked unless reinstalling over existing data
   5. **Save config & admin account** — the wizard writes `config/my.php` (verify the on-screen content is saved to that path), then fill in company name, admin account and password (optionally import demo data)
4. After "安装成功" (Installation successful), log in with the admin account you just created.
5. **Security — close the installer entry points.** Either delete the files:
   ```bash
   rm www/install.php www/upgrade.php
   ```
   …or keep them and block them at the web server — a hardened config 404s all three residue entries, case- and path-info-insensitive:
   ```nginx
   location ~* /(install|upgrade|checktable)\.php(/|$) { return 404; }
   ```
   With the block in place, an install or upgrade needs **this one line temporarily commented out** (or narrowed to `allow <your-ip>; deny all;`), then restored right after with an `nginx -s reload`. Never lift the `api`/`editor` blocks. The Upgrade section has the exact web procedure and a CLI path that needs no web exposure at all.
6. Optional post-install check: visit `admin → checkdb` ("数据库" consistency check) — all tables should report OK.

> Notes
> - The wizard writes `config/my.php`; keep this file local (it is gitignored) and never commit real credentials.
> - To enable the SSO connector and the MCP module's extension hooks, add `$config->framework->extensionLevel = 1;` to `config/my.php` (see the sections above).
> - If the site is served through a web server, configure the pseudo-static rewrite below before using clean URLs.

## Upgrade

This build has its **own version series**: it ships the ZenTao 9.8.3 business core with the 10.1 interface, so it is compatible with neither upstream 9.8.3 nor upstream 10.x data layouts. The upgrade script is therefore deliberately narrow:

- **Supported sources:** `9.8.3_1` (the first WenYinOS build) and later WenYinOS releases (`9.9.x` onward).
- **Upgrading from an official ZenTao database is refused** — `upgrade.php` shows a "无法升级" (cannot upgrade) page naming the detected version instead of proceeding.
- The one-click flow is `backup warning → 开始升级 (Start) → 升级成功 (done)`; the historical `db/update*.sql` chain and per-version selectors are gone. New releases that need schema changes add one branch in `module/upgrade/model.php::execute()`.

Prebuilt full packages (complete source + the `zentao-mcp-py/` MCP client, with `SHA256SUMS`) are attached to every release on the [Releases page](https://github.com/wenyinos/ZenTaoPMS/releases). Extract over the code root to upgrade in place — `config/my.php`, attachments and caches are left untouched; as root extraction also resets the ownership of `config/`, `tmp/` and `www/data/`, run `chown -R www:www config tmp www/data` (adjust the user) afterwards.

Steps for a WenYinOS → WenYinOS upgrade:

1. **Back up the database** first (the wizard repeats this warning).
2. Deploy the new code over the old tree.
3. Create the safe-file gate: `touch www/ok.txt` (or delete an `ok.txt` older than 1 hour — the flow refuses to run without a fresh one).
4. Run the upgrade — either the web wizard or the CLI:
   - **Web:** if the web server blocks `upgrade.php` (the recommended production state — see Installation step 5), first **temporarily comment out that one 404 rule** (or narrow it to `allow <your-ip>; deny all;`) and reload nginx. Open `http://<your-host>/upgrade.php`, follow the wizard (the current and target versions are shown before you confirm), then **restore the rule and reload again**. Keep the `api`/`editor` blocks enabled throughout.
   - **CLI (no web exposure needed):** with the same PHP binary the site uses, run two commands — this path is unaffected by the web-server block and skips the safe-file gate:
     ```bash
     php bin/ztcli 'http://<your-host>/upgrade-execute.html'
     php bin/ztcli 'http://<your-host>/upgrade-afterExec.html'
     ```
     The first performs the upgrade work, the second stamps the new version into the database.
5. Nothing to restore for the CLI path; for the web path, re-enable the nginx rule (or re-remove the installer files) immediately after finishing.

## CLI Helpers (optional)
```bash
bash bin/init.sh /usr/bin/php http://127.0.0.1:8080    # generate bin/backup.sh, bin/checkdb.sh, ...
php bin/ztcli 'http://127.0.0.1:8080/index.php?m=admin&f=checkdb'
```

## Repository Structure
- `module/`: business modules (`bug`, `story`, `task`, `project`, etc.)
- `framework/`: core runtime, base classes, routing
- `www/`: web entry points and static assets
- `config/`: runtime configuration
- `db/`: SQL schema/bootstrap resources (fresh install only — `zentao.sql`, `demo.sql`)
- `extension/`: extension and customization entry points
- `tmp/`: runtime cache/log/temp data

## Configuration
- Main defaults are in `config/config.php`.
- Put environment-specific overrides in `config/my.php`.
- Do not commit secrets or local-only configuration.

## Nginx Rewrite (Pseudo-static)
Add the following rules in your Nginx `location /` block:

```nginx
if (!-d $request_filename){
set $rule_0 1$rule_0;
}
if (!-f $request_filename){
set $rule_0 2$rule_0;
}
if ($rule_0 = "21"){
rewrite /(.*)$ /index.php/$1 last;
}
```

## PHP 8 Upgrade Notes
- Runtime target supports PHP 8.
- Legacy string offset syntax (`$var{0}`) has been migrated to bracket syntax (`$var[0]`).
- Legacy autoload handling has been aligned with `spl_autoload_register`.
- Dynamic invocations using `call_user_func_array()` were adjusted to avoid PHP 8 named-parameter incompatibility.
- Dynamic nested assignment behavior has been updated for PHP 8 strict object handling.
- After upgrading PHP, clear opcode/cache layers (for example OPcache) before regression checks.

## Development Notes
- This repository does not depend on a Node/Composer build pipeline in its default flow.
- Prefer incremental changes in `extension/` for custom behavior.
- Validate affected flows via UI plus `ztcli` checks.
- **Releases** are automated: pushing a `v9.*` tag (e.g. `v9.9.0`) makes `.github/workflows/release.yml` lint every PHP file, verify the tag equals `config/config.php`'s `$config->version` and `VERSION`, then attach the full source package (top-level layout, extract-over-deploy ready) and the standalone MCP client zip to the GitHub Release. Keep those three version markers in sync before tagging.

## Security and Operations
- Keep `tmp/` and runtime data out of version control.
- Review file permissions for `config/`, `tmp/`, and upload/runtime directories in deployment.
- Keep the install/upgrade residue (`install.php`, `upgrade.php`, `checktable.php`) and the `api`/`editor` debug entry points blocked at runtime; lift only the residue rule for an install/upgrade and restore it immediately (see Installation step 5).
- Run DB consistency checks after database-related changes.

### Scheduled Tasks (cron)

- **Status**: the dev deployment has scheduled tasks disabled (`system.common.global.cron = 0`); browsers no longer request `/cron-ajaxExec-*`, so the 499s and long-lived PHP-FPM workers are gone.
- **What stops**: daily backup, async mail, async webhook delivery, errorlog cleanup, burn-down refresh and task reminders.
- **To re-enable**: do not just flip the admin switch; follow [cron deployment](doc/cron-deployment.md) (keep the switch on, block browser triggers in nginx, run a single CLI daemon).
- With the switch off, `bin/ztcli ... cron-ajaxExec` exits immediately by design.

## License
Z PUBLIC LICENSE 1.2 (see `LICENSE`).
