<?php
/**
 * Shortcode Handler Class
 *
 * Handles the [ta_assessment_briefs] shortcode.
 *
 * @package TA_Editorial_Assessments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TA_Assessments_Shortcode_Handler {

	/**
	 * Post type
	 */
	const POST_TYPE = 'assessment_brief';

	/**
	 * Taxonomy
	 */
	const TAXONOMY = 'assessment_role';

	/**
	 * Initialize the class
	 */
	public static function init() {
		add_shortcode( 'ta_assessment_briefs', array( __CLASS__, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_styles' ) );
	}

	/**
	 * Enqueue frontend styles
	 */
	public static function enqueue_styles() {
		wp_enqueue_style(
			'ta-assessments-frontend',
			TA_ASSESSMENTS_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			TA_ASSESSMENTS_VERSION
		);
	}

	/**
	 * Render shortcode
	 *
	 * @param array $atts Shortcode attributes
	 * @return string Shortcode output
	 */
	public static function render_shortcode( $atts ) {
		$atts = shortcode_atts( array(
			'role'        => '',
			'limit'       => 10,
			'orderby'     => 'date',
			'order'       => 'DESC',
			'status'      => '',
			'template'    => '',
			'columns'     => 1,
		), $atts, 'ta_assessment_briefs' );

		// Sanitize attributes
		$role = sanitize_text_field( $atts['role'] );
		$limit = absint( $atts['limit'] );
		$orderby = sanitize_key( $atts['orderby'] );
		$order = strtoupper( sanitize_key( $atts['order'] ) );
		$status = sanitize_text_field( $atts['status'] );
		$template = sanitize_text_field( $atts['template'] );
		$columns = absint( $atts['columns'] );

		// Validate order
		if ( ! in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
			$order = 'DESC';
		}

		// Build query arguments
		$query_args = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'orderby'        => $orderby,
			'order'          => $order,
			'no_found_rows'  => true,
		);

		// Filter by role taxonomy
		if ( ! empty( $role ) ) {
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => self::TAXONOMY,
					'field'    => 'slug',
					'terms'    => $role,
				),
			);
		}

		// Filter by meta status
		if ( ! empty( $status ) ) {
			$status_options = array_keys( TA_Assessments_CPT_Registration::get_status_options() );
			if ( in_array( $status, $status_options, true ) ) {
				$query_args['meta_query'] = array(
					array(
						'key'   => '_ta_status',
						'value' => $status,
					),
				);
			}
		}

		// Filter for customization
		$query_args = apply_filters( 'ta_assessments_shortcode_query_args', $query_args, $atts );

		// Run query
		$query = new WP_Query( $query_args );

		// Buffer output
		ob_start();

		// Load template
		if ( ! empty( $template ) ) {
			// Custom template from theme
			$template_path = locate_template( array( 'ta-assessments/' . $template . '.php' ) );
			if ( $template_path ) {
				load_template( $template_path, false );
			} else {
				self::render_default_template( $query, $atts );
			}
		} else {
			self::render_default_template( $query, $atts );
		}

		$output = ob_get_clean();

		// Filter for customization
		$output = apply_filters( 'ta_assessments_shortcode_output', $output, $query, $atts );

		return $output;
	}

	/**
	 * Render default template
	 *
	 * @param WP_Query $query Query object
	 * @param array $atts Shortcode attributes
	 */
	private static function render_default_template( $query, $atts ) {
		if ( ! $query->have_posts() ) {
			echo '<p class="ta-assessments-no-results">' . esc_html__( 'No assessment briefs found.', 'ta-editorial-assessments' ) . '</p>';
			return;
		}

		$columns = absint( $atts['columns'] );
		$grid_class = $columns > 1 ? 'ta-assessments-grid ta-assessments-grid-' . $columns : 'ta-assessments-list';

		echo '<div class="' . esc_attr( $grid_class ) . '">';

		while ( $query->have_posts() ) {
			$query->the_post();
			self::render_brief_card( get_the_ID(), $atts );
		}

		echo '</div>';

		wp_reset_postdata();
	}

	/**
	 * Render single brief card
	 *
	 * @param int $post_id Post ID
	 * @param array $atts Shortcode attributes
	 */
	private static function render_brief_card( $post_id, $atts ) {
		$title = get_the_title( $post_id );
		$excerpt = get_the_excerpt( $post_id );
		$permalink = get_permalink( $post_id );
		$thumbnail = get_the_post_thumbnail( $post_id, 'medium', array( 'class' => 'ta-assessments-thumbnail' ) );

		// Get meta data
		$duration = get_post_meta( $post_id, '_ta_duration', true );
		$duration_unit = get_post_meta( $post_id, '_ta_duration_unit', true );
		$status = get_post_meta( $post_id, '_ta_status', true );

		// Get roles
		$roles = get_the_terms( $post_id, self::TAXONOMY );
		$role_names = array();
		if ( $roles && ! is_wp_error( $roles ) ) {
			foreach ( $roles as $role ) {
				$role_names[] = $role->name;
			}
		}

		// Get rubric total points
		$rubric = get_post_meta( $post_id, '_ta_rubric', true );
		$total_points = 0;
		if ( is_array( $rubric ) ) {
			foreach ( $rubric as $row ) {
				$total_points += isset( $row['points'] ) ? absint( $row['points'] ) : 0;
			}
		}

		// Status label
		$status_options = TA_Assessments_CPT_Registration::get_status_options();
		$status_label = isset( $status_options[ $status ] ) ? $status_options[ $status ] : '';

		?>
		<div class="ta-assessments-card">
			<?php if ( $thumbnail ) : ?>
				<div class="ta-assessments-card-image">
					<?php echo $thumbnail; ?>
				</div>
			<?php endif; ?>

			<div class="ta-assessments-card-content">
				<h3 class="ta-assessments-card-title">
					<a href="<?php echo esc_url( $permalink ); ?>">
						<?php echo esc_html( $title ); ?>
					</a>
				</h3>

				<?php if ( ! empty( $role_names ) ) : ?>
					<div class="ta-assessments-card-roles">
						<span class="ta-assessments-label"><?php esc_html_e( 'Role:', 'ta-editorial-assessments' ); ?></span>
						<?php echo esc_html( implode( ', ', $role_names ) ); ?>
					</div>
				<?php endif; ?>

				<?php if ( $duration ) : ?>
					<div class="ta-assessments-card-duration">
						<span class="ta-assessments-label"><?php esc_html_e( 'Duration:', 'ta-editorial-assessments' ); ?></span>
						<?php echo esc_html( $duration . ' ' . ( $duration_unit ? $duration_unit : 'hours' ) ); ?>
					</div>
				<?php endif; ?>

				<?php if ( $status_label ) : ?>
					<div class="ta-assessments-card-status">
						<span class="ta-assessments-label"><?php esc_html_e( 'Status:', 'ta-editorial-assessments' ); ?></span>
						<span class="ta-assessments-status-badge ta-assessments-status-<?php echo esc_attr( $status ); ?>">
							<?php echo esc_html( $status_label ); ?>
						</span>
					</div>
				<?php endif; ?>

				<?php if ( $total_points > 0 ) : ?>
					<div class="ta-assessments-card-points">
						<span class="ta-assessments-label"><?php esc_html_e( 'Total Points:', 'ta-editorial-assessments' ); ?></span>
						<?php echo esc_html( $total_points ); ?>
					</div>
				<?php endif; ?>

				<?php if ( $excerpt ) : ?>
					<div class="ta-assessments-card-excerpt">
						<?php echo wp_kses_post( $excerpt ); ?>
					</div>
				<?php endif; ?>

				<div class="ta-assessments-card-link">
					<a href="<?php echo esc_url( $permalink ); ?>" class="button">
						<?php esc_html_e( 'View Details', 'ta-editorial-assessments' ); ?>
					</a>
				</div>
			</div>
		</div>
		<?php
	}
}
