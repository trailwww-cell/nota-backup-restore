<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// Shared with the free edition under the same class name — guard against redeclaration.
if ( class_exists( 'WPBN_UI' ) ) return;

/**
 * Presentation helpers for the admin pages: line icons, the brand mark and the
 * page header (brand band + hero + page tabs). Markup only — no behaviour.
 */
class WPBN_UI {

    /** @var bool */
    private static $sprite_printed = false;

    /** Line icons (24×24 viewBox, stroke = currentColor). */
    private static function icon_paths(): array {
        return array(
            'layers'  => '<path d="M12 3 2 8l10 5 10-5-10-5z"/><path d="m2 13 10 5 10-5"/>',
            'db'      => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
            'folder'  => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
            'check'   => '<path d="m5 12 5 5 9-10"/>',
            'lock'    => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
            'down'    => '<path d="M12 4v12m0 0-5-5m5 5 5-5M5 20h14"/>',
            'undo'    => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
            'trash'   => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
            'more'    => '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
            'refresh' => '<path d="M20 11A8 8 0 0 0 6.3 5.7L4 8"/><path d="M4 3v5h5"/><path d="M4 13a8 8 0 0 0 13.7 5.3L20 16"/><path d="M20 21v-5h-5"/>',
            'broom'   => '<path d="m14 4 6 6M4 20l7-7M9 11l4 4-3 5H4v-6z"/>',
            'alert'   => '<path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17h.01"/>',
            'info'    => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
            'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'cal'     => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            'list'    => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
            'gear'    => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1"/>',
            'cloud'   => '<path d="M7 18a5 5 0 1 1 .9-9.9A6 6 0 0 1 19 10a4 4 0 0 1 0 8z"/>',
            'bell'    => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/>',
            'shield'  => '<path d="M12 3 4 6v6c0 5 3.4 8.4 8 9 4.6-.6 8-4 8-9V6z"/>',
            'filter'  => '<path d="M4 5h16l-6 8v6l-4-2v-4z"/>',
            'x'       => '<path d="M6 6l12 12M18 6 6 18"/>',
            'arrow'   => '<path d="M5 12h14m-5-5 5 5-5 5"/>',
            'server'  => '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/>',
            'clone'   => '<path d="M8 4h9l3 3v9"/><rect x="4" y="8" width="12" height="12" rx="2"/>',
            'zap'     => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
            'key'     => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9m-3 3 3 3"/>',
            'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
            'tool'    => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/>',
            'chart'   => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
            'upload'  => '<path d="M12 20V8m0 0-5 5m5-5 5 5M5 4h14"/>',
            'chev'    => '<path d="m9 6 6 6-6 6"/>',
        );
    }

    /**
     * Inline SVG that references the sprite printed by header().
     */
    public static function icon( string $name, string $class = '' ): string {
        $cls = trim( 'wpbn-i ' . $class );
        return '<svg class="' . esc_attr( $cls ) . '" aria-hidden="true" focusable="false"><use href="#wpbn-i-' . esc_attr( $name ) . '"></use></svg>';
    }

    /** The "nota." brand mark (purple square, white wordmark, pink dot). */
    public static function logo( int $size = 40 ): string {
        return '<svg class="wpbn-logo" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 40 40" role="img" aria-label="nota">'
            . '<rect width="40" height="40" rx="9" fill="#4B1E96"/>'
            . '<text x="5" y="24.5" textLength="24.5" lengthAdjust="spacingAndGlyphs" fill="#fff" font-family="Segoe UI,system-ui,-apple-system,Arial,sans-serif" font-weight="800" font-size="12.5">nota</text>'
            . '<rect x="30.8" y="20" width="4.2" height="4.2" rx="1" fill="#E5577A"/></svg>';
    }

