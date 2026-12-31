<?php
/**
 * View: all reviews, or the first-run screen.
 *
 * @package IsuDev\Reviews
 *
 * @var \IsuDev\Reviews\Admin\Reviews_List_Table $table
 * @var bool                                     $has_any
 * @var bool                                     $on_page
 * @var bool                                     $has_real
 */

defined( 'ABSPATH' ) || exit;

$isurev_sources_url = admin_url( 'admin.php?page=isudev-reviews-sources' );

if ( $has_any ) {
	$table->prepare_items();
}
?>
<div class="wrap isurev-admin">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Reviews', 'isudev-reviews' ); ?></h1>
	<hr class="wp-header-end">

	<?php if ( ! $has_any ) : ?>
		<div class="isurev-panel">
			<h2><?php esc_html_e( 'No reviews yet', 'isudev-reviews' ); ?></h2>
			<p><?php esc_html_e( 'Connect your business and its Google reviews appear here. You then choose which ones to show on the site.', 'isudev-reviews' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( $isurev_sources_url ); ?>"><?php $has_real ? esc_html_e( 'Manage sources', 'isudev-reviews' ) : esc_html_e( 'Connect Google reviews', 'isudev-reviews' ); ?></a></p>
		</div>
	<?php else : ?>
		<?php if ( ! $on_page ) : ?>
			<div class="isurev-panel isurev-next">
				<div>
					<h2><?php esc_html_e( 'Show them on your site', 'isudev-reviews' ); ?></h2>
					<p><?php esc_html_e( 'Edit any page and add the “Reviews” block, or start with a ready draft page.', 'isudev-reviews' ); ?></p>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'isurev_create_page' ); ?>
					<input type="hidden" name="action" value="isurev_create_page">
					<button class="button button-primary"><?php esc_html_e( 'Create a page with reviews', 'isudev-reviews' ); ?></button>
				</form>
			</div>
		<?php endif; ?>

		<?php $table->views(); ?>
		<form method="get">
			<input type="hidden" name="page" value="isudev-reviews">
			<?php $table->search_box( __( 'Search reviews', 'isudev-reviews' ), 'isurev' ); ?>
			<?php $table->display(); ?>
		</form>
	<?php endif; ?>
</div>
