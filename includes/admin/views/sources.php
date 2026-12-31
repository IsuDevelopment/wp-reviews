<?php
/**
 * View: sources.
 *
 * @package IsuDev\Reviews
 *
 * @var array<int, array<string, mixed>>                  $sources
 * @var array<string, \IsuDev\Reviews\Providers\Provider> $providers Without the sample reviews.
 * @var \IsuDev\Reviews\Review_Repository                 $reviews
 * @var bool                                              $can_add   False on the free version with its one source used.
 * @var array<string, string>                             $form      Values to restore after a failed attempt.
 */

use IsuDev\Reviews\Plugin;
use IsuDev\Reviews\Renderer;

defined( 'ABSPATH' ) || exit;

$isurev_post_url  = admin_url( 'admin-post.php' );
$isurev_auto      = Plugin::license()->has( 'auto_sync' );
$isurev_facebook  = Plugin::license()->has( 'facebook' );
$isurev_has_demo  = in_array( 'demo', array_column( $sources, 'provider' ), true );
$isurev_intervals = array(
	'daily'  => __( 'Once a day', 'isudev-reviews' ),
	'weekly' => __( 'Once a week', 'isudev-reviews' ),
	'off'    => __( 'Only when I click “Update now”', 'isudev-reviews' ),
);
?>
<div class="wrap isurev-admin">
	<h1><?php esc_html_e( 'Review sources', 'isudev-reviews' ); ?></h1>

	<?php foreach ( $sources as $isurev_source ) : ?>
		<?php
		$isurev_is_demo = 'demo' === $isurev_source['provider'];
		$isurev_stored  = $reviews->count(
			array(
				'source_ids'     => array( (int) $isurev_source['id'] ),
				'include_hidden' => true,
			)
		);
		$isurev_name    = '' !== (string) $isurev_source['name'] ? (string) $isurev_source['name'] : (string) $isurev_source['external_id'];
		?>
		<div class="isurev-panel isurev-source">
			<div class="isurev-source__main">
				<h2>
					<?php echo Renderer::platform_icon( (string) $isurev_source['platform'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Renderer. ?>
					<?php echo esc_html( $isurev_name ); ?>
				</h2>
				<?php if ( $isurev_source['rating_avg'] ) : ?>
					<p class="isurev-source__rating">
						<strong><?php echo esc_html( number_format_i18n( (float) $isurev_source['rating_avg'], 1 ) ); ?></strong>
						<?php echo Renderer::stars( (float) $isurev_source['rating_avg'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Renderer. ?>
						<?php
						/* translators: %s: number of reviews. */
						echo esc_html( sprintf( _n( 'Based on %s review', 'Based on %s reviews', (int) $isurev_source['rating_count'], 'isudev-reviews' ), number_format_i18n( (int) $isurev_source['rating_count'] ) ) );
						?>
					</p>
				<?php endif; ?>
				<p class="isurev-source__meta">
					<?php /* translators: %s: number of reviews. */ ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=isudev-reviews&source=' . (int) $isurev_source['id'] ) ); ?>"><?php echo esc_html( sprintf( __( 'Reviews on this site: %s', 'isudev-reviews' ), number_format_i18n( $isurev_stored ) ) ); ?></a>
					<?php if ( $isurev_source['last_synced_at'] ) : ?>
						<span>
						<?php
						/* translators: %s: human time difference. */
						echo esc_html( sprintf( __( 'Updated %s ago', 'isudev-reviews' ), human_time_diff( (int) strtotime( $isurev_source['last_synced_at'] . ' UTC' ) ) ) );
						?>
						</span>
					<?php endif; ?>
					<?php if ( ! $isurev_is_demo && $isurev_auto ) : ?>
						<span>
						<?php
						if ( 'off' === $isurev_source['sync_interval'] ) {
							esc_html_e( 'Automatic updates: off', 'isudev-reviews' );
						} else {
							/* translators: %s: how often, e.g. "once a day". */
							echo esc_html( sprintf( __( 'Automatic updates: %s', 'isudev-reviews' ), mb_strtolower( $isurev_intervals[ $isurev_source['sync_interval'] ] ?? (string) $isurev_source['sync_interval'] ) ) );
						}
						?>
						</span>
					<?php endif; ?>
				</p>
				<?php if ( 'error' === $isurev_source['last_status'] ) : ?>
					<p class="isurev-source__error"><strong><?php esc_html_e( 'The last update failed.', 'isudev-reviews' ); ?></strong> <?php echo esc_html( (string) $isurev_source['last_error'] ); ?></p>
				<?php endif; ?>
				<?php if ( $isurev_is_demo ) : ?>
					<p class="description"><?php esc_html_e( 'Sample reviews. Visitors stop seeing them as soon as you connect your own business, unless a block has them chosen.', 'isudev-reviews' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="isurev-source__actions">
				<?php if ( ! $isurev_is_demo ) : ?>
					<form method="post" action="<?php echo esc_url( $isurev_post_url ); ?>">
						<?php wp_nonce_field( 'isurev_sync_source' ); ?>
						<input type="hidden" name="action" value="isurev_sync_source">
						<input type="hidden" name="source_id" value="<?php echo esc_attr( (string) $isurev_source['id'] ); ?>">
						<button class="button" data-isurev-busy="<?php esc_attr_e( 'Fetching reviews…', 'isudev-reviews' ); ?>"><?php esc_html_e( 'Update now', 'isudev-reviews' ); ?></button>
					</form>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( $isurev_post_url ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this source and all its reviews?', 'isudev-reviews' ) ); ?>');">
					<?php wp_nonce_field( 'isurev_delete_source' ); ?>
					<input type="hidden" name="action" value="isurev_delete_source">
					<input type="hidden" name="source_id" value="<?php echo esc_attr( (string) $isurev_source['id'] ); ?>">
					<button class="button-link button-link-delete"><?php esc_html_e( 'Delete', 'isudev-reviews' ); ?></button>
				</form>
			</div>

			<?php if ( ! $isurev_is_demo ) : ?>
				<details class="isurev-more-options">
					<summary><?php esc_html_e( 'Options', 'isudev-reviews' ); ?></summary>
					<form method="post" action="<?php echo esc_url( $isurev_post_url ); ?>">
						<?php wp_nonce_field( 'isurev_edit_source' ); ?>
						<input type="hidden" name="action" value="isurev_edit_source">
						<input type="hidden" name="source_id" value="<?php echo esc_attr( (string) $isurev_source['id'] ); ?>">
						<p>
							<label for="isurev-name-<?php echo esc_attr( (string) $isurev_source['id'] ); ?>"><?php esc_html_e( 'Name', 'isudev-reviews' ); ?></label>
							<input type="text" class="regular-text" id="isurev-name-<?php echo esc_attr( (string) $isurev_source['id'] ); ?>" name="name" value="<?php echo esc_attr( (string) $isurev_source['name'] ); ?>">
						</p>
						<?php if ( $isurev_auto ) : ?>
							<p>
								<label for="isurev-interval-<?php echo esc_attr( (string) $isurev_source['id'] ); ?>"><?php esc_html_e( 'Automatic updates', 'isudev-reviews' ); ?></label>
								<select id="isurev-interval-<?php echo esc_attr( (string) $isurev_source['id'] ); ?>" name="sync_interval">
									<?php foreach ( $isurev_intervals as $isurev_value => $isurev_label ) : ?>
										<option value="<?php echo esc_attr( $isurev_value ); ?>" <?php selected( $isurev_source['sync_interval'], $isurev_value ); ?>><?php echo esc_html( $isurev_label ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
						<?php endif; ?>
						<p><button class="button"><?php esc_html_e( 'Save', 'isudev-reviews' ); ?></button></p>
					</form>
				</details>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>

	<?php if ( $can_add ) : ?>
		<div class="isurev-panel">
			<h2><?php count( $sources ) > (int) $isurev_has_demo ? esc_html_e( 'Connect another business', 'isudev-reviews' ) : esc_html_e( 'Connect your business', 'isudev-reviews' ); ?></h2>
			<form method="post" action="<?php echo esc_url( $isurev_post_url ); ?>">
				<?php wp_nonce_field( 'isurev_add_source' ); ?>
				<input type="hidden" name="action" value="isurev_add_source">
				<p>
					<label for="isurev-link"><strong><?php esc_html_e( 'Google Maps link to your business', 'isudev-reviews' ); ?></strong></label><br>
					<input type="text" class="large-text" id="isurev-link" name="link" required placeholder="https://maps.app.goo.gl/…" value="<?php echo esc_attr( $form['link'] ?? '' ); ?>" aria-describedby="isurev-link-help" autocomplete="off" spellcheck="false">
				</p>
				<p class="description" id="isurev-link-help">
					<?php esc_html_e( 'Find your business in Google Maps, click Share, then Copy link, and paste it here.', 'isudev-reviews' ); ?>
					<a href="https://www.google.com/maps" target="_blank" rel="noopener"><?php esc_html_e( 'Open Google Maps', 'isudev-reviews' ); ?></a>
					<?php if ( $isurev_facebook ) : ?>
						<br><?php esc_html_e( 'For Facebook reviews paste the numeric ID of your page instead.', 'isudev-reviews' ); ?>
					<?php endif; ?>
				</p>
				<details class="isurev-more-options" <?php echo 'cloud' !== ( $form['provider'] ?? 'cloud' ) ? 'open' : ''; ?>>
					<summary><?php esc_html_e( 'More options', 'isudev-reviews' ); ?></summary>
					<fieldset class="isurev-choices">
						<legend><?php esc_html_e( 'How to fetch', 'isudev-reviews' ); ?></legend>
						<?php foreach ( $providers as $isurev_provider ) : ?>
							<label>
								<input type="radio" name="provider" value="<?php echo esc_attr( $isurev_provider->id() ); ?>" <?php checked( $form['provider'] ?? 'cloud', $isurev_provider->id() ); ?>>
								<?php echo esc_html( $isurev_provider->label() ); ?>
							</label>
						<?php endforeach; ?>
					</fieldset>
				</details>
				<p><button class="button button-primary" data-isurev-busy="<?php esc_attr_e( 'Fetching reviews…', 'isudev-reviews' ); ?>"><?php esc_html_e( 'Fetch reviews', 'isudev-reviews' ); ?></button></p>
			</form>
		</div>
	<?php endif; ?>

	<?php if ( ! $isurev_auto && Plugin::link( 'pricing' ) ) : ?>
		<p class="isurev-upsell">
			<?php esc_html_e( 'The free version fetches the 8 newest reviews when you click. Pro updates them every day by itself, with the full history, Facebook and more businesses.', 'isudev-reviews' ); ?>
			<a href="<?php echo esc_url( Plugin::link( 'pricing' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'isudev-reviews' ); ?></a>
		</p>
	<?php endif; ?>

	<?php if ( ! $sources ) : ?>
		<form method="post" action="<?php echo esc_url( $isurev_post_url ); ?>">
			<?php wp_nonce_field( 'isurev_add_demo' ); ?>
			<input type="hidden" name="action" value="isurev_add_demo">
			<p>
				<?php esc_html_e( 'Just looking, or working on a local site?', 'isudev-reviews' ); ?>
				<button class="button-link"><?php esc_html_e( 'Try it with 30 sample reviews', 'isudev-reviews' ); ?></button>
			</p>
		</form>
	<?php endif; ?>
</div>
