<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template-local variables included from a class method, not true globals
if ( ! defined( 'ABSPATH' ) ) exit;

// ── Hero data ────────────────────────────────────────────────────────────
global $wpdb;
$wpbn_tl_rows = $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    "SELECT * FROM {$wpdb->prefix}wpbn_backups WHERE created_at >= %s ORDER BY created_at ASC",
    gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS )
) );
$wpbn_last = null;
foreach ( (array) $backups as $wpbn_b ) {
    if ( ! in_array( $wpbn_b->status, array( 'failed', 'pending' ), true ) ) { $wpbn_last = $wpbn_b; break; }
}
if ( $wpbn_last ) {
    $wpbn_last_ts  = strtotime( $wpbn_last->created_at . ' UTC' );
    /* translators: %s: human-readable time difference, e.g. "2 hours" */
    $wpbn_title    = sprintf( __( 'Last backup %s ago', 'nota-backup-restore' ), human_time_diff( $wpbn_last_ts, time() ) );
    $wpbn_subtitle = '<b>' . esc_html( wpbn_size_format( (int) $wpbn_last->filesize ) ) . '</b>, '
                   . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $wpbn_last_ts ) );
} else {
    $wpbn_title    = __( 'No backups yet.', 'nota-backup-restore' );
    $wpbn_subtitle = esc_html__( 'No backups yet. Create your first backup above.', 'nota-backup-restore' );
}
$exclude_paths = array_filter( (array) ( $settings['exclude_paths'] ?? array() ) );

