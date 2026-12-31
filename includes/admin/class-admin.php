<?php
/**
 * Admin screens.
 *
 * @package IsuDev\Reviews
 */

declare( strict_types = 1 );

namespace IsuDev\Reviews\Admin;

use IsuDev\Reviews\Place_Id;
use IsuDev\Reviews\Plugin;
use IsuDev\Reviews\Providers\Demo_Provider;
use IsuDev\Reviews\Providers\Provider_Registry;
use IsuDev\Reviews\Review_Repository;
use IsuDev\Reviews\Settings;
use IsuDev\Reviews\Source_Repository;
use IsuDev\Reviews\Templates;
use const IsuDev\Reviews\DIR;
use const IsuDev\Reviews\FILE;
use const IsuDev\Reviews\VERSION;

defined( 'ABSPATH' ) || exit;

/**
 * Menu, form handlers (admin-post.php) and notices.
 */
final class Admin {

	const SLUG       = 'isudev-reviews';
	const CAPABILITY = 'manage_options';

	/**
	 * Hooks.
	 */
	public function register(): void {
		\add_action( 'admin_menu', array( $this, 'menu' ) );
		\add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		\add_action( 'admin_notices', array( $this, 'notice' ) );
		\add_filter( 'plugin_action_links_' . \plugin_basename( FILE ), array( $this, 'action_links' ) );

		foreach ( array( 'add_source', 'add_demo', 'edit_source', 'delete_source', 'sync_source', 'save_settings', 'check_license', 'set_template', 'review_flag', 'create_page' ) as $action ) {
			\add_action( 'admin_post_isurev_' . $action, array( $this, 'handle_' . $action ) );
		}
	}

	/**
	 * Menu: Reviews › All reviews, Sources, Templates, Settings.
	 */
	public function menu(): void {
		$hook = \add_menu_page( \__( 'Reviews', 'isudev-reviews' ), \__( 'Reviews', 'isudev-reviews' ), self::CAPABILITY, self::SLUG, array( $this, 'page_reviews' ), 'dashicons-star-filled', 26 );
		\add_action( 'load-' . $hook, array( $this, 'handle_bulk' ) );
		\add_submenu_page( self::SLUG, \__( 'All reviews', 'isudev-reviews' ), \__( 'All reviews', 'isudev-reviews' ), self::CAPABILITY, self::SLUG, array( $this, 'page_reviews' ) );
		\add_submenu_page( self::SLUG, \__( 'Sources', 'isudev-reviews' ), \__( 'Sources', 'isudev-reviews' ), self::CAPABILITY, self::SLUG . '-sources', array( $this, 'page_sources' ) );
		\add_submenu_page( self::SLUG, \__( 'Templates', 'isudev-reviews' ), \__( 'Templates', 'isudev-reviews' ), self::CAPABILITY, self::SLUG . '-templates', array( $this, 'page_templates' ) );
		\add_submenu_page( self::SLUG, \__( 'Settings', 'isudev-reviews' ), \__( 'Settings', 'isudev-reviews' ), self::CAPABILITY, self::SLUG . '-settings', array( $this, 'page_settings' ) );
	}

	/**
	 * Admin CSS everywhere in the plugin; block + template styles on Templates (live previews).
	 *
	 * @param string $hook_suffix Current screen.
	 */
	public function assets( string $hook_suffix ): void {
		if ( ! \str_contains( $hook_suffix, self::SLUG ) ) {
			return;
		}

		\wp_enqueue_style( 'isurev-admin', \plugins_url( 'assets/admin.css', FILE ), array(), VERSION );

		\wp_enqueue_script(
			'isurev-admin',
			\plugins_url( 'assets/admin.js', FILE ),
			array(),
			VERSION,
			array(
				// In the head, not deferred: it has to listen before the photos fail to load.
				'in_footer' => false,
			)
		);

		if ( \str_contains( $hook_suffix, 'templates' ) || \str_contains( $hook_suffix, 'page_' . self::SLUG ) ) {
			\wp_enqueue_style( 'isudev-reviews-reviews-style' );
			Templates::enqueue_all_styles();
		}
	}

