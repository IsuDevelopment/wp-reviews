<?php
/**
 * Reviews list table.
 *
 * @package IsuDev\Reviews
 */

declare( strict_types = 1 );

namespace IsuDev\Reviews\Admin;

use IsuDev\Reviews\Renderer;
use IsuDev\Reviews\Review_Repository;
use IsuDev\Reviews\Source_Repository;

defined( 'ABSPATH' ) || exit;

if ( ! \class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * All stored reviews with source filter and hide/show.
 */
final class Reviews_List_Table extends \WP_List_Table {

	const PER_PAGE = 20;

	/**
	 * Source names by ID.
	 *
	 * @var array<int, string>
	 */
	private array $source_names = array();

	/**
	 * Constructor.
	 *
	 * @param Review_Repository $reviews Reviews.
	 * @param Source_Repository $sources Sources.
	 */
	public function __construct( private Review_Repository $reviews, Source_Repository $sources ) {
		parent::__construct(
			array(
				'singular' => 'review',
				'plural'   => 'reviews',
				'ajax'     => false,
			)
		);

		foreach ( $sources->all() as $source ) {
			$this->source_names[ (int) $source['id'] ] = '' !== (string) $source['name'] ? (string) $source['name'] : (string) $source['external_id'];
		}
	}

	/**
	 * Columns.
	 *
	 * @return array<string, string>
	 */
	public function get_columns(): array {
		return array(
			'cb'           => '<input type="checkbox" />',
			'author_name'  => \__( 'Author', 'isudev-reviews' ),
			'rating'       => \__( 'Rating', 'isudev-reviews' ),
			'content'      => \__( 'Review', 'isudev-reviews' ),
			'source_id'    => \__( 'Source', 'isudev-reviews' ),
			'published_at' => \__( 'Date', 'isudev-reviews' ),
		);
	}

	/**
	 * Bulk actions.
	 *
	 * @return array<string, string>
	 */
	protected function get_bulk_actions(): array {
		return array(
			'hide'  => \__( 'Hide', 'isudev-reviews' ),
			'show'  => \__( 'Show', 'isudev-reviews' ),
			'pin'   => \__( 'Pin', 'isudev-reviews' ),
			'unpin' => \__( 'Unpin', 'isudev-reviews' ),
		);
	}

	/**
	 * All, visible, hidden and pinned, with counts. Empty groups are left out.
	 *
	 * @return array<string, string>
	 */
	protected function get_views(): array {
		$labels = array(
			''        => \__( 'All', 'isudev-reviews' ),
			'visible' => \_x( 'Visible', 'filter', 'isudev-reviews' ),
			'pinned'  => \_x( 'Pinned', 'filter', 'isudev-reviews' ),
			'hidden'  => \_x( 'Hidden', 'filter', 'isudev-reviews' ),
		);
		$views  = array();

		foreach ( $labels as $status => $label ) {
			$count = $this->reviews->count(
				array(
					'include_hidden' => true,
					'status'         => $status,
				)
			);
			if ( ! $count && '' !== $status ) {
				continue;
			}
			$views[ '' === $status ? 'all' : $status ] = \sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
				\esc_url( \add_query_arg( \array_filter( array( 'status' => $status ) ), \admin_url( 'admin.php?page=isudev-reviews' ) ) ),
				$status === $this->current_status() ? ' class="current" aria-current="page"' : '',
				\esc_html( $label ),
				\esc_html( \number_format_i18n( $count ) )
			);
		}

		return $views;
	}

	/**
	 * Current status filter.
	 */
	private function current_status(): string {
		$status = \sanitize_key( \wp_unslash( $_GET['status'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.

		return \in_array( $status, array( 'visible', 'hidden', 'pinned' ), true ) ? $status : '';
	}

	/**
	 * Current star filter, 0 = all.
	 */
	private function current_rating(): int {
		return \min( 5, \absint( $_GET['rating'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
	}

	/**
	 * Current source filter.
	 */
	private function current_source(): int {
		return \absint( $_GET['source'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
	}

	/**
	 * Loads the page of items.
	 */
	public function prepare_items(): void {
		$args = array(
			'source_ids'     => $this->current_source() ? array( $this->current_source() ) : array(),
			'include_hidden' => true,
			'status'         => $this->current_status(),
			'rating'         => $this->current_rating(),
			'search'         => \sanitize_text_field( \wp_unslash( $_GET['s'] ?? '' ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		);

		$total = $this->reviews->count( $args );

		$this->items = $this->reviews->query(
			$args + array(
				'limit'  => self::PER_PAGE,
				'offset' => ( $this->get_pagenum() - 1 ) * self::PER_PAGE,
			)
		);

		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => self::PER_PAGE,
			)
		);
		$this->_column_headers = array( $this->get_columns(), array(), array(), 'author_name' );
	}

	/**
	 * Rating filter, and a source filter when there is more than one source.
	 *
	 * @param string $which top|bottom.
	 */
	protected function extra_tablenav( $which ): void {
		if ( 'top' !== $which ) {
			return;
		}
		?>
		<div class="alignleft actions">
			<?php if ( '' !== $this->current_status() ) : ?>
				<input type="hidden" name="status" value="<?php echo \esc_attr( $this->current_status() ); ?>">
			<?php endif; ?>
			<label class="screen-reader-text" for="isurev-rating-filter"><?php \esc_html_e( 'Filter by rating', 'isudev-reviews' ); ?></label>
			<select name="rating" id="isurev-rating-filter">
				<option value="0"><?php \esc_html_e( 'All ratings', 'isudev-reviews' ); ?></option>
				<?php for ( $stars = 5; $stars >= 1; $stars-- ) : ?>
					<option value="<?php echo \esc_attr( (string) $stars ); ?>" <?php \selected( $this->current_rating(), $stars ); ?>><?php echo \esc_html( \str_repeat( '★', $stars ) . \str_repeat( '☆', 5 - $stars ) ); ?></option>
				<?php endfor; ?>
			</select>
			<?php if ( \count( $this->source_names ) > 1 ) : ?>
				<label class="screen-reader-text" for="isurev-source-filter"><?php \esc_html_e( 'Filter by source', 'isudev-reviews' ); ?></label>
				<select name="source" id="isurev-source-filter">
					<option value="0"><?php \esc_html_e( 'All sources', 'isudev-reviews' ); ?></option>
					<?php foreach ( $this->source_names as $id => $name ) : ?>
						<option value="<?php echo \esc_attr( (string) $id ); ?>" <?php \selected( $this->current_source(), $id ); ?>><?php echo \esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
			<?php \submit_button( \__( 'Filter', 'isudev-reviews' ), '', 'filter_action', false ); ?>
		</div>
		<?php
	}

	/**
	 * Hidden rows get a class.
	 *
	 * @param array<string, mixed> $item Row.
	 */
	public function single_row( $item ): void {
		echo '<tr class="' . ( (int) $item['is_hidden'] ? 'isurev-row--hidden' : '' ) . '">';
		$this->single_row_columns( $item );
		echo '</tr>';
	}

	/**
	 * Checkbox.
	 *
	 * @param array<string, mixed> $item Row.
	 */
	protected function column_cb( $item ): string {
		return \sprintf( '<input type="checkbox" name="review[]" value="%d" />', (int) $item['id'] );
	}

	/**
	 * Author with avatar and hide/show row action.
	 *
	 * @param array<string, mixed> $item Row.
	 */
	protected function column_author_name( array $item ): string {
		$hidden = (bool) (int) $item['is_hidden'];
		$pinned = (bool) (int) $item['is_pinned'];

		$actions = array(
			'visibility' => $this->flag_link( (int) $item['id'], $hidden ? 'show' : 'hide', $hidden ? \__( 'Show', 'isudev-reviews' ) : \__( 'Hide', 'isudev-reviews' ) ),
			'pin'        => $this->flag_link( (int) $item['id'], $pinned ? 'unpin' : 'pin', $pinned ? \__( 'Unpin', 'isudev-reviews' ) : \__( 'Pin', 'isudev-reviews' ) ),
		);
		if ( '' !== (string) $item['review_url'] ) {
			$actions['view'] = \sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', \esc_url( (string) $item['review_url'] ), \esc_html__( 'View original', 'isudev-reviews' ) );
		}

		return \sprintf(
			'<div class="isurev-admin-author">%1$s<strong>%2$s</strong>%3$s</div>%4$s',
			Renderer::avatar( $item ),
			\esc_html( (string) $item['author_name'] ),
			( $pinned ? ' <span class="isurev-badge isurev-badge--pinned">' . \esc_html__( 'Pinned', 'isudev-reviews' ) . '</span>' : '' )
				. ( $hidden ? ' <span class="isurev-badge">' . \esc_html__( 'Hidden', 'isudev-reviews' ) . '</span>' : '' ),
			$this->row_actions( $actions )
		);
	}

	/**
	 * Row action that sets a flag.
	 *
	 * @param int    $id    Review ID.
	 * @param string $flag  hide|show|pin|unpin.
	 * @param string $label Link text.
	 */
	private function flag_link( int $id, string $flag, string $label ): string {
		$url = \wp_nonce_url( \admin_url( 'admin-post.php?action=isurev_review_flag&review=' . $id . '&flag=' . $flag ), 'isurev_review_flag' );

		return \sprintf( '<a href="%s">%s</a>', \esc_url( $url ), \esc_html( $label ) );
	}

	/**
	 * Stars.
	 *
	 * @param array<string, mixed> $item Row.
	 */
	protected function column_rating( array $item ): string {
		return Renderer::stars( $item['rating'], (string) $item['recommendation'] );
	}

	/**
	 * Text excerpt.
	 *
	 * @param array<string, mixed> $item Row.
	 */
	protected function column_content( array $item ): string {
		$content = (string) $item['content'];

		return '' === $content
			? '<em>' . \esc_html__( '(rating only)', 'isudev-reviews' ) . '</em>'
			: \esc_html( \wp_trim_words( $content, 40 ) );
	}

	/**
	 * Platform icon + source name.
	 *
	 * @param array<string, mixed> $item Row.
	 */
	protected function column_source_id( array $item ): string {
		return Renderer::platform_icon( (string) $item['platform'] ) . ' ' . \esc_html( $this->source_names[ (int) $item['source_id'] ] ?? '' );
	}

	/**
	 * Date.
	 *
	 * @param array<string, mixed> $item Row.
	 */
	protected function column_published_at( array $item ): string {
		return \esc_html( \wp_date( (string) \get_option( 'date_format' ), (int) \strtotime( $item['published_at'] . ' UTC' ) ) );
	}

	/**
	 * Empty state.
	 */
	public function no_items(): void {
		\esc_html_e( 'No reviews match these filters.', 'isudev-reviews' );
	}
}
