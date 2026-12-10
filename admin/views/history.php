<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template-local variables included from a class method, not true globals
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $table is always $wpdb->prefix.'wpbn_backups', never user input
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;
$table = $wpdb->prefix . 'wpbn_backups';

// All DB records (including deleted)
$rows = $wpdb->get_results(
    "SELECT id, filename, filesize, backup_type, status, notes, duration, created_at
     FROM {$table}
     ORDER BY id DESC LIMIT 50"
);

// ZIP files on disk not registered in DB
$db_filenames = array_column( (array) $rows, 'filename' );
$orphan_rows  = array();
if ( is_dir( WPBN_BACKUP_DIR ) ) {
    $files = glob( WPBN_BACKUP_DIR . '/*.zip' ) ?: array();
    rsort( $files );
    foreach ( $files as $fpath ) {
        $fname = basename( $fpath );
        if ( ! in_array( $fname, $db_filenames, true ) ) {
            $orphan_rows[] = (object) array(
                'id'          => null,
                'filename'    => $fname,
                'filesize'    => filesize( $fpath ),
                'backup_type' => 'manual',
                'status'      => 'unregistered',
                'notes'       => '',
                'duration'    => null,
                'created_at'  => gmdate( 'Y-m-d H:i:s', filemtime( $fpath ) ),
                '_orphan'     => true,
            );
        }
    }
}

$all_rows = array_merge( $orphan_rows, (array) $rows );

// Stats
$total      = count( $rows );
$success    = count( array_filter( (array)$rows, function($r){ return $r->status === 'complete'; } ) );
$failed     = count( array_filter( (array)$rows, function($r){ return $r->status === 'failed'; } ) );
$total_size = array_sum( array_map( function($r){
    return $r->status === 'complete' ? $r->filesize : 0;
}, (array)$rows ) );

