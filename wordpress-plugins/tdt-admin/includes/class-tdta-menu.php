<?php
/**
 * Navigation shell.
 *
 * New mode (default): six flat screens + Advanced; every other top-level menu
 * is hidden — but only visually, and only in admin_head, AFTER WordPress has
 * run its access checks (the lesson of snippet 388: removing entries earlier
 * 403s plugin screens). Nothing is unregistered; every classic URL keeps
 * working and is linked from the Advanced hub.
 *
 * Classic mode (per-user toggle) or plugin deactivated: snippet 388's simple
 * menu and the TDT Dashboard take over exactly as before.
 *
 * @package TDT_Admin
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class TDTA_Menu {

	/** @var string[] Page hooks returned by add_menu_page, for asset scoping. */
	private static $hooks = array();

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register' ), 100000 );
		add_action( 'admin_head', array( __CLASS__, 'head' ), 0 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'bar_toggle' ), 6 );
		add_action( 'admin_bar_menu', array( __CLASS__, 'bar_cleanup' ), 9999 );
		add_action( 'admin_post_tdta_mode', array( __CLASS__, 'toggle' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 30, 3 );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'parent_file', array( __CLASS__, 'parent_file' ), 100 );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ), 100 );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_text' ) );
	}

	/* ------------------------------------------------------------ menu ---- */

	public static function register() {
		if ( ! current_user_can( 'edit_posts' ) ) { return; }
		$screens = tdta_screens();
		$new     = tdta_is_new();
		$pos     = 3.01;

		foreach ( $screens as $slug => $screen ) {
			if ( ! current_user_can( $screen['cap'] ) ) { continue; }
			$callback = function () use ( $slug ) { self::render( $slug ); };

			if ( $new ) {
				self::$hooks[] = add_menu_page(
					$screen['label'] . ' — TDT Admin',
					$screen['label'],
					$screen['cap'],
					$slug,
					$callback,
					$screen['icon'],
					$pos
				);
				$pos += 0.01;
			} elseif ( 'tdt-admin' === $slug ) {
				/* Classic mode: one door back into the new admin. */
				self::$hooks[] = add_menu_page(
					__( 'TDT Admin', 'tdt-admin' ),
					__( 'TDT Admin', 'tdt-admin' ),
					$screen['cap'],
					$slug,
					$callback,
					$screen['icon'],
					3.05
				);
			} else {
				/* Registered but unlisted: URLs keep working in classic mode. */
				add_submenu_page( null, $screen['label'], $screen['label'], $screen['cap'], $slug, $callback );
			}
		}
	}

	/**
	 * Runs after the access check, before menu-header.php draws the sidebar.
	 * Hide everything except our own items; strip notices on our screens.
	 */
	public static function head() {
		if ( ! tdta_is_new() || ! current_user_can( 'edit_posts' ) ) { return; }

		global $menu;
		$ours = array_keys( tdta_screens() );
		if ( is_array( $menu ) ) {
			foreach ( $menu as $i => $row ) {
				if ( ! isset( $row[2] ) || ! in_array( $row[2], $ours, true ) ) {
					unset( $menu[ $i ] );
				}
			}
			ksort( $menu, SORT_NUMERIC );
		}

		if ( self::is_our_screen() ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'user_admin_notices' );
			remove_all_actions( 'network_admin_notices' );
			remove_all_actions( 'all_admin_notices' );
			echo '<style>.update-nag,.notice,.updated,.error,.is-dismissible{display:none!important}</style>';
		}
	}

	private static function is_our_screen() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return $page && array_key_exists( $page, tdta_screens() );
	}

	/* Highlight our sidebar item while a classic screen is open. */
	public static function parent_file( $parent ) {
		if ( ! tdta_is_new() ) { return $parent; }
		$hit = self::match();
		return $hit ? $hit : $parent;
	}

	public static function submenu_file( $sub ) {
		if ( ! tdta_is_new() ) { return $sub; }
		$hit = self::match();
		return $hit ? $hit : $sub;
	}

	private static function match() {
		global $pagenow, $typenow;
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$pt   = $typenow ? $typenow : ( isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'tdt-dashboard' === $page ) { return 'tdt-admin'; }
		if ( 'tdt-link-health' === $page ) { return 'tdt-health'; }
		if ( 'tool' === $pt ) { return 'tdt-tools'; }
		if ( 'tdt_submission' === $pt ) { return 'tdt-submissions'; }
		if ( 'tdt_suggestion' === $pt ) { return 'tdt-suggestions'; }
		if ( isset( $_GET['taxonomy'] ) && in_array( sanitize_key( wp_unslash( $_GET['taxonomy'] ) ), array( 'tool_category', 'tool_persona' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return 'tdt-categories';
		}
		return null;
	}

	/* ---------------------------------------------------------- render ---- */

	public static function render( $slug ) {
		$screen = tdta_screens()[ $slug ];
		if ( ! current_user_can( $screen['cap'] ) ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'tdt-admin' ) );
		}
		?>
		<div class="wrap tdta-wrap">
			<div id="tdta-root" data-screen="<?php echo esc_attr( $slug ); ?>">
				<div class="tdta-boot" aria-hidden="true">
					<div class="tdta-boot__bar"></div>
					<div class="tdta-boot__cards">
						<span></span><span></span><span></span><span></span><span></span>
					</div>
				</div>
			</div>
			<noscript>
				<p>
					<?php esc_html_e( 'The new admin needs JavaScript. The classic screen is here:', 'tdt-admin' ); ?>
					<a href="<?php echo esc_url( tdta_classic_url( $slug ) ); ?>"><?php echo esc_html( $screen['label'] ); ?></a>
				</p>
			</noscript>
		</div>
		<?php
	}

	/* ---------------------------------------------------------- assets ---- */

	public static function assets( $hook ) {
		/* Shell styling follows the user's choice on every admin page. */
		if ( tdta_is_new() && current_user_can( 'edit_posts' ) ) {
			wp_enqueue_style( 'tdta-shell', TDTA_URL . 'assets/admin-shell.css', array(), TDTA_VERSION );
		}

		if ( ! in_array( $hook, self::$hooks, true ) ) { return; }

		wp_enqueue_style( 'tdta-app', TDTA_URL . 'assets/app.css', array(), TDTA_VERSION );

		/* Reuse the site's self-hosted fonts when snippet 27 is active. */
		if ( function_exists( 'tdt_font_urls' ) ) {
			$fonts = tdt_font_urls();
			$css   = '';
			if ( ! empty( $fonts['inter-var-latin'] ) ) {
				$css .= "@font-face{font-family:'Inter';font-style:normal;font-weight:100 900;font-display:swap;src:url('" . esc_url( $fonts['inter-var-latin'] ) . "') format('woff2')}";
			}
			if ( ! empty( $fonts['space-grotesk-var-latin'] ) ) {
				$css .= "@font-face{font-family:'Space Grotesk';font-style:normal;font-weight:300 700;font-display:swap;src:url('" . esc_url( $fonts['space-grotesk-var-latin'] ) . "') format('woff2')}";
			}
			if ( $css ) { wp_add_inline_style( 'tdta-app', $css ); }
		}

		wp_enqueue_script( 'tdta-app', TDTA_URL . 'assets/app.js', array(), TDTA_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );

		/* Stamp the theme before the app paints, so dark mode has no white flash. */
		$prefs = get_user_meta( get_current_user_id(), 'tdta_prefs', true );
		$theme = ( is_array( $prefs ) && isset( $prefs['theme'] ) && 'dark' === $prefs['theme'] ) ? 'dark' : 'light';
		wp_add_inline_script( 'tdta-app', "document.documentElement.classList.toggle('tdta-dark'," . ( 'dark' === $theme ? 'true' : 'false' ) . ");", 'before' );

		$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'tdt-admin'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$screens = array();
		foreach ( tdta_screens() as $slug => $s ) {
			if ( current_user_can( $s['cap'] ) ) {
				$screens[ $slug ] = array( 'label' => $s['label'], 'url' => admin_url( 'admin.php?page=' . $slug ), 'phase' => $s['phase'] );
			}
		}
		wp_localize_script( 'tdta-app', 'TDTA', array(
			'rest'       => esc_url_raw( rest_url( 'tdt-admin/v1/' ) ),
			'nonce'      => wp_create_nonce( 'wp_rest' ),
			'screen'     => $page,
			'screens'    => $screens,
			'adminUrl'   => admin_url(),
			'newToolUrl' => admin_url( 'post-new.php?post_type=tool' ),
			'classic'    => array_map( 'tdta_classic_url', array_keys( tdta_screens() ) ),
			'user'       => array( 'name' => wp_get_current_user()->display_name ),
			'theme'      => $theme,
			'modeUrl'    => wp_nonce_url( admin_url( 'admin-post.php?action=tdta_mode&mode=classic' ), 'tdta_mode' ),
			'version'    => TDTA_VERSION,
			/* Per-action nonces: each mutating Pipeline call carries its own,
			   user-bound nonce; read routes use the standard REST cookie nonce. */
			'pipeline'   => array(
				'enabled' => class_exists( 'TDTA_Pipeline' ) && TDTA_Pipeline::is_on(),
				'nonces'  => array(
					'decide'     => wp_create_nonce( 'tdta_pipeline_decide' ),
					'bulk-reject'=> wp_create_nonce( 'tdta_pipeline_bulk-reject' ),
					'retry'      => wp_create_nonce( 'tdta_pipeline_retry' ),
					'resend'     => wp_create_nonce( 'tdta_pipeline_resend' ),
					'spot-check' => wp_create_nonce( 'tdta_pipeline_spot-check' ),
					'settings'   => wp_create_nonce( 'tdta_pipeline_settings' ),
				),
			),
		) );
	}

	/* ------------------------------------------------------ admin bar ---- */

	public static function bar_toggle( $bar ) {
		if ( ! is_admin() || ! current_user_can( 'edit_posts' ) ) { return; }
		$new = tdta_is_new();
		$bar->add_node( array(
			'id'     => 'tdta-mode',
			'parent' => 'top-secondary',
			'title'  => $new ? __( 'Classic menu', 'tdt-admin' ) : __( 'New admin', 'tdt-admin' ),
			'href'   => wp_nonce_url( admin_url( 'admin-post.php?action=tdta_mode&mode=' . ( $new ? 'classic' : 'new' ) ), 'tdta_mode' ),
			'meta'   => array( 'title' => $new ? __( 'Switch back to the classic WordPress menu', 'tdt-admin' ) : __( 'Switch to the new visual admin', 'tdt-admin' ) ),
		) );
	}

	public static function bar_cleanup( $bar ) {
		if ( ! tdta_is_new() || ! current_user_can( 'edit_posts' ) ) { return; }
		foreach ( array( 'wp-logo', 'updates', 'command-palette', 'wp-statistic-menu', 'code-snippets', 'litespeed-menu', 'rank-math', 'ac-edit-columns', 'hostinger_admin_bar', 'updraft_admin_node', 'tdt-menu-mode' ) as $id ) {
			$bar->remove_node( $id );
		}
	}

	/* --------------------------------------------------------- toggle ---- */

	public static function toggle() {
		if ( ! current_user_can( 'edit_posts' ) ) { wp_die( esc_html__( 'Permission denied.', 'tdt-admin' ) ); }
		check_admin_referer( 'tdta_mode' );
		$mode = ( isset( $_GET['mode'] ) && 'classic' === $_GET['mode'] ) ? 'classic' : 'new'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		update_user_meta( get_current_user_id(), 'tdta_mode', $mode );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'admin.php?page=tdt-admin' ) );
		exit;
	}

	public static function login_redirect( $to, $requested, $user ) {
		if ( $user instanceof WP_User && user_can( $user, 'edit_posts' ) && tdta_is_new( $user->ID )
			&& ( '' === $requested || admin_url() === $requested || admin_url( 'index.php' ) === $requested ) ) {
			return admin_url( 'admin.php?page=tdt-admin' );
		}
		return $to;
	}

	public static function body_class( $classes ) {
		if ( tdta_is_new() && current_user_can( 'edit_posts' ) ) { $classes .= ' tdta-new'; }
		if ( self::is_our_screen() ) { $classes .= ' tdta-screen'; }
		return $classes;
	}

	public static function footer_text( $text ) {
		return self::is_our_screen() ? __( 'The Design Tools — every tool reviewed by hand.', 'tdt-admin' ) : $text;
	}
}
