<?php
/**
 * View: settings and license.
 *
 * @package IsuDev\Reviews
 *
 * @var array<string, string> $settings
 * @var array<string, mixed>  $license
 */

use IsuDev\Reviews\Admin\Admin;
use IsuDev\Reviews\Plugin;

defined( 'ABSPATH' ) || exit;

$isurev_is_pro  = 'pro' === $license['tier'] && 'active' === $license['status'];
$isurev_has_key = '' !== $settings['license_key'];
$isurev_problem = Admin::license_problem( $license );
?>
<div class="wrap isurev-admin">
	<h1><?php esc_html_e( 'Reviews settings', 'isudev-reviews' ); ?></h1>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" autocomplete="off">
		<?php wp_nonce_field( 'isurev_save_settings' ); ?>
		<input type="hidden" name="action" value="isurev_save_settings">

		<div class="isurev-panel">
			<h2>
				<?php esc_html_e( 'License', 'isudev-reviews' ); ?>
				<span class="isurev-status isurev-status--<?php echo $isurev_is_pro ? 'ok' : ( $isurev_problem ? 'error' : 'muted' ); ?>">
					<?php
					if ( $isurev_is_pro ) {
						esc_html_e( 'Pro is active', 'isudev-reviews' );
					} elseif ( $isurev_problem ) {
						esc_html_e( 'Pro is not active', 'isudev-reviews' );
					} else {
						esc_html_e( 'Free version', 'isudev-reviews' );
					}
					?>
				</span>
			</h2>

			<?php if ( $isurev_is_pro ) : ?>
				<p>
					<?php
					if ( $license['expires_at'] ) {
						/* translators: %s: date. */
						echo esc_html( sprintf( __( 'Paid until %s.', 'isudev-reviews' ), wp_date( (string) get_option( 'date_format' ), (int) strtotime( (string) $license['expires_at'] ) ) ) );
					}
					?>
					<?php if ( Plugin::link( 'account' ) ) : ?>
						<a href="<?php echo esc_url( Plugin::link( 'account' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Manage your license, sites and billing', 'isudev-reviews' ); ?></a>
					<?php endif; ?>
				</p>
			<?php elseif ( $isurev_problem ) : ?>
				<p class="isurev-source__error"><?php echo esc_html( $isurev_problem ); ?></p>
				<p>
					<?php // Submits the separate form below: a form cannot sit inside this one. ?>
					<button class="button" form="isurev-check-license"><?php esc_html_e( 'Check again', 'isudev-reviews' ); ?></button>
					<?php if ( Plugin::link( 'account' ) ) : ?>
						<a class="button-link" href="<?php echo esc_url( Plugin::link( 'account' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open your isuDev account', 'isudev-reviews' ); ?></a>
					<?php endif; ?>
				</p>
			<?php else : ?>
				<p>
					<?php esc_html_e( 'Pro updates reviews by itself every day and adds the full history, Facebook, more businesses and the Pro template.', 'isudev-reviews' ); ?>
					<?php if ( Plugin::link( 'pricing' ) ) : ?>
						<a href="<?php echo esc_url( Plugin::link( 'pricing' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'isudev-reviews' ); ?></a>
					<?php endif; ?>
				</p>
			<?php endif; ?>

			<p>
				<label for="isurev-license_key"><strong><?php esc_html_e( 'License key', 'isudev-reviews' ); ?></strong></label><br>
				<?php // Secrets are write-only: the stored value is never printed back. ?>
				<input type="password" class="regular-text" id="isurev-license_key" name="isurev[license_key]" value="" placeholder="<?php echo $isurev_has_key ? esc_attr__( 'Saved. Type to replace.', 'isudev-reviews' ) : ''; ?>" autocomplete="new-password" spellcheck="false">
				<?php if ( $isurev_has_key ) : ?>
					<label><input type="checkbox" name="isurev[license_key_clear]" value="1"> <?php esc_html_e( 'Remove', 'isudev-reviews' ); ?></label>
				<?php else : ?>
					<br><span class="description"><?php esc_html_e( 'You get it by e-mail after buying Pro. It is also in your isuDev account.', 'isudev-reviews' ); ?></span>
				<?php endif; ?>
			</p>
		</div>

		<details class="isurev-panel isurev-advanced">
			<summary><?php esc_html_e( 'Advanced', 'isudev-reviews' ); ?></summary>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="isurev-google_api_key"><?php esc_html_e( 'Google API key', 'isudev-reviews' ); ?></label></th>
					<td>
						<input type="password" class="regular-text" id="isurev-google_api_key" name="isurev[google_api_key]" value="" placeholder="<?php echo '' !== $settings['google_api_key'] ? esc_attr__( 'Saved. Type to replace.', 'isudev-reviews' ) : ''; ?>" autocomplete="new-password" spellcheck="false">
						<?php if ( '' !== $settings['google_api_key'] ) : ?>
							<label><input type="checkbox" name="isurev[google_api_key_clear]" value="1"> <?php esc_html_e( 'Remove', 'isudev-reviews' ); ?></label>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Only for the "Google Places API" provider. Restrict the key to the Places API (New).', 'isudev-reviews' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="isurev-language"><?php esc_html_e( 'Review language', 'isudev-reviews' ); ?></label></th>
					<td>
						<input type="text" class="small-text" id="isurev-language" name="isurev[language]" value="<?php echo esc_attr( $settings['language'] ); ?>" maxlength="5">
						<p class="description"><?php esc_html_e( 'Two-letter code, e.g. pl. Used when the source supports translations.', 'isudev-reviews' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="isurev-api-url"><?php esc_html_e( 'Cloud API URL', 'isudev-reviews' ); ?></label></th>
					<td>
						<input type="url" class="regular-text code" id="isurev-api-url" name="isurev[api_url]" value="<?php echo esc_attr( $settings['api_url'] ); ?>">
						<p class="description"><?php esc_html_e( 'Change only for development.', 'isudev-reviews' ); ?></p>
					</td>
				</tr>
			</table>
		</details>
		<?php submit_button(); ?>
	</form>

	<form id="isurev-check-license" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'isurev_check_license' ); ?>
		<input type="hidden" name="action" value="isurev_check_license">
	</form>
</div>
