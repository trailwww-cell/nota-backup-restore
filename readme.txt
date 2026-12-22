=== Nota Backup & Restore – WordPress Backup, Migration & Clone ===
Contributors: wpnota
Tags: backup, database backup, restore, migration, clone
Requires at least: 5.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free WordPress backup & migration plugin: full-site backup, AES-256 encryption, WP-CLI and a standalone installer. Built for shared hosting.

== Description ==

**Nota Backup & Restore** backs up your whole WordPress site — files and database — into a single ZIP with one click. It is built for the hosting most sites actually run on: shared hosting with tight PHP time and memory limits. Backups are processed in small chunks, so every request stays within those limits and large sites do not fail halfway through.

The same ZIP also moves your site. Use the free standalone installer to migrate to a new host or domain, clone a site to a subdirectory or a staging copy, or move a local build to production. No size limits, no premium unlock for migration.

= Why Nota Backup & Restore? =

* **Reliable on shared hosting** — chunked processing with configurable files-per-chunk and MB-per-chunk settings
* **Free migration and cloning** — the standalone installer runs without WordPress and replaces URLs and paths, including inside serialized data
* **Secure by default** — AES-256 encryption for the database and wp-config.php, unguessable backup file names, and downloads that always go through authenticated admin requests
* **Works from the terminal too** — WP-CLI commands (`wp nota`) for developers who prefer the command line
* **Private** — no account, no sign-up and no external API calls in the free version

https://youtu.be/nnVlipQA4Go

= Try It Now — Free Demo =