    public static function sprite(): void {
        if ( self::$sprite_printed ) return;
        self::$sprite_printed = true;
        echo '<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">';
        foreach ( self::icon_paths() as $name => $paths ) {
            echo '<symbol id="wpbn-i-' . esc_attr( $name ) . '" viewBox="0 0 24 24">' . $paths . '</symbol>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG paths defined above
        }
        echo '</svg>';
    }

    /** Remove a leading emoji/symbol from an already-translated label ("✅ Complete" → "Complete"). */
    public static function plain( string $label ): string {
        return trim( preg_replace( '/^[^\p{L}\p{N}]+/u', '', $label ) );
    }

    /**
     * Brand band, hero and page tabs. Opens <div class="wpbn-body">, which footer() closes.
     *
     * @param array $a {
     *   @type string $active   main|history|logs|settings
     *   @type string $title
     *   @type string $subtitle
     *   @type string $actions  Escaped HTML shown on the right of the hero.
     *   @type string $extra    Escaped HTML shown under the hero (e.g. the timeline).
     * }
     */
    public static function header( array $a ): void {
        $a = wp_parse_args( $a, array( 'active' => 'main', 'title' => '', 'subtitle' => '', 'actions' => '', 'extra' => '' ) );
        $is_pro = function_exists( 'wpbn_is_premium' ) && wpbn_is_premium();
        $host   = wp_parse_url( home_url(), PHP_URL_HOST );
        $tabs   = array(
            'main'     => array( 'wp-backup-nota',          'layers', __( 'Backups',  'nota-backup-restore' ) ),
            'history'  => array( 'wp-backup-nota-history',  'cal',    __( 'History',  'nota-backup-restore' ) ),
            'logs'     => array( 'wp-backup-nota-logs',     'list',   __( 'Logs',     'nota-backup-restore' ) ),
            'settings' => array( 'wp-backup-nota-settings', 'gear',   __( 'Settings', 'nota-backup-restore' ) ),
        );
        self::sprite();
        ?>
 <hr class="wp-header-end"><?php /* WordPress moves other plugins' admin notices right after this marker, so they show above the Nota header instead of inside the page. */ ?>
 <header class="wpbn-band">
  <div class="wpbn-band-top">
   <?php echo self::logo(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG ?>
   <div class="wpbn-brand"><?php esc_html_e( 'Nota Backup & Restore', 'nota-backup-restore' ); ?><small><?php echo esc_html( $host ); ?></small></div>
   <?php if ( $is_pro ): ?><span class="wpbn-pro-pill"><?php esc_html_e( 'PRO', 'nota-backup-restore' ); ?></span><?php endif; ?>
   <div class="wpbn-band-meta">v<?php echo esc_html( WPBN_VERSION ); ?></div>
  </div>
  <div class="wpbn-hero">
   <div class="wpbn-hero-text">
    <h1><?php echo esc_html( $a['title'] ); ?></h1>
    <?php if ( $a['subtitle'] !== '' ): ?><p><?php echo wp_kses( $a['subtitle'], array( 'b' => array(), 'strong' => array() ) ); ?></p><?php endif; ?>
   </div>
   <?php if ( $a['actions'] !== '' ): ?><div class="wpbn-hero-actions"><?php echo $a['actions']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts by the caller ?></div><?php endif; ?>
  </div>
  <?php echo $a['extra']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts by the caller ?>
  <nav class="wpbn-tabs" aria-label="<?php esc_attr_e( 'Nota Backup & Restore', 'nota-backup-restore' ); ?>">
   <?php foreach ( $tabs as $key => $t ): ?>
   <a class="wpbn-tab<?php echo $key === $a['active'] ? ' is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $t[0] ) ); ?>"<?php echo $key === $a['active'] ? ' aria-current="page"' : ''; ?>><?php echo self::icon( $t[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $t[2] ); ?></a>
   <?php endforeach; ?>
  </nav>
 </header>
 <div class="wpbn-body">
        <?php
    }

    public static function footer(): void {
        echo '</div><!-- /.wpbn-body -->';
    }

    /**
     * 30-day timeline for the Backups page hero.
     *
     * @param array    $rows     Objects with id, status, created_at (GMT), filesize, selective_type.
     * @param int|null $next_ts  Next scheduled run (GMT timestamp) or null.
     */
    public static function timeline( array $rows, ?int $next_ts ): string {
        $now   = time();
        $start = $now - 30 * DAY_IN_SECONDS;
        $span  = 30 * DAY_IN_SECONDS;
        // Leave room on the right for one scheduled point.
        $pos = function ( int $ts ) use ( $start, $span ): float {
            return round( 2 + 92 * max( 0, min( 1, ( $ts - $start ) / $span ) ), 2 );
        };
        $type_map = array(
            'full'       => __( 'Full', 'nota-backup-restore' ),
            'db_only'    => __( 'DB Only', 'nota-backup-restore' ),
            'files_only' => __( 'Files Only', 'nota-backup-restore' ),
        );
        $points = '';
        $last_ok_id = 0;
        foreach ( $rows as $r ) {
            if ( $r->status !== 'failed' && (int) $r->id > $last_ok_id ) $last_ok_id = (int) $r->id;
        }
        foreach ( $rows as $r ) {
            $ts = strtotime( $r->created_at . ' UTC' );
            if ( ! $ts || $ts < $start ) continue;
            $failed = ( $r->status === 'failed' );
            $tip    = wp_date( 'M j, H:i', $ts ) . ' — '
                . ( $failed ? self::plain( __( 'Failed', 'nota-backup-restore' ) )
                            : ( isset( $r->selective_type ) ? ( $type_map[ $r->selective_type ] ?? $type_map['full'] ) . ', ' : '' ) . wpbn_size_format( (int) $r->filesize ) );
            $cls = $failed ? 'is-bad' : 'is-ok';
            if ( (int) $r->id === $last_ok_id ) $cls .= ' is-last';
            $points .= '<span class="wpbn-tl-pt ' . $cls . '" style="left:' . esc_attr( $pos( $ts ) ) . '%" tabindex="0" data-tip="' . esc_attr( $tip ) . '"></span>';
        }
        $next_label = '';
        if ( $next_ts && $next_ts > $now ) {
            $next_label = sprintf( /* translators: %s: date and time of the next scheduled backup */ __( 'Next backup: %s', 'nota-backup-restore' ), wp_date( 'M j, H:i', $next_ts ) );
            $points    .= '<span class="wpbn-tl-pt is-next" style="left:98%" tabindex="0" data-tip="' . esc_attr( $next_label ) . '"></span>';
        }
        $points .= '<span class="wpbn-tl-today" style="left:' . esc_attr( $pos( $now ) + 1 ) . '%"></span>';

        $html  = '<div class="wpbn-tl" aria-label="' . esc_attr__( 'Backups in the last 30 days', 'nota-backup-restore' ) . '">';
        $html .= '<div class="wpbn-tl-head"><span>' . esc_html( wp_date( 'M j', $start ) ) . '</span><span>' . esc_html__( 'Backups in the last 30 days', 'nota-backup-restore' ) . '</span><span>' . esc_html( $next_label ) . '</span></div>';
        $html .= '<div class="wpbn-tl-track">' . $points . '</div>';
        $html .= '<div class="wpbn-tl-legend"><span><i class="is-ok"></i>' . esc_html( self::plain( __( 'Complete', 'nota-backup-restore' ) ) ) . '</span><span><i class="is-bad"></i>' . esc_html( self::plain( __( 'Failed', 'nota-backup-restore' ) ) ) . '</span>'
            . ( $next_label !== '' ? '<span><i class="is-next"></i>' . esc_html__( 'Scheduled', 'nota-backup-restore' ) . '</span>' : '' ) . '</div>';
        $html .= '</div>';
        return $html;
    }
}