WPBN_UI::sprite();
?>
<div class="wrap wpbn-wrap">
<?php
WPBN_UI::header( array(
    'active'   => 'main',
    'title'    => $wpbn_title,
    'subtitle' => $wpbn_subtitle,
    'actions'  => '<button type="button" class="btn btn-onink btn-lg" id="wpbn-hero-start">' . WPBN_UI::icon( 'layers' ) . esc_html__( 'Start Backup', 'nota-backup-restore' ) . '</button>',
    'extra'    => WPBN_UI::timeline( (array) $wpbn_tl_rows, null ),
) );
?>

 <div class="notice notice-info inline wpbn-upgrade-notice" style="display:flex;align-items:center;gap:16px;padding:12px 16px;margin:0 0 18px;border-radius:10px;">
  <div style="flex:1;">
   <strong>Nota Backup &amp; Restore — <?php esc_html_e( 'Free', 'nota-backup-restore' ); ?></strong>
   <p style="margin:2px 0 0;font-size:13px;color:#5E6B80;"><?php esc_html_e( 'Cloud storage, restore wizard, scheduled backups & more require the premium version.', 'nota-backup-restore' ); ?></p>
  </div>
  <a href="<?php echo esc_url( wpbn_upgrade_url( 'main-banner' ) ); ?>" class="btn btn-primary btn-sm" target="_blank" rel="noopener"><?php esc_html_e( 'Upgrade to Pro', 'nota-backup-restore' ); ?> &#x2192;</a>
 </div>

 <div class="wpbn-grid">
 <!-- Create New Backup -->
 <div class="card">
    <div class="card-header">
     <?php esc_html_e( 'Create New Backup', 'nota-backup-restore' ); ?>
    </div>
    <div class="card-body">

     <div id="wpbn-site-changes-bar" class="wpbn-notice-line" style="display:none;">
      <?php echo WPBN_UI::icon( 'chart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <div id="wpbn-site-changes-content" style="flex:1;"></div>
      <button type="button" id="wpbn-site-changes-dismiss" class="wpbn-iconbtn" style="width:24px;height:24px;border:0;background:transparent;" title="<?php esc_attr_e( 'Dismiss', 'nota-backup-restore' ); ?>"><?php echo WPBN_UI::icon( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
     </div>

     <input type="hidden" id="wpbn-backup-type" value="full">
     <div class="mb-3">
      <label class="form-label"><?php esc_html_e( 'Backup Type', 'nota-backup-restore' ); ?></label>
      <div class="wpbn-btype-cards">
       <button type="button" class="wpbn-btype-card wpbn-btype-card--active" data-btype="full">
        <span class="wpbn-btype-icon"><?php echo WPBN_UI::icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
        <span class="wpbn-btype-text"><span class="wpbn-btype-title"><?php esc_html_e( 'Full', 'nota-backup-restore' ); ?></span><span class="wpbn-btype-desc"><?php esc_html_e( 'Files + Database', 'nota-backup-restore' ); ?></span></span>
       </button>
       <button type="button" class="wpbn-btype-card" data-btype="db_only">
        <span class="wpbn-btype-icon"><?php echo WPBN_UI::icon( 'db' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
        <span class="wpbn-btype-text"><span class="wpbn-btype-title"><?php esc_html_e( 'Database Only', 'nota-backup-restore' ); ?></span><span class="wpbn-btype-desc"><?php esc_html_e( 'SQL tables only', 'nota-backup-restore' ); ?></span></span>
       </button>
       <button type="button" class="wpbn-btype-card" data-btype="files_only">
        <span class="wpbn-btype-icon"><?php echo WPBN_UI::icon( 'folder' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
        <span class="wpbn-btype-text"><span class="wpbn-btype-title"><?php esc_html_e( 'Files Only', 'nota-backup-restore' ); ?></span><span class="wpbn-btype-desc"><?php esc_html_e( 'No database', 'nota-backup-restore' ); ?></span></span>
       </button>
      </div>
      <!-- Table picker — shown only when Database Only is selected -->
      <div id="wpbn-table-picker" style="display:none;margin-top:12px;">
       <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;gap:8px;">
        <span class="form-text" style="margin:0;" id="wpbn-table-picker-hint"><?php esc_html_e( 'All tables will be backed up.', 'nota-backup-restore' ); ?></span>
        <div style="display:flex;gap:6px;flex-shrink:0;">
         <button type="button" id="wpbn-table-picker-all" class="btn btn-outline-secondary btn-sm"><?php esc_html_e( 'Select All', 'nota-backup-restore' ); ?></button>
         <button type="button" id="wpbn-table-picker-none" class="btn btn-outline-secondary btn-sm"><?php esc_html_e( 'Deselect All', 'nota-backup-restore' ); ?></button>
        </div>
       </div>
       <div id="wpbn-table-picker-list" class="wpbn-modal-list" style="max-height:260px;"></div>
      </div>

      <!-- File picker — shown only when Files Only is selected -->
      <div id="wpbn-file-picker" style="display:none;margin-top:12px;">
       <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;gap:8px;">
        <span class="form-text" style="margin:0;" id="wpbn-picker-hint"><?php esc_html_e( 'No items selected — all files will be backed up and exclusion rules apply.', 'nota-backup-restore' ); ?></span>
        <div style="display:flex;gap:6px;flex-shrink:0;">
         <button type="button" id="wpbn-picker-select-all" class="btn btn-outline-secondary btn-sm"><?php esc_html_e( 'Select All', 'nota-backup-restore' ); ?></button>
         <button type="button" id="wpbn-picker-select-none" class="btn btn-outline-secondary btn-sm"><?php esc_html_e( 'Deselect All', 'nota-backup-restore' ); ?></button>
        </div>
       </div>
       <div id="wpbn-file-picker-tree" class="wpbn-modal-list" style="max-height:260px;">
        <div style="color:#8B96A8;font-size:13px;"><?php esc_html_e( 'Loading…', 'nota-backup-restore' ); ?></div>
       </div>
      </div>

      <div id="wpbn-exclusion-notice" class="form-text mt-2" style="display:none;">
       <?php if ( ! empty( $exclude_paths ) ): ?>
       <a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-backup-nota-settings&tab=exclude' ) ); ?>"><?php esc_html_e( 'Exclusion rules', 'nota-backup-restore' ); ?></a> <?php
       /* translators: %d: number of excluded paths */
       printf( esc_html( _n( 'will be applied (%d path excluded).', 'will be applied (%d paths excluded).', count( $exclude_paths ), 'nota-backup-restore' ) ), count( $exclude_paths ) ); ?>
       <?php else: ?>
       <?php esc_html_e( 'No exclusion rules defined.', 'nota-backup-restore' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-backup-nota-settings&tab=exclude' ) ); ?>"><?php esc_html_e( 'Add exclusions', 'nota-backup-restore' ); ?></a> <?php esc_html_e( 'in Settings if needed.', 'nota-backup-restore' ); ?>
       <?php endif; ?>
      </div>
     </div>

     <!-- Cloud storage upsell row -->
     <div class="wpbn-notice-line" style="background:#FAFBFC;border:1px solid var(--wpbn-line);color:var(--wpbn-text);align-items:center;">
      <?php echo WPBN_UI::icon( 'cloud' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
      <div style="flex:1;">
       <strong><?php esc_html_e( 'Cloud Storage', 'nota-backup-restore' ); ?></strong> &mdash; <?php esc_html_e( 'Upload backups to Google Drive, S3, Wasabi, Dropbox, OneDrive or FTP.', 'nota-backup-restore' ); ?>
      </div>
      <a href="<?php echo esc_url( wpbn_upgrade_url( 'main-cloud' ) ); ?>" class="wpbn-pro-badge" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'nota-backup-restore' ); ?></a>
     </div>

     <div class="mb-3">
      <label class="form-label" for="wpbn-notes"><?php esc_html_e( 'Notes (optional)', 'nota-backup-restore' ); ?></label>
      <input type="text" id="wpbn-notes" class="form-control" placeholder="<?php esc_attr_e( 'e.g. Before plugin update', 'nota-backup-restore' ); ?>">
     </div>

     <div class="wpbn-size-bar" id="wpbn-size-estimate-bar">
      <span class="size-label"><?php echo WPBN_UI::icon( 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Estimated size:', 'nota-backup-restore' ); ?></span>
      <span class="size-value" id="wpbn-size-est-val"><?php esc_html_e( 'Calculating…', 'nota-backup-restore' ); ?></span>
      <span class="size-detail" id="wpbn-size-est-detail"></span>
      <button type="button" id="wpbn-size-refresh" class="size-refresh" title="<?php esc_attr_e( 'Refresh', 'nota-backup-restore' ); ?>"><?php echo WPBN_UI::icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
     </div>

     <div id="wpbn-db-health-bar" style="display:none;margin-bottom:14px;"></div>

     <div class="wpbn-start-row">
      <button class="btn btn-primary btn-hero" id="wpbn-start-backup">
       <?php echo WPBN_UI::icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Start Backup', 'nota-backup-restore' ); ?>
      </button>
      <span class="wpbn-start-meta">
       <?php esc_html_e( 'Archive format:', 'nota-backup-restore' ); ?> <?php esc_html_e( 'ZIP', 'nota-backup-restore' ); ?>
       <span style="display:block;margin-top:2px;max-width:60ch;"><?php
        /* translators: %s: upgrade URL */
        printf( wp_kses( __( 'SQLite format (faster, smaller files, supports incremental updates) is available in <a href="%s" target="_blank" rel="noopener">Pro</a>.', 'nota-backup-restore' ), array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) ) ), esc_url( wpbn_upgrade_url( 'main-sqlite' ) ) );
       ?></span>
      </span>
     </div>

     <div id="wpbn-progress" style="display:none;margin-top:20px;">
      <div class="progress"><div class="progress-bar" id="wpbn-progress-inner" style="width:0%"></div></div>
      <p id="wpbn-progress-msg" class="wpbn-progress-msg"><?php esc_html_e( 'Preparing backup…', 'nota-backup-restore' ); ?></p>
     </div>
     <div id="wpbn-activity-log" style="display:none;margin-top:8px;padding:10px 14px;font-size:12px;line-height:1.75;max-height:180px;overflow-y:auto;"></div>
    </div>
 </div>

 <aside>
  <div class="card">
   <div class="card-header"><?php esc_html_e( 'Auto Backup', 'nota-backup-restore' ); ?>
    <span class="wpbn-panel-act"><a href="<?php echo esc_url( wpbn_upgrade_url( 'main-autobackup' ) ); ?>" target="_blank" rel="noopener" class="wpbn-pro-badge"><?php esc_html_e( 'Get Pro', 'nota-backup-restore' ); ?></a></span>
   </div>
   <div class="card-body">
    <dl class="wpbn-kv"><div><dt><?php esc_html_e( 'Auto Backup', 'nota-backup-restore' ); ?></dt><dd><?php esc_html_e( 'Disabled', 'nota-backup-restore' ); ?></dd></div></dl>
   </div>
  </div>

  <!-- Site Information -->
  <div class="card">
   <div class="card-header"><?php esc_html_e( 'Site Information', 'nota-backup-restore' ); ?></div>
   <div class="card-body">
    <ul class="wpbn-checks" style="margin-bottom:16px;">
     <li><?php echo extension_loaded( 'zip' ) ? WPBN_UI::icon( 'check', 'is-ok' ) . esc_html__( 'ZipArchive (PHP)', 'nota-backup-restore' ) : WPBN_UI::icon( 'alert', 'is-warn' ) . esc_html__( 'ZipArchive not available', 'nota-backup-restore' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
     <li><?php echo extension_loaded( 'pdo_sqlite' ) ? WPBN_UI::icon( 'check', 'is-ok' ) : WPBN_UI::icon( 'alert', 'is-warn' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'PDO_SQLite', 'nota-backup-restore' ); ?>: <?php echo extension_loaded( 'pdo_sqlite' ) ? esc_html__( 'Available', 'nota-backup-restore' ) : esc_html__( 'Not available', 'nota-backup-restore' ); ?> <span class="wpbn-pro-badge">PRO</span></span></li>
     <li><?php echo WPBN_UI::icon( 'check', 'is-ok' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'WP-CLI', 'nota-backup-restore' ); ?>: <code>wp nota</code></span></li>
    </ul>
    <dl class="wpbn-kv">
     <div><dt><?php esc_html_e( 'Site URL', 'nota-backup-restore' ); ?></dt><dd><?php echo esc_html( get_site_url() ); ?></dd></div>
     <div><dt><?php esc_html_e( 'WP Version', 'nota-backup-restore' ); ?> / <?php esc_html_e( 'PHP Version', 'nota-backup-restore' ); ?></dt><dd><?php echo esc_html( get_bloginfo( 'version' ) ); ?> / <?php echo esc_html( PHP_VERSION ); ?></dd></div>
     <div><dt><?php esc_html_e( 'Max Backups', 'nota-backup-restore' ); ?></dt><dd><?php echo esc_html( $settings['max_backups'] ?? '5' ); ?></dd></div>
     <div><dt><?php esc_html_e( 'Backup Dir', 'nota-backup-restore' ); ?></dt><dd><code style="font-size:12px;word-break:break-all;"><?php echo esc_html( WPBN_BACKUP_DIR ); ?></code></dd></div>
     <div><dt><?php esc_html_e( 'Exclusions', 'nota-backup-restore' ); ?></dt><dd style="font-weight:400;"><?php if ( ! empty( $exclude_paths ) ): ?>
      <details>
       <summary style="cursor:pointer;color:var(--wpbn-accent);"><?php
       /* translators: %d: number of excluded paths */
       printf( esc_html( _n( '%d path excluded', '%d paths excluded', count( $exclude_paths ), 'nota-backup-restore' ) ), count( $exclude_paths ) ); ?></summary>
       <ul style="margin:6px 0 0 14px;padding:0;font-size:12.5px;line-height:1.8;">
        <?php foreach ( $exclude_paths as $ep ): ?>
        <li><code><?php echo esc_html( $ep ); ?></code></li>
        <?php endforeach; ?>
       </ul>
      </details>
     <?php else: ?>
      <span class="text-muted"><?php esc_html_e( 'None', 'nota-backup-restore' ); ?> &#x2014; <a href="<?php echo esc_url( admin_url( 'admin.php?page=wp-backup-nota-settings&tab=exclude' ) ); ?>"><?php esc_html_e( 'add rules', 'nota-backup-restore' ); ?></a></span>
     <?php endif; ?></dd></div>
    </dl>
   </div>
  </div>
 </aside>
 </div><!-- /.wpbn-grid -->

 <!-- Backup List -->
 <div class="card">
  <div class="card-header">
   <span><?php esc_html_e( 'Backups', 'nota-backup-restore' ); ?></span>
   <span class="wpbn-panel-act">
    <span id="wpbn-cleanup-msg" class="wpbn-panel-sub"></span>
    <button class="btn btn-outline-secondary btn-sm" id="wpbn-cleanup-orphans" title="<?php esc_attr_e( 'Clean up leftover temporary files and folders', 'nota-backup-restore' ); ?>"><?php echo WPBN_UI::icon( 'broom' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( WPBN_UI::plain( __( '🧹 Clean Temp Files', 'nota-backup-restore' ) ) ); ?></button>
    <button class="btn btn-outline-secondary btn-sm" id="wpbn-refresh-list"><?php echo WPBN_UI::icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Refresh', 'nota-backup-restore' ); ?></button>
   </span>
  </div>
  <div class="card-body p-0">
   <div id="wpbn-backup-list">
    <?php if ( empty( $backups ) ): ?>
    <p class="wpbn-empty"><?php esc_html_e( 'No backups yet. Create your first backup above.', 'nota-backup-restore' ); ?></p>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table table-hover mb-0">
     <thead>
      <tr>
       <th><?php esc_html_e( 'Filename', 'nota-backup-restore' ); ?></th>
       <th><?php esc_html_e( 'Status', 'nota-backup-restore' ); ?></th>
       <th style="text-align:right;"><?php esc_html_e( 'Actions', 'nota-backup-restore' ); ?></th>
      </tr>
     </thead>
     <tbody>
     <?php
     $status_labels = array(
         'complete' => array( 'is-ok',   __( 'Complete', 'nota-backup-restore' ) ),
         'failed'   => array( 'is-bad',  __( 'Failed',   'nota-backup-restore' ) ),
         'pending'  => array( 'is-warn', __( 'Pending',  'nota-backup-restore' ) ),
     );
     foreach ( $backups as $b ):
         $st           = $status_labels[ $b->status ] ?? array( 'is-off', $b->status );
         $local_exists = file_exists( WPBN_BACKUP_DIR . '/' . $b->filename );
     ?>
     <tr data-id="<?php echo esc_attr( $b->id ); ?>">
      <td>
       <?php if ( substr( $b->filename, -3 ) === '.db' ): ?><span class="wpbn-fmt is-sqlite">SQLite</span><?php else: ?><span class="wpbn-fmt">ZIP</span><?php endif; ?><span class="wpbn-fname"><?php echo esc_html( $b->filename ); ?></span>
       <div class="wpbn-fmeta">
        <?php if ( (int) $b->filesize > 0 ): ?><span><?php echo esc_html( wpbn_size_format( (int) $b->filesize ) ); ?></span><?php endif; ?>
        <span><?php echo esc_html( date_i18n( 'Y-m-d H:i', strtotime( $b->created_at ) ) ); ?></span>
       </div>
       <?php if ( ! empty( $b->notes ) ): ?>
       <div class="wpbn-fnote"><?php echo esc_html( $b->notes ); ?></div>
       <?php endif; ?>
       <?php if ( $b->status === 'failed' && ! empty( $b->error_msg ) ): ?>
       <div class="wpbn-ferr" title="<?php echo esc_attr( $b->error_msg ); ?>"><?php echo esc_html( mb_strimwidth( $b->error_msg, 0, 120, '…' ) ); ?></div>
       <?php endif; ?>
      </td>
      <td><span class="wpbn-status <?php echo esc_attr( $st[0] ); ?>"><?php echo esc_html( $st[1] ); ?></span></td>
      <td>
       <div class="wpbn-acts">
       <?php if ( $local_exists ): ?>
        <div class="wpbn-btn-dropdown">
         <button type="button" class="btn btn-outline-secondary btn-sm wpbn-dropdown-toggle"><?php echo WPBN_UI::icon( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Download', 'nota-backup-restore' ); ?><?php echo WPBN_UI::icon( 'chev' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
         <div class="wpbn-dropdown-menu">
          <a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=wpbn_download_backup&backup_id=' . $b->id . '&nonce=' . wp_create_nonce( 'wpbn_nonce' ) ) ); ?>" class="wpbn-dropdown-item wpbn-download-btn"><?php echo WPBN_UI::icon( 'folder' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'ZIP File', 'nota-backup-restore' ); ?></a>
          <a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=wpbn_download_installer&backup_id=' . $b->id . '&nonce=' . wp_create_nonce( 'wpbn_nonce' ) ) ); ?>" class="wpbn-dropdown-item wpbn-installer-btn"><?php echo WPBN_UI::icon( 'server' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Installer PHP', 'nota-backup-restore' ); ?></a>
         </div>
        </div>
        <div class="wpbn-btn-dropdown">
         <button type="button" class="btn btn-outline-secondary btn-sm wpbn-dropdown-toggle wpbn-actions-toggle"><?php echo WPBN_UI::icon( 'undo' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Actions', 'nota-backup-restore' ); ?><?php echo WPBN_UI::icon( 'chev' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
         <div class="wpbn-dropdown-menu">
          <a href="<?php echo esc_url( wpbn_upgrade_url( 'restore-action' ) ); ?>" target="_blank" rel="noopener" class="wpbn-dropdown-item" title="<?php esc_attr_e( 'Restore requires the premium version', 'nota-backup-restore' ); ?>"><?php echo WPBN_UI::icon( 'undo' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Restore', 'nota-backup-restore' ); ?> <span class="wpbn-pro-badge">PRO</span></a>
         </div>
        </div>
       <?php endif; ?>
        <button type="button" class="wpbn-iconbtn is-danger wpbn-delete-backup" data-id="<?php echo esc_attr( $b->id ); ?>" aria-label="<?php esc_attr_e( 'Delete', 'nota-backup-restore' ); ?>" title="<?php esc_attr_e( 'Delete', 'nota-backup-restore' ); ?>"><?php echo WPBN_UI::icon( 'trash' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
       </div>
      </td>
     </tr>
     <?php endforeach; ?>
     </tbody>
    </table>
    </div>
    <?php endif; ?>
   </div>
  </div>
 </div>

<?php WPBN_UI::footer(); ?>
</div><!-- /wrap -->