WPBN_UI::sprite();
?>
<div class="wrap wpbn-wrap">
<?php
WPBN_UI::header( array(
    'active'   => 'history',
    'title'    => __( 'Backup History & Statistics', 'nota-backup-restore' ),
    'subtitle' => esc_html__( 'View backup records, charts and manage files', 'nota-backup-restore' ),
) );
?>

 <?php if ( empty( $all_rows ) ): ?>
 <div class="card">
  <div class="card-body">
   <p class="wpbn-empty"><?php esc_html_e( 'No backups found.', 'nota-backup-restore' ); ?></p>
  </div>
 </div>
 <?php else: ?>

 <!-- Stats -->
 <div class="wpbn-stats">
  <div class="wpbn-stat"><div class="wpbn-stat-label"><?php esc_html_e( 'Total Records', 'nota-backup-restore' ); ?></div><div class="wpbn-stat-val"><?php echo (int) $total; ?></div></div>
  <div class="wpbn-stat"><div class="wpbn-stat-label"><?php esc_html_e( 'Successful', 'nota-backup-restore' ); ?></div><div class="wpbn-stat-val is-ok"><?php echo (int) $success; ?></div></div>
  <div class="wpbn-stat"><div class="wpbn-stat-label"><?php esc_html_e( 'Failed', 'nota-backup-restore' ); ?></div><div class="wpbn-stat-val<?php echo $failed ? ' is-bad' : ''; ?>"><?php echo (int) $failed; ?></div></div>
  <div class="wpbn-stat"><div class="wpbn-stat-label"><?php esc_html_e( 'Total Size', 'nota-backup-restore' ); ?></div><div class="wpbn-stat-val"><?php echo esc_html( wpbn_size_format( $total_size ) ); ?></div></div>
 </div>

 <?php if ( ! empty( $orphan_rows ) ): ?>
 <div class="wpbn-callout is-warn" role="alert" style="margin-bottom:18px;">
  <?php echo WPBN_UI::icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  <div>
   <strong><?php
   /* translators: %d: number of unregistered backup files */
   printf( esc_html( _n( '%d unregistered backup file found.', '%d unregistered backup files found.', count( $orphan_rows ), 'nota-backup-restore' ) ), count( $orphan_rows ) );
   ?></strong>
   <?php esc_html_e( 'ZIP file exists on server but has no database record. Use "Register" to add it.', 'nota-backup-restore' ); ?>
  </div>
 </div>
 <?php endif; ?>

 <!-- Calendar data -->
 <?php
 $calendar_data = array();
 foreach ( $all_rows as $r ) {
     $local_date = get_date_from_gmt( $r->created_at, 'Y-m-d' );
     if ( ! isset( $calendar_data[ $local_date ] ) ) {
         $calendar_data[ $local_date ] = array();
     }
     $calendar_data[ $local_date ][] = array(
         'id'       => $r->id,
         'filename' => $r->filename,
         'status'   => $r->status,
         'filesize' => (int) $r->filesize,
     );
 }
 ?>
 <script>var wpbnCalData=<?php echo wp_json_encode( $calendar_data ); ?>;</script>

 <!-- View Toggle -->
 <div style="display:flex;justify-content:flex-end;margin-bottom:12px;">
  <div class="wpbn-view-toggle" role="group">
   <button type="button" class="btn btn-sm btn-primary wpbn-view-btn" data-wpbn-view="list">
    <?php echo WPBN_UI::icon( 'list', 'wpbn-vbtn-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'List', 'nota-backup-restore' ); ?>
   </button>
   <button type="button" class="btn btn-sm btn-outline-primary wpbn-view-btn" data-wpbn-view="calendar">
    <?php echo WPBN_UI::icon( 'cal', 'wpbn-vbtn-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Calendar', 'nota-backup-restore' ); ?>
   </button>
  </div>
 </div>

 <!-- Calendar View -->
 <div id="wpbn-calendar-view" style="display:none;">
  <div class="wpbn-calendar card">
   <div class="card-body">
    <div class="wpbn-cal-header">
     <button type="button" id="wpbn-cal-prev" aria-label="&#x2039;">&#x2039;</button>
     <span id="wpbn-cal-title"></span>
     <button type="button" id="wpbn-cal-next" aria-label="&#x203A;">&#x203A;</button>
    </div>
    <div class="wpbn-cal-grid" id="wpbn-cal-grid"></div>
    <div id="wpbn-cal-detail" style="display:none;" class="wpbn-cal-detail"></div>
   </div>
  </div>
 </div>

 <!-- Backup List Table -->
 <div id="wpbn-list-view">
 <div class="card">
  <div class="card-header">
   <?php esc_html_e( 'Backup List', 'nota-backup-restore' ); ?>
  </div>
  <div class="card-body p-0">
   <div class="table-responsive">
   <table class="table table-hover mb-0" id="wpbn-history-table">
    <thead>
     <tr>
      <th>#</th>
      <th><?php esc_html_e( 'Filename', 'nota-backup-restore' ); ?></th>
      <th><?php esc_html_e( 'Size', 'nota-backup-restore' ); ?></th>
      <th><?php esc_html_e( 'Duration', 'nota-backup-restore' ); ?></th>
      <th><?php esc_html_e( 'Type', 'nota-backup-restore' ); ?></th>
      <th><?php esc_html_e( 'Status', 'nota-backup-restore' ); ?></th>
      <th><?php esc_html_e( 'Notes', 'nota-backup-restore' ); ?></th>
      <th><?php esc_html_e( 'Cloud', 'nota-backup-restore' ); ?></th>
      <th><?php esc_html_e( 'Actions', 'nota-backup-restore' ); ?></th>
      <th><?php esc_html_e( 'Date', 'nota-backup-restore' ); ?></th>
     </tr>
    </thead>
    <tbody>
    <?php
    $status_map = array(
        'complete'      => array( 'is-ok',   __( 'Completed',     'nota-backup-restore' ) ),
        'gdrive_only'   => array( 'is-run',  __( 'Drive Only',    'nota-backup-restore' ) ),
        'failed'        => array( 'is-bad',  __( 'Failed',        'nota-backup-restore' ) ),
        'pending'       => array( 'is-warn', __( 'Pending',       'nota-backup-restore' ) ),
        'deleted'       => array( 'is-off',  __( 'Deleted',       'nota-backup-restore' ) ),
        's3_only'       => array( 'is-run',  __( 'S3 only',       'nota-backup-restore' ) ),
        'wasabi_only'   => array( 'is-run',  __( 'Wasabi only',   'nota-backup-restore' ) ),
        'dropbox_only'  => array( 'is-run',  __( 'Dropbox only',  'nota-backup-restore' ) ),
        'onedrive_only' => array( 'is-run',  __( 'OneDrive only', 'nota-backup-restore' ) ),
        'ftp_only'      => array( 'is-run',  __( 'FTP only',      'nota-backup-restore' ) ),
        'cloud_only'    => array( 'is-run',  __( 'Multi-cloud',   'nota-backup-restore' ) ),
        'unregistered'  => array( 'is-warn', __( 'Unregistered',  'nota-backup-restore' ) ),
    );
    $type_map = array(
        'manual'    => array( 'is-run', __( 'Manual',    'nota-backup-restore' ) ),
        'scheduled' => array( 'is-ok',  __( 'Automatic', 'nota-backup-restore' ) ),
        'full'      => array( 'is-off', __( 'Full',      'nota-backup-restore' ) ),
    );
    foreach ( $all_rows as $r ):
     $is_orphan  = ! empty( $r->_orphan );
     $is_deleted = $r->status === 'deleted';
     $st  = $status_map[ $r->status ] ?? array( 'is-off', $r->status );
     $dur = '';
     if ( $r->duration ) {
         $dur = $r->duration < 60 ? $r->duration.'s' : floor($r->duration/60).'m '.($r->duration%60).'s';
     }
     $tp           = $type_map[ $r->backup_type ?? '' ] ?? null;
     $local_exists = ! $is_orphan && ! $is_deleted && file_exists( WPBN_BACKUP_DIR . '/' . $r->filename );
     $fmt          = $r->archive_format ?? ( pathinfo( $r->filename, PATHINFO_EXTENSION ) === 'db' ? 'sqlite' : 'zip' );
    ?>
    <tr<?php echo $is_orphan ? ' class="table-warning"' : ( $is_deleted ? ' style="opacity:.55;"' : '' ); ?>>
     <td class="text-muted"><?php echo $r->id ? (int)$r->id : '&mdash;'; ?></td>
     <td>
      <span class="wpbn-fmt<?php echo $fmt === 'sqlite' ? ' is-sqlite' : ''; ?>"><?php echo $fmt === 'sqlite' ? 'SQLite' : 'ZIP'; ?></span><span class="wpbn-fname" style="font-weight:500;"><?php echo esc_html( $r->filename ); ?></span>
      <?php if ( $is_deleted ): ?><div class="wpbn-fnote" style="font-style:normal;"><?php esc_html_e( 'file deleted, record kept', 'nota-backup-restore' ); ?></div><?php endif; ?>
     </td>
     <td class="text-nowrap"><?php echo $r->filesize ? esc_html( wpbn_size_format( $r->filesize ) ) : '&mdash;'; ?></td>
     <td class="text-muted text-nowrap"><?php echo $dur ? esc_html( $dur ) : '&mdash;'; ?></td>
     <td><?php echo $tp ? '<span class="wpbn-status ' . esc_attr( $tp[0] ) . '">' . esc_html( $tp[1] ) . '</span>' : '<span class="text-muted">&mdash;</span>'; ?></td>
     <td><span class="wpbn-status <?php echo esc_attr( $st[0] ); ?>"><?php echo esc_html( $st[1] ); ?></span></td>
     <td class="text-muted"><?php echo esc_html( $r->notes ?: '—' ); ?></td>
     <td>
      <?php
      $history_cloud = array();
      $mk_link = function( $label, $url, $title = '' ) {
          $t = $title ? ' title="' . esc_attr( $title ) . '"' : '';
          return $url
              ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener" class="wpbn-chip"' . $t . '>' . esc_html( $label ) . '</a>'
              : '<span class="wpbn-chip" style="cursor:default;"' . $t . '>' . esc_html( $label ) . '</span>';
      };
      if ( ! empty( $r->gdrive_url ) )   $history_cloud[] = $mk_link( 'Drive',    $r->gdrive_url );
      if ( ! empty( $r->s3_key ) )       $history_cloud[] = $mk_link( 'S3',       $r->s3_url ?? '',       $r->s3_key );
      if ( ! empty( $r->wasabi_key ) )   $history_cloud[] = $mk_link( 'Wasabi',   $r->wasabi_url ?? '',   $r->wasabi_key );
      if ( ! empty( $r->dropbox_path ) ) $history_cloud[] = $mk_link( 'Dropbox',  $r->dropbox_url ?? '',  $r->dropbox_path );
      if ( ! empty( $r->onedrive_id ) )  $history_cloud[] = $mk_link( 'OneDrive', $r->onedrive_url ?? '' );
      if ( ! empty( $r->ftp_path ) )     $history_cloud[] = $mk_link( 'FTP',      '',                     $r->ftp_path );
      echo $history_cloud ? '<div class="wpbn-chips">' . wp_kses_post( implode( '', $history_cloud ) ) . '</div>' : '&mdash;';
      ?>
     </td>
     <td>
      <?php if ( $is_orphan ): ?>
       <button type="button" class="btn btn-sm btn-outline-primary wpbn-register-btn"
        data-filename="<?php echo esc_attr($r->filename); ?>"
        data-filesize="<?php echo (int)$r->filesize; ?>"
        data-created="<?php echo esc_attr($r->created_at); ?>">
        <?php echo WPBN_UI::icon( 'upload' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Register', 'nota-backup-restore' ); ?>
       </button>
      <?php elseif ( $is_deleted ): ?>
       <span class="text-muted">&mdash;</span>
      <?php elseif ( $local_exists ): ?>
       <div class="wpbn-btn-dropdown">
        <button type="button" class="btn btn-sm btn-outline-secondary wpbn-dropdown-toggle">
         <?php echo WPBN_UI::icon( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Download', 'nota-backup-restore' ); ?> <?php echo WPBN_UI::icon( 'chev' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
        </button>
        <div class="wpbn-dropdown-menu">
         <a href="<?php echo esc_url( add_query_arg( array( 'action' => 'wpbn_download_backup', 'backup_id' => (int)$r->id, 'nonce' => wp_create_nonce( 'wpbn_nonce' ) ), admin_url( 'admin-ajax.php' ) ) ); ?>" class="wpbn-dropdown-item wpbn-download-btn"><?php echo WPBN_UI::icon( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo $fmt === 'sqlite' ? esc_html__( 'SQLite DB', 'nota-backup-restore' ) : esc_html__( 'ZIP File', 'nota-backup-restore' ); ?></a>
         <a href="<?php echo esc_url( add_query_arg( array( 'action' => 'wpbn_download_installer', 'backup_id' => (int)$r->id, 'nonce' => wp_create_nonce( 'wpbn_nonce' ) ), admin_url( 'admin-ajax.php' ) ) ); ?>" class="wpbn-dropdown-item wpbn-installer-btn"><?php echo WPBN_UI::icon( 'server' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Installer PHP', 'nota-backup-restore' ); ?></a>
        </div>
       </div>
      <?php elseif ( ! empty( $r->gdrive_url ) ): ?>
       <span class="text-muted"><?php esc_html_e( 'Not local', 'nota-backup-restore' ); ?></span>
      <?php else: ?>
       <span class="text-muted">&mdash;</span>
      <?php endif; ?>
     </td>
     <td class="text-nowrap text-muted"><?php echo esc_html( get_date_from_gmt( $r->created_at, 'Y-m-d H:i' ) ); ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
   </table>
   </div>
  </div>
 </div>

 </div><!-- /#wpbn-list-view -->

 <?php endif; ?>
<?php WPBN_UI::footer(); ?>
</div>