Want to test the plugin before installing? [Launch a free demo site](https://tastewp.com/new/?pre-installed-plugin-slug=nota-backup-restore&ni=true) with Nota Backup & Restore pre-installed — create a real backup, browse the history, and download the ZIP. No signup required.

= Free Features =

* **One-click full backup** — all WordPress files + database in a single ZIP
* **Selective backup** — database only or files only
* **Chunked ZIP creation** — never times out, even on large sites
* **Configurable chunk settings** — files per chunk and MB per chunk
* **AES-256 encryption** for the database and wp-config.php
* **Custom exclusion rules** — skip any folder or file path
* **Backup history** with status, size, duration and error details
* **Estimated backup size** before you start
* **Dashboard widget** showing last backup status
* **Standalone installer** — migrate to a new domain without WordPress
* **WP-CLI commands** — create, list, verify and manage backups from the terminal (`wp nota`)
* **Server compatibility panel** — shows PHP version, ZipArchive, PDO SQLite availability and more

= Premium Features (Pro Version) =

The following features require the [Pro version](https://www.wp-nota.com/pricing/):

* **SQLite archive format** — faster compression, smaller files, incremental updates (only changed files rewritten)
* **Cloud Storage** — Google Drive, Amazon S3, Wasabi, Dropbox, Microsoft OneDrive, FTP/SFTP
* **Automatic scheduled backups** — daily, weekly, monthly
* **Admin panel restore** — one-click restore directly in WordPress
* **Emergency Recovery** — standalone restore page that works even when WordPress is broken
* **Email notifications** — success and failure alerts
* **Staging environment** — create a staging site, test changes, push to live

Want to see Pro in action first? Every plan starts with a **14-day free trial, no credit card required** — [see plans and start a trial](https://www.wp-nota.com/pricing/).

= Free or Pro: which one do you need? =

* **Free** is for you if you take backups when you decide to, and want to migrate or clone sites at no cost.
* **Pro** is for you if you want backups to run on their own, be copied off your server automatically, and be restorable from the admin panel — or from a standalone page when WordPress itself is down.

= Common Ways to Use It =

* **Before an update** — take a quick backup before updating WordPress core, plugins or themes
* **Moving to a new host** — back up on the old server, run the installer on the new one
* **Changing domains** — URLs and file paths are replaced automatically
* **Local to live** — build on your computer, then move the whole site to production
* **Staging copies and clones** — duplicate a site into a subdirectory, subdomain or another server for testing
* **Database-only snapshots** — back up just the database, or just selected tables with WP-CLI, before risky changes

= How It Works =

1. Go to **Nota Backup** in the WordPress admin sidebar
2. Click **Start Backup**
3. The plugin creates a ZIP file of all your files and database
4. Download the ZIP from the backup list

= Migrate or Clone Your WordPress Site =

Nota Backup & Restore doubles as a free WordPress migration and cloning tool:

* **Move to a new host** — back up on the old server, restore on the new one with the standalone installer
* **Change your domain** — all URLs and file paths are replaced automatically, including inside serialized PHP data
* **Clone a site** — duplicate your site to a subdirectory or a new server for testing or development
* **Transfer from local to live** — build locally, then move the entire site to production in minutes

No size limits, no premium unlock for migration — the standalone installer is included in the free version.

= Standalone Installer =

The installer is a standalone migration tool that runs without WordPress. It is downloaded separately from the admin panel — it is not bundled inside the backup ZIP:

1. Download the backup ZIP and the Installer PHP file from the backup list
2. Upload both files to the new server's web root
3. Open `https://newdomain.com/installer_{backup_name}.php`
4. The installer extracts the ZIP, then prompts for new database credentials and new site URL
5. Follow the step-by-step wizard — URLs and paths are replaced throughout the database

= WP-CLI Commands =

Nota Backup & Restore includes WP-CLI commands for developers who prefer the terminal: take a quick backup before a risky change, check what is stored, or generate the migration installer without opening the dashboard. Commands return standard exit codes.

`wp nota backup` — Create a backup.
* `--type=<full|db|files>` — what to back up (default: full)
* `--tables=<a,b,c>` — limit the database export to specific tables
* `--exclude=<path1,path2>` — exclude files/folders (relative paths resolve against the WordPress root)
* `--encrypt` — encrypt with the saved AES-256 password
* `--notes=<text>` — store a note with the backup
* `--porcelain` — output only the resulting filename

`wp nota list` — List backups (`--format=table|json|csv|ids`).
`wp nota info <id>` — Show details for one backup.
`wp nota verify <id>` — Check that a backup archive exists and is readable.
`wp nota download <id> [--output=<path>]` — Copy a backup file to a chosen location.
`wp nota installer <id> [--output=<path>]` — Generate the standalone migration installer for a backup.
`wp nota delete <id> | --all | --keep=<n> [--yes]` — Delete backups.
`wp nota status` — Show the current backup engine status.
`wp nota cleanup` — Clear a stuck/interrupted backup state.

Examples:

`wp nota backup --type=full --notes="before theme update"`
`wp nota backup --type=db --tables=wp_posts,wp_postmeta`
`wp nota backup --exclude=wp-content/uploads/videos,wp-content/cache --encrypt`
`wp nota list --format=json`

In-dashboard restore is a Pro feature; on the free version, use `wp nota installer <id>` to migrate via the standalone installer.

== Installation ==

1. Upload the `nota-backup-restore` folder to `/wp-content/plugins/`
2. Activate the plugin through the **Plugins** menu in WordPress
3. Go to **Nota Backup** in the WordPress admin sidebar
4. Create your first backup with one click

== Frequently Asked Questions ==

= Does it work on shared hosting? =
Yes. Nota Backup & Restore is built specifically for shared hosting. Chunked processing keeps every request well within PHP time limits and memory constraints.

= What is included in a full backup? =
All WordPress files (themes, plugins, uploads, wp-content) plus the complete MySQL database, packaged into a single ZIP file.

= Can I schedule automatic backups? =
Automatic scheduled backups require the Pro version. The free version supports on-demand (manual) backups.

= What happens if a backup fails halfway through? =
The plugin detects and cleans up incomplete backups automatically. Error details are logged to backup history.

= Is AES-256 encryption secure? =
Yes. The database and wp-config.php are encrypted with AES-256-CBC. The encryption key is derived from your password using SHA-256.

= Can I restore to a different domain? =
Yes. The standalone installer handles full migrations. It replaces all URLs and paths — including inside serialized PHP data — so WordPress loads correctly on the new domain.

= How do I clone a WordPress site? =
Create a full backup, then download the backup ZIP and the installer file. Upload both to the destination — a subdirectory, a subdomain, or a completely different server — and run the installer. It extracts the files, imports the database, and updates all URLs. Your clone is ready in minutes.

= How do I migrate WordPress to a new host? =
Download the backup ZIP and the Installer PHP file from the backup list. Upload both to the new server's web root, open the installer in your browser, enter the new database credentials and site URL, and the wizard handles the rest — including replacing all URLs in the database.

= How do I backup WordPress for free? =
Install Nota Backup & Restore, go to Nota Backup in the WordPress admin sidebar, and click Start Backup. No account or configuration required. Full site backups (files + database) are completely free.

= Should I back up before updating WordPress, plugins or themes? =
Yes. Updates are one of the most common reasons a site breaks. Click **Start Backup** before you update: a database-only backup is quick, and a full backup also protects your files. If something goes wrong you have a copy to restore from.

= Can I restore a backup on the free version? =
Yes, using the standalone installer: download the backup ZIP and the installer file, upload both to the destination, and run the installer. It extracts the files and imports the database. One-click restore inside the WordPress admin, and Emergency Recovery for a site that no longer loads, are Pro features.

= Where are my backups stored, and can I send them off-site? =
Backups are stored in a protected folder on your server, and you can download any ZIP from the backup list. A backup that only lives on the server it protects is lost if that server fails, so keep a copy elsewhere. Automatic upload to Google Drive, Amazon S3, Wasabi, Dropbox, Microsoft OneDrive and FTP/SFTP is available in the [Pro version](https://www.wp-nota.com/pricing/).

= Are my backup files protected from direct download? =
Backup file names include a random suffix, the backup folder denies direct HTTP access, and downloads always go through authenticated admin requests.

= Is there a free trial of Pro? =
Yes. Every Pro plan starts with a 14-day free trial, no credit card required. You can start one from the [pricing page](https://www.wp-nota.com/pricing/).

= Can I try the plugin without installing it? =
Yes. [Launch a free demo site](https://tastewp.com/new/?pre-installed-plugin-slug=nota-backup-restore&ni=true) with the plugin pre-installed — create a real backup, browse the history and download the ZIP. No signup required.

= Does this plugin support SQLite backups? =
The plugin detects whether your server has PDO_SQLite available and shows the result in the Site Information panel on the backup page. SQLite backup format — which produces faster, smaller archives and supports incremental updates (only changed files are rewritten) — is available in the [Pro version](https://www.wp-nota.com/pricing/). The free version uses standard ZIP format.

= Does the free version connect to any external services? =
No. The free version makes no external API calls. The only external link is the "Upgrade to Pro" button, which opens `https://www.wp-nota.com/pricing/` in a new tab.

== External Services ==

This plugin does **not** connect to any external APIs or services. No data is transmitted to any third party. All backup processing (ZIP creation, database export, encryption) runs entirely on your own server.

The plugin displays a link to `https://www.wp-nota.com/pricing/` in the admin UI. This is a plain HTML hyperlink — clicking it opens the page in a new browser tab. No data of any kind is sent to this URL by the plugin.

Because no external service is used, no Terms of Use or Privacy Policy link is applicable to this plugin.

Note: The Pro version (distributed separately, not hosted on WordPress.org) connects to third-party cloud storage services (Google Drive, Amazon S3, Wasabi, Dropbox, Microsoft OneDrive, FTP/SFTP). That code is not present in this plugin.

== Screenshots ==

1. Database-only backup — choose exactly which tables go into the backup, see the estimated size and start with one click.
2. Files-only backup — pick the folders and files to include.
3. Backup list — status, size and creation time for every backup, with download and other actions.
4. Backup history and statistics — totals, a list view and a calendar view.
5. General settings — tune ZIP chunk size and files per chunk for shared hosting, and turn on AES-256 encryption.
6. Exclusions — skip cache folders, server config files or any custom path.

== Changelog ==

= 2.4.1 =
* Improvement: "Upgrade to Pro" links now say which screen they were opened from, so we can see which Pro features people are most interested in. Nothing is sent unless you click a link.
* Improvement: Clearer description of the WP-CLI commands.

= 2.4.0 =
* Security: Stronger backup encryption — the password is now turned into a key with PBKDF2-SHA256 (600,000 rounds) and a random salt per file, so a leaked backup is far harder to brute-force. Encrypted files also carry an integrity check (HMAC): a wrong password or a damaged/modified file is reported clearly instead of restoring corrupted data. Backups made with earlier versions still restore normally.
* Security: If encryption is on but the saved password cannot be read (for example after the site's security keys changed), the backup now stops with an error instead of silently running unencrypted — or, in rare cases, being encrypted with an unreadable password nobody knows.
* Security: New encryption passwords must be at least 12 characters; passwords that would be altered when saved (HTML tags, line breaks, tabs, leading/trailing spaces) are rejected. Passwords already saved keep working.
* Improvement: The encrypted database is encrypted and decrypted as a stream, so large databases no longer have to fit in memory.
* Improvement: The plugin's screens have a new, cleaner design — Backups, History, Logs, Settings and the installer — with the same features as before.
* Improvement: The interface is now fully translated into Turkish, German, Spanish and French.
* Fix: Admin notices from other plugins that use WordPress's older "updated fade" style were invisible on this plugin's pages but still left an empty gap; they now show normally, above the plugin's header.
* Fix: On Windows hosts, files were stored in the ZIP with "\" paths — wp-config.php was not encrypted and folder exclusions (including the backup folder itself) did not match. Backups made this way by earlier versions now restore correctly with the installer.
* Fix: Folders linked into the site (symlinks/junctions) were stored with their absolute server path and ignored exclusions — files are now stored under their path inside the site. Old archives containing such entries no longer stop the installer.
* Fix: Files-only backups now record that wp-config.php is encrypted, and the installer has a finish screen for files-only backups: it restores the encrypted wp-config.php with your password (keeping an existing one unless you choose to replace it) and deletes the installer files — previously the installer and the archive stayed on the server.
* Fix: The installer now reports a wp-config.php decryption error instead of continuing silently.

= 2.3.3 =
* New: Dismissible Black Friday / Cyber Monday 2026 admin notice (teaser 24–26 Nov, live offer 27 Nov – 1 Dec) shown only to administrators on the Dashboard, Plugins page and the plugin's own pages — no network requests, permanently dismissible with one click

= 2.3.2 =
* Fix: Several core functions (chunk processing, cron handling, cleanup, initialization) were not guarded against redeclaration the way the Pro edition's equivalents already were — on a site where this plugin's files were not yet fully up to date, this could still trigger the same "cannot redeclare" fatal that 2.3.1 addressed for a different function. All shared functions and class files are now consistently guarded on both editions, so this class of conflict cannot recur regardless of which edition's files happen to be older on a given site.

= 2.3.1 =
* Fix: Activating the Pro version while this free plugin was still active could trigger a fatal error instead of a clean handover — the Pro version's free-edition detection was broken and never matched, so both editions loaded their identically-named classes in the same request. The free edition now steps aside correctly when the Pro version is active.

= 2.3.0 =
* New: WP-CLI support — manage backups from the terminal with `wp nota` (backup, list, info, verify, download, installer, delete, status, cleanup)
* New: `wp nota backup` supports `--type`, `--tables`, `--exclude`, `--encrypt`, `--notes` and `--porcelain` for scripting and CI/CD
* New: `wp nota cleanup` clears a stuck or interrupted backup state from the command line
* Improvement: Standalone installer generation refactored into a shared helper used by both the admin panel and WP-CLI

= 2.2.2 =
* Improvement: Minor UI and code quality improvements

= 2.2.1 =
* New: Archive format indicator on backup page — shows active format (ZIP) with a note that SQLite format is available in Pro
* New: PDO_SQLite detection in Site Information panel — shows whether your server supports the SQLite archive format
* New: Archive Format section in Settings — displays ZIP as active and SQLite as a Pro-locked option

= 2.2.0 =
* Added calendar view to backup history page
* Fixed history view toggle buttons

= 2.1.9 =
* Improved admin notice and post-backup review prompt messages for clarity

= 2.1.8 =
* Security: Backup ZIP filenames now include a random suffix — site slug + timestamp alone could be brute-forced, and the ZIP contains wp-config.php plus the full database
* Security: Installer state and log files now use unguessable names derived from the backup archive name (DB credentials were stored in a fixed-name state file during migration)
* Security: Backup directory .htaccess now denies ALL direct HTTP access (downloads always go through authenticated admin-ajax); existing installs upgraded automatically
* Security: Admin warning when leftover installer/migration files (installer, SQL dump, state files, backup ZIP) are detected in the site root, with one-click safe deletion
* Security: Installer CSRF token no longer stored in a web-accessible file
* Improvement: Installer ZIP extraction is now chunked (~400 files / ~80 MB per request) with progress display — no more proxy timeouts on multi-GB sites
* Fix: Site Changes bar "WordPress updated" detection never worked — the wp_version column was missing from the backups table; added with automatic migration
* Fix: Site Changes bar counted deleted backups as the last backup — a deleted backup is not a restore point
* Fix: Leftover-files security notice could stay hidden for hours after a migration due to caching — now scans fresh on every admin page load
* Fix: History page "Register" button for orphan backups did nothing — its script was attached before the script handle was registered, so WordPress silently dropped it

= 2.1.7 =
* New: Real-time activity log panel during backup — shows DB export, file list, ZIP progress and completion in a terminal-style display
* Fix: Plugin Check warnings for non-sanitized JSON POST inputs (selected_paths, selected_tables) — sanitization happens correctly after json_decode

= 2.1.6 =
* New: Selective backup — Database Only and Files Only modes are now free (with table/folder picker)
* Fix: Checkbox visually not showing as checked in Settings > Exclusions
* Fix: Plugin language files now load correctly (load_textdomain with direct path)

= 2.1.5 =
* Fix: Backup log entries now show their real timestamps instead of all showing the finalize/cleanup time

= 2.1.4 =
* New: Review notice — admin banner shown 14 days after activation (plugin pages only) with remind/dismiss options
* New: Backup success review prompt — appears after each successful backup with one-click dismiss

= 2.1.3 =
* New: Settings > Exclusions — "Skip .ini files in WordPress root" option (default on); prevents php.ini / .user.ini from being included in backups and causing issues after migration
* New: Settings > Exclusions — Staging tab added with PRO badge
* Fix: Installer URL replace infinite loop on tables with non-UTF-8 primary keys (e.g. wp_wffilemods); cursor now base64-encoded in state
* Fix: Installer state save failure on non-UTF-8 database content (JSON_INVALID_UTF8_SUBSTITUTE)
* Fix: Installer MySQL error 1293 — TIMESTAMP multi-default incompatibility with MySQL 5.5 now auto-corrected
* Fix: Installer progress bar resetting on every replace chunk
* Fix: AJAX permission/nonce error showed generic "DB init failed." instead of actual message

= 2.1.2 =
* New: Site Changes Bar — shows what changed since the last backup (WordPress update, plugin/theme changes, new uploads) in the main backup card

= 2.1.1 =
* New: Activity Logs system — wpbn_logs DB table stores per-backup log entries (info/warning/error) for debugging and audit
* New: Logs admin page — backup rows are collapsible, showing timestamps and level badges; system-level logs shown separately
* New: Log retention setting — keep logs for last N backups (default 20), configurable from the Logs page

= 2.1.0 =
* New: Backup Encryption (AES-256) is now a free feature — password stored securely using WordPress secret keys
* New: Remove Encryption button in Settings to clear saved encryption password
* Fix: pollBackupStatus() now has a max retry limit (20) to prevent infinite polling on stale state
* Fix: ZIP close() failure recovery now rolls back offset to prevent double-processing files
* Cleanup: Removed dead and premium-only code from free plugin (restore engine stubs, cloud handlers, duplicate JS functions)

= 2.0.9 =
* New: French (fr_FR) translation added

= 2.0.8 =
* New: Cache directory exclusions moved to Settings — checkboxes for W3TC, WP Super Cache, WP Rocket, Divi, WP-Optimize, Breeze cache folders
* Improvement: Cache exclusion paths no longer hardcoded — stored in database, configurable per site

= 2.0.7 =
* Fix: Backup directory moved to uploads folder (`wp-content/uploads/nota-backup-restore`) per wp.org guidelines
* Fix: Removed PclZip fallback and global `PCLZIP_TEMPORARY_DIR` constant — ZipArchive is required

= 2.0.6 =
* Fix: Orphaned backup state (PHP killed mid-backup) now creates a failed record automatically via hourly cron — no longer requires opening the admin panel

= 2.0.5 =
* Fix: Removed non-functional notification code (email settings, test email handler) that was included but had no effect in the free version
* New: Backup type selector replaced with visual cards (Full, Database Only, Files Only)
* Improvement: File sizes in GB now display two decimal places (e.g. 1.34 GB)
* Improvement: ZIP chunk size is now auto-calculated based on available server memory
* Improvement: Files per chunk automatically scales with chunk size, with optional manual override in Settings

= 2.0.4 =
* Improvement: Smart chunk size auto-calculation based on server memory
* Improvement: Files per chunk auto-derived from chunk size (chunk MB × 40)

= 2.0.3 =
* Fix: Removed scheduled backup cron hook and callback — scheduled backups are a Pro feature and must not exist as locked code in the free version (Guideline 5)
* Fix: Removed `wpbn_run_cron_now` AJAX action that returned a premium-only error
* Fix: Removed cron schedule interval definitions (wpbn_daily, wpbn_weekly, etc.) which were only used for scheduled backups
* Fix: Removed `assets/icon-128x128.png` from plugin ZIP — plugin assets must be uploaded separately via SVN

= 2.0.2 =
* Fix: Estimated backup size now works — `wpbn_size_estimate` AJAX handler was missing and has been added
* Fix: DB health check and test email AJAX handlers were missing and have been added
* Security: `installer-template.php` removed from plugin; backup ZIPs no longer contain `installer.php` — the installer is now generated on demand and downloaded separately from the admin panel as a `.php` file, never written to the server filesystem

= 2.0.1 =
* Fix: Removed bundled-but-locked feature stubs to comply with WordPress.org Guideline 5 (Trialware)
* Fix: installer-template.php security hardening — removed error_reporting(E_ALL), capped max_execution_time to 3600, fixed CSRF token output escaping, sanitized HTTP_HOST
* New: Standalone installer is now downloaded separately alongside the backup ZIP — upload both to the new server, open installer.php, and it extracts the ZIP and migrates the database automatically

= 2.0.0 =
* New: Free version released on WordPress.org as "Nota Backup & Restore"
* Removed: Freemius SDK — no longer required in the free version
* Removed: Cloud storage code — available in Pro version only
* Removed: Restore engine — available in Pro version only
* Removed: Emergency Recovery — available in Pro version only

= 1.9.7 =
* New: "Files Per Chunk" setting — configures how many files are processed per ZIP request
* Fix: ZIP Chunk Size (MB) setting now correctly limits bytes per request during ZIP creation

= 1.9.6 =
* Fix: Plugin deactivation now clears scheduled cron events to prevent orphaned tasks
* Fix: Critical file write operations now return proper errors on failure instead of silently corrupting the backup

= 1.9.5 =
* Improvement: Database export now streams directly to disk in 500-row batches — prevents out-of-memory errors on large databases

= 1.4.3 =
* Fix: Bootstrap CSS now bundled locally instead of loaded from CDN
* Fix: Wrapped all admin_url() calls with esc_url()

= 1.0.0 =
* Initial release