	/**
	 * Pages.
	 */
	public function page_reviews(): void {
		$reviews = new Review_Repository();
		$this->view(
			'reviews',
			array(
				'table'    => new Reviews_List_Table( $reviews, new Source_Repository() ),
				'has_any'  => $reviews->count( array( 'include_hidden' => true ) ) > 0,
				'on_page'  => self::is_block_used(),
				'has_real' => (bool) $this->real_sources(),
			)
		);
	}

	/**
	 * Sources page.
	 */
	public function page_sources(): void {
		$this->view(
			'sources',
			array(
				'sources'   => ( new Source_Repository() )->all(),
				'providers' => \array_diff_key( ( new Provider_Registry() )->all(), array( 'demo' => true ) ),
				'reviews'   => new Review_Repository(),
				'can_add'   => ! $this->real_sources() || Plugin::license()->has( 'multiple_sources' ),
				'form'      => $this->take_form(),
			)
		);
	}

	/**
	 * Sources other than the sample reviews.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function real_sources(): array {
		return \array_filter( ( new Source_Repository() )->all(), static fn( array $source ): bool => 'demo' !== $source['provider'] );
	}

	/**
	 * Whether any content uses the block. Decides if the "show them on your site" hint is still needed.
	 */
	private static function is_block_used(): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One admin screen; core has no API for "content contains this block".
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status IN ( 'publish', 'draft', 'private', 'future', 'pending' ) AND post_type <> 'revision' AND post_content LIKE %s LIMIT 1",
				'%' . $wpdb->esc_like( '<!-- wp:isudev-reviews/reviews' ) . '%'
			)
		);
	}

	/**
	 * What was typed into the add form when adding failed, once.
	 *
	 * @return array<string, string>
	 */
	private function take_form(): array {
		$key  = 'isurev_form_' . \get_current_user_id();
		$form = \get_transient( $key );
		\delete_transient( $key );

		return \is_array( $form ) ? $form : array();
	}

	/**
	 * Templates page.
	 */
	public function page_templates(): void {
		$this->view(
			'templates',
			array(
				'templates' => Templates::all(),
				'current'   => Settings::get( 'default_template' ),
			)
		);
	}

	/**
	 * Settings page.
	 */
	public function page_settings(): void {
		$this->view(
			'settings',
			array(
				'settings' => Settings::all(),
				'license'  => Plugin::license()->state(),
			)
		);
	}

	/**
	 * Settings and, on the free version, "Get Pro" on the Plugins screen.
	 *
	 * @param array<string, string> $links Action links.
	 * @return array<string, string>
	 */
	public function action_links( array $links ): array {
		$extra = array( 'settings' => '<a href="' . \esc_url( \admin_url( 'admin.php?page=' . self::SLUG . '-settings' ) ) . '">' . \esc_html__( 'Settings', 'isudev-reviews' ) . '</a>' );

		if ( ! Plugin::license()->is_pro() && Plugin::link( 'pricing' ) ) {
			$extra['get_pro'] = '<a href="' . \esc_url( Plugin::link( 'pricing' ) ) . '" target="_blank" rel="noopener"><strong>' . \esc_html__( 'Get Pro', 'isudev-reviews' ) . '</strong></a>';
		}

		return \array_merge( $extra, $links );
	}

	/**
	 * Adds a source from a pasted link and runs the first import. A source that cannot be imported is not kept:
	 * it would show nothing and use up the only source of the free version.
	 */
	public function handle_add_source(): void {
		$this->verify( 'isurev_add_source' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verify() checked the nonce.
		$link        = \sanitize_text_field( \wp_unslash( $_POST['link'] ?? '' ) );
		$provider_id = \sanitize_key( \wp_unslash( $_POST['provider'] ?? 'cloud' ) );
		// phpcs:enable

		// sanitize_text_field() drops percent-encoded characters, which Maps links are full of.
		$raw = \esc_url_raw( \trim( (string) \wp_unslash( $_POST['link'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified, sanitized as a URL.
		if ( \preg_match( '~^https?://~i', $link ) && '' !== $raw ) {
			$link = $raw;
		}

		\set_transient(
			'isurev_form_' . \get_current_user_id(),
			array(
				'link'     => $link,
				'provider' => $provider_id,
			),
			MINUTE_IN_SECONDS
		);

		$parsed = Place_Id::parse( $link );
		if ( \is_wp_error( $parsed ) ) {
			$this->redirect( 'sources', 'error', $parsed->get_error_message() );
		}

		$provider = ( new Provider_Registry() )->get( $provider_id );
		if ( ! $provider || ! \in_array( $parsed['platform'], $provider->platforms(), true ) ) {
			$this->redirect( 'sources', 'error', \__( 'Facebook reviews are not available yet. Paste a Google Maps link to your business.', 'isudev-reviews' ) );
		}

		$available = $provider->is_available( $parsed['platform'] );
		if ( \is_wp_error( $available ) ) {
			$this->redirect( 'sources', 'error', $available->get_error_message() );
		}

		if ( $this->real_sources() && ! Plugin::license()->has( 'multiple_sources' ) ) {
			$this->redirect( 'sources', 'error', \__( 'The free version supports one source. Upgrade to Pro for more.', 'isudev-reviews' ) );
		}

		$sources = new Source_Repository();
		$id      = $sources->create(
			$parsed + array(
				'provider'      => $provider_id,
				'sync_interval' => Plugin::license()->has( 'auto_sync' ) ? 'daily' : 'off',
			)
		);
		if ( \is_wp_error( $id ) ) {
			$this->redirect( 'sources', 'error', $id->get_error_message() );
		}

		$result = Plugin::sync_service()->sync( (int) $id );
		if ( \is_wp_error( $result ) ) {
			$sources->delete( (int) $id );
			$this->redirect( 'sources', 'error', $result->get_error_message() );
		}

		\delete_transient( 'isurev_form_' . \get_current_user_id() );
		$this->redirect( '', 'success', $this->sync_message( $result ) );
	}

	/**
	 * Name and auto-sync of an existing source.
	 */
	public function handle_edit_source(): void {
		$this->verify( 'isurev_edit_source' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verify() checked the nonce.
		$data     = array( 'name' => \sanitize_text_field( \wp_unslash( $_POST['name'] ?? '' ) ) );
		$interval = \sanitize_key( \wp_unslash( $_POST['sync_interval'] ?? '' ) );
		if ( \in_array( $interval, Source_Repository::INTERVALS, true ) && Plugin::license()->has( 'auto_sync' ) ) {
			$data['sync_interval'] = $interval;
		}
		( new Source_Repository() )->update( \absint( $_POST['source_id'] ?? 0 ), $data );
		// phpcs:enable

		$this->redirect( 'sources', 'success', \__( 'Source saved.', 'isudev-reviews' ) );
	}

	/**
	 * Adds (or refreshes) the demo source with sample reviews, no API needed.
	 */
	public function handle_add_demo(): void {
		$this->verify( 'isurev_add_demo' );

		$id = Demo_Provider::ensure_source();
		if ( \is_wp_error( $id ) ) {
			$this->redirect( 'sources', 'error', $id->get_error_message() );
		}

		$this->redirect_after_sync( (int) $id, '' );
	}

	/**
	 * Manual sync.
	 */
	public function handle_sync_source(): void {
		$this->verify( 'isurev_sync_source' );
		$this->redirect_after_sync( \absint( $_POST['source_id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify() checked the nonce.
	}

	/**
	 * Deletes a source and its reviews.
	 */
	public function handle_delete_source(): void {
		$this->verify( 'isurev_delete_source' );
		( new Source_Repository() )->delete( \absint( $_POST['source_id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify() checked the nonce.
		$this->redirect( 'sources', 'success', \__( 'Source and its reviews deleted.', 'isudev-reviews' ) );
	}

	/**
	 * Settings form.
	 */
	public function handle_save_settings(): void {
		$this->verify( 'isurev_save_settings' );
		$had_auto_sync = Plugin::license()->has( 'auto_sync' );
		$old_key       = Settings::get( 'license_key' );
		Settings::save( (array) \wp_unslash( $_POST['isurev'] ?? array() ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified; Settings::save() sanitizes each key.

		$key = Settings::get( 'license_key' );
		if ( '' !== $key && $key !== $old_key ) {
			$this->redirect_after_license( $had_auto_sync );
		}
		$this->redirect( 'settings', 'success', \__( 'Settings saved.', 'isudev-reviews' ) );
	}

	/**
	 * Asks the license server again, e.g. after freeing a site or renewing.
	 */
	public function handle_check_license(): void {
		$this->verify( 'isurev_check_license' );
		$had_auto_sync = Plugin::license()->has( 'auto_sync' );
		Plugin::license()->refresh();
		$this->redirect_after_license( $had_auto_sync );
	}

	/**
	 * Reports the license state instead of a bare "saved", and starts auto-sync when Pro just became active.
	 *
	 * @param bool $had_auto_sync Whether auto-sync was available before.
	 */
	private function redirect_after_license( bool $had_auto_sync ): void {
		if ( ! Plugin::license()->is_pro() ) {
			$this->redirect( 'settings', 'error', self::license_problem( Plugin::license()->state() ) );
		}

		if ( ! $had_auto_sync && Plugin::license()->has( 'auto_sync' ) ) {
			( new Source_Repository() )->enable_auto_sync();
		}
		$this->redirect( 'settings', 'success', \__( 'Pro is active. Your reviews now update by themselves, once a day.', 'isudev-reviews' ) );
	}

	/**
	 * What is wrong with the license and what to do, '' when nothing is.
	 *
	 * @param array<string, mixed> $license License state.
	 */
	public static function license_problem( array $license ): string {
		switch ( $license['status'] ) {
			case 'active':
			case 'none':
				return '';
			case 'expired':
				return \__( 'Your license has expired. Reviews stay on your site, but no longer update by themselves. Renew it in your isuDev account.', 'isudev-reviews' );
			case 'activation_limit':
				return \__( 'This license is already used on all its sites. Free a site in your isuDev account, then check again.', 'isudev-reviews' );
			case 'error':
				return \__( 'The license could not be checked. isuDev Cloud has to reach this site, so it does not work on a local or password-protected site. Otherwise try again in a few minutes.', 'isudev-reviews' );
		}

		return \__( 'This license key is not valid. Copy it again from your isuDev account.', 'isudev-reviews' );
	}

	/**
	 * Picks the site-wide default template.
	 */
	public function handle_set_template(): void {
		$this->verify( 'isurev_set_template' );

		$slug     = \sanitize_key( \wp_unslash( $_POST['template'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verify() checked the nonce.
		$template = Templates::all()[ $slug ] ?? null;

		if ( ! $template || Templates::is_locked( $template ) ) {
			$this->redirect( 'templates', 'error', \__( 'This template needs a Pro license.', 'isudev-reviews' ) );
		}

		Settings::set_default_template( $slug );
		$this->redirect( 'templates', 'success', \__( 'Default template updated.', 'isudev-reviews' ) );
	}

	/**
	 * Hide, show, pin or unpin one review (row action: GET link with nonce).
	 */
	public function handle_review_flag(): void {
		$this->verify( 'isurev_review_flag' );
		$this->apply_flag( \sanitize_key( \wp_unslash( $_GET['flag'] ?? '' ) ), array( \absint( $_GET['review'] ?? 0 ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verify() checked the nonce.
	}

	/**
	 * Bulk actions from the list table (GET form on the page itself, nonce from WP_List_Table).
	 */
	public function handle_bulk(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checked below once we know it is a bulk request.
		$action = \sanitize_key( \wp_unslash( $_REQUEST['action'] ?? '' ) );
		if ( '-1' === $action || '' === $action ) {
			$action = \sanitize_key( \wp_unslash( $_REQUEST['action2'] ?? '' ) );
		}
		if ( ! \in_array( $action, array( 'hide', 'show', 'pin', 'unpin' ), true ) || empty( $_REQUEST['review'] ) ) {
			return;
		}

		$this->verify( 'bulk-reviews' );
		$this->apply_flag( $action, \array_map( 'absint', (array) \wp_unslash( $_REQUEST['review'] ) ) );
		// phpcs:enable
	}

	/**
	 * Applies a flag and returns to the same filtered page. The caller verified the request.
	 *
	 * @param string $flag hide|show|pin|unpin.
	 * @param int[]  $ids  Review IDs.
	 */
	private function apply_flag( string $flag, array $ids ): void {
		$reviews  = new Review_Repository();
		$messages = array(
			'hide'  => \__( 'Hidden: visitors no longer see it.', 'isudev-reviews' ),
			'show'  => \__( 'Visible on the site again.', 'isudev-reviews' ),
			'pin'   => \__( 'Pinned: shown first on the site.', 'isudev-reviews' ),
			'unpin' => \__( 'Unpinned.', 'isudev-reviews' ),
		);

		if ( isset( $messages[ $flag ] ) ) {
			if ( \in_array( $flag, array( 'hide', 'show' ), true ) ) {
				$reviews->set_hidden( $ids, 'hide' === $flag );
			} else {
				$reviews->set_pinned( $ids, 'pin' === $flag );
			}
			$this->set_notice( 'success', $messages[ $flag ] );
		}

		$back = \wp_get_referer();
		\wp_safe_redirect( \remove_query_arg( array( 'action', 'action2', 'review', '_wpnonce', '_wp_http_referer' ), $back ? $back : \admin_url( 'admin.php?page=' . self::SLUG ) ) );
		exit;
	}

	/**
	 * Draft page with the block, opened in the editor.
	 */
	public function handle_create_page(): void {
		$this->verify( 'isurev_create_page' );

		$id = \wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => \__( 'Reviews', 'isudev-reviews' ),
				'post_content' => '<!-- wp:isudev-reviews/reviews {"align":"wide"} /-->',
			),
			true
		);
		if ( \is_wp_error( $id ) ) {
			$this->redirect( '', 'error', $id->get_error_message() );
		}

		\wp_safe_redirect( (string) \get_edit_post_link( $id, 'raw' ) );
		exit;
	}

	/**
	 * One-shot notice stored per user (keeps messages out of URLs).
	 */
	public function notice(): void {
		$key    = 'isurev_notice_' . \get_current_user_id();
		$notice = \get_transient( $key );

		if ( ! \is_array( $notice ) ) {
			return;
		}

		\delete_transient( $key );
		\wp_admin_notice(
			\esc_html( (string) $notice['message'] ),
			array(
				'type'        => 'error' === $notice['type'] ? 'error' : 'success',
				'dismissible' => true,
			)
		);
	}

	/**
	 * Sync and report.
	 *
	 * @param int    $source_id Source ID.
	 * @param string $page      Page to return to.
	 */
	private function redirect_after_sync( int $source_id, string $page = 'sources' ): void {
		$result = Plugin::sync_service()->sync( $source_id );

		if ( \is_wp_error( $result ) ) {
			$this->redirect( 'sources', 'error', $result->get_error_message() );
		}

		$this->redirect( $page, 'success', $this->sync_message( $result ) );
	}

	/**
	 * Result of an import in words.
	 *
	 * @param array{new: int, fetched: int} $result Sync result.
	 */
	private function sync_message( array $result ): string {
		if ( ! $result['new'] ) {
			return \__( 'Everything is up to date, no new reviews.', 'isudev-reviews' );
		}

		/* translators: %d: number of new reviews. */
		return \sprintf( \_n( 'Added %d new review.', 'Added %d new reviews.', $result['new'], 'isudev-reviews' ), $result['new'] );
	}

	/**
	 * Capability and nonce check for a form handler.
	 *
	 * @param string $action Nonce action.
	 */
	private function verify( string $action ): void {
		if ( ! \current_user_can( self::CAPABILITY ) ) {
			\wp_die( \esc_html__( 'You are not allowed to do this.', 'isudev-reviews' ), 403 );
		}
		\check_admin_referer( $action );
	}

	/**
	 * Notice for the next screen.
	 *
	 * @param string $type    success|error.
	 * @param string $message Message.
	 */
	private function set_notice( string $type, string $message ): void {
		\set_transient(
			'isurev_notice_' . \get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
			),
			MINUTE_IN_SECONDS
		);
	}

	/**
	 * Stores a notice and redirects to a plugin page.
	 *
	 * @param string $page    Page suffix ('' = reviews list).
	 * @param string $type    success|error.
	 * @param string $message Message.
	 */
	private function redirect( string $page, string $type, string $message ): void {
		$this->set_notice( $type, $message );
		\wp_safe_redirect( \admin_url( 'admin.php?page=' . self::SLUG . ( $page ? '-' . $page : '' ) ) );
		exit;
	}

	/**
	 * Includes a view with local variables.
	 *
	 * @param string               $name View file name.
	 * @param array<string, mixed> $vars Variables for the view.
	 */
	private function view( string $name, array $vars ): void {
		( static function ( string $isurev_file, array $isurev_vars ): void {
			\extract( $isurev_vars ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Scoped view variables.
			include $isurev_file;
		} )( DIR . '/includes/admin/views/' . $name . '.php', $vars );
	}
}
