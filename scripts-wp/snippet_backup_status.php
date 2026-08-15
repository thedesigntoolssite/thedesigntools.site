add_action( 'rest_api_init', function () {
	register_rest_route( 'tdt/v1', '/ud-run', array(
		'methods'  => 'POST',
		'permission_callback' => function () { return current_user_can( 'manage_options' ); },
		'callback' => function () {
			if ( ! class_exists( 'UpdraftPlus' ) ) { return array( 'error' => 'UpdraftPlus not loaded' ); }
			// Fire a real database backup now, so we can prove the mechanism
			// works rather than trusting the schedule blindly.
			do_action( 'updraft_backupnow_backup_database' );
			return array( 'triggered' => true, 'at' => current_time( 'mysql' ) );
		},
	) );
	register_rest_route( 'tdt/v1', '/ud-status', array(
		'methods'  => 'GET',
		'permission_callback' => function () { return current_user_can( 'manage_options' ); },
		'callback' => function () {
			$dir = untrailingslashit( WP_CONTENT_DIR ) . '/updraft';
			$files = array();
			if ( is_dir( $dir ) ) {
				foreach ( (array) scandir( $dir ) as $f ) {
					if ( $f === '.' || $f === '..' || $f === 'index.html' ) { continue; }
					$p = $dir . '/' . $f;
					if ( is_file( $p ) ) {
						$files[] = array( 'file' => $f, 'kb' => round( filesize( $p ) / 1024 ), 'when' => date( 'Y-m-d H:i', filemtime( $p ) ) );
					}
				}
			}
			return array( 'backup_dir' => $dir, 'exists' => is_dir( $dir ), 'writable' => is_writable( $dir ), 'files' => $files );
		},
	) );
} );

