<?php
/**
 * Admin Meta Boxes Class
 *
 * Handles admin meta boxes for assessment briefs.
 *
 * @package TA_Editorial_Assessments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TA_Assessments_Admin_Meta_Boxes {

	/**
	 * Post type
	 */
	const POST_TYPE = 'assessment_brief';

	/**
	 * Nonce action
	 */
	const NONCE_ACTION = 'ta_assessments_save_meta';

	/**
	 * Nonce name
	 */
	const NONCE_NAME = 'ta_assessments_meta_nonce';

	/**
	 * Initialize the class
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_meta_boxes' ), 10, 2 );
	}

	/**
	 * Add meta boxes
	 */
	public static function add_meta_boxes() {
		add_meta_box(
			'ta_assessment_details',
			__( 'Assessment Details', 'ta-editorial-assessments' ),
			array( __CLASS__, 'render_details_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'ta_assessment_rubric',
			__( 'Scoring Rubric', 'ta-editorial-assessments' ),
			array( __CLASS__, 'render_rubric_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render details meta box
	 */
	public static function render_details_meta_box( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$duration = get_post_meta( $post->ID, '_ta_duration', true );
		$duration_unit = get_post_meta( $post->ID, '_ta_duration_unit', true );
		$status = get_post_meta( $post->ID, '_ta_status', true );
		$reviewer_notes = get_post_meta( $post->ID, '_ta_reviewer_notes', true );

		$status_options = TA_Assessments_CPT_Registration::get_status_options();
		$duration_units = array(
			'minutes' => __( 'Minutes', 'ta-editorial-assessments' ),
			'hours'   => __( 'Hours', 'ta-editorial-assessments' ),
			'days'    => __( 'Days', 'ta-editorial-assessments' ),
		);

		?>
		<div class="ta-assessments-meta-wrapper">
			<div class="ta-field">
				<label for="ta_duration">
					<?php esc_html_e( 'Duration', 'ta-editorial-assessments' ); ?>
				</label>
				<div class="ta-duration-wrapper">
					<input type="number" 
						   id="ta_duration" 
						   name="ta_duration" 
						   value="<?php echo esc_attr( $duration ); ?>" 
						   min="0" 
						   step="0.5"
						   class="small-text">
					<select id="ta_duration_unit" name="ta_duration_unit" class="small-text">
						<?php foreach ( $duration_units as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" 
									<?php selected( $duration_unit, $value ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<p class="description">
					<?php esc_html_e( 'Estimated time to complete this assessment.', 'ta-editorial-assessments' ); ?>
				</p>
			</div>

			<div class="ta-field">
				<label for="ta_status">
					<?php esc_html_e( 'Status', 'ta-editorial-assessments' ); ?>
				</label>
				<select id="ta_status" name="ta_status" class="widefat">
					<option value=""><?php esc_html_e( 'Select Status', 'ta-editorial-assessments' ); ?></option>
					<?php foreach ( $status_options as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" 
								<?php selected( $status, $value ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="ta-field">
				<label for="ta_reviewer_notes">
					<?php esc_html_e( 'Reviewer Notes', 'ta-editorial-assessments' ); ?>
				</label>
				<textarea id="ta_reviewer_notes" 
						  name="ta_reviewer_notes" 
						  rows="6" 
						  class="large-text"
						  data-char-counter="true"
						  maxlength="1000"><?php echo esc_textarea( $reviewer_notes ); ?></textarea>
				<div class="ta-char-counter">
					<span class="ta-char-count">0</span> / 1000
				</div>
				<p class="description">
					<?php esc_html_e( 'Internal notes for reviewers. Not visible to candidates.', 'ta-editorial-assessments' ); ?>
				</p>
			</div>
		</div>

		<style>
			.ta-assessments-meta-wrapper .ta-field {
				margin-bottom: 15px;
			}
			.ta-assessments-meta-wrapper label {
				display: block;
				font-weight: 600;
				margin-bottom: 5px;
			}
			.ta-duration-wrapper {
				display: flex;
				gap: 10px;
				align-items: center;
			}
			.ta-char-counter {
				font-size: 12px;
				color: #666;
				margin-top: 5px;
			}
		</style>
		<?php
	}

	/**
	 * Render rubric meta box
	 */
	public static function render_rubric_meta_box( $post ) {
		$rubric = get_post_meta( $post->ID, '_ta_rubric', true );
		if ( ! is_array( $rubric ) ) {
			$rubric = array();
		}

		?>
		<div class="ta-rubric-wrapper">
			<div id="ta-rubric-rows">
				<?php if ( empty( $rubric ) ) : ?>
					<?php self::render_rubric_row( 0 ); ?>
				<?php else : ?>
					<?php foreach ( $rubric as $index => $row ) : ?>
						<?php self::render_rubric_row( $index, $row ); ?>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
			<button type="button" 
					class="button button-secondary" 
					id="ta-add-rubric-row">
				<?php esc_html_e( '+ Add Rubric Row', 'ta-editorial-assessments' ); ?>
			</button>
			<p class="description">
				<?php esc_html_e( 'Define scoring criteria for this assessment.', 'ta-editorial-assessments' ); ?>
			</p>
		</div>

		<style>
			.ta-rubric-row {
				background: #f9f9f9;
				padding: 15px;
				margin-bottom: 10px;
				border: 1px solid #ddd;
				position: relative;
			}
			.ta-rubric-row .ta-remove-row {
				position: absolute;
				top: 10px;
				right: 10px;
				color: #a00;
				text-decoration: none;
				font-size: 18px;
				line-height: 1;
			}
			.ta-rubric-row .ta-remove-row:hover {
				color: #f00;
			}
			.ta-rubric-row .ta-field {
				margin-bottom: 10px;
			}
			.ta-rubric-row .ta-field:last-child {
				margin-bottom: 0;
			}
			.ta-rubric-row label {
				display: block;
				font-weight: 600;
				margin-bottom: 5px;
			}
			.ta-rubric-row .ta-points-wrapper {
				display: flex;
				align-items: center;
				gap: 10px;
			}
		</style>
		<?php
	}

	/**
	 * Render single rubric row
	 */
	private static function render_rubric_row( $index, $row = array() ) {
		$criteria = isset( $row['criteria'] ) ? $row['criteria'] : '';
		$description = isset( $row['description'] ) ? $row['description'] : '';
		$points = isset( $row['points'] ) ? $row['points'] : '';

		?>
		<div class="ta-rubric-row" data-index="<?php echo esc_attr( $index ); ?>">
			<a href="#" class="ta-remove-row" title="<?php esc_attr_e( 'Remove row', 'ta-editorial-assessments' ); ?>">&times;</a>
			<div class="ta-field">
				<label for="ta_rubric_<?php echo esc_attr( $index ); ?>_criteria">
					<?php esc_html_e( 'Criteria', 'ta-editorial-assessments' ); ?>
				</label>
				<input type="text" 
					   id="ta_rubric_<?php echo esc_attr( $index ); ?>_criteria" 
					   name="ta_rubric[<?php echo esc_attr( $index ); ?>][criteria]" 
					   value="<?php echo esc_attr( $criteria ); ?>" 
					   class="widefat">
			</div>
			<div class="ta-field">
				<label for="ta_rubric_<?php echo esc_attr( $index ); ?>_description">
					<?php esc_html_e( 'Description', 'ta-editorial-assessments' ); ?>
				</label>
				<textarea id="ta_rubric_<?php echo esc_attr( $index ); ?>_description" 
						  name="ta_rubric[<?php echo esc_attr( $index ); ?>][description]" 
						  rows="2" 
						  class="wide-text"><?php echo esc_textarea( $description ); ?></textarea>
			</div>
			<div class="ta-field">
				<label for="ta_rubric_<?php echo esc_attr( $index ); ?>_points">
					<?php esc_html_e( 'Points', 'ta-editorial-assessments' ); ?>
				</label>
				<div class="ta-points-wrapper">
					<input type="number" 
						   id="ta_rubric_<?php echo esc_attr( $index ); ?>_points" 
						   name="ta_rubric[<?php echo esc_attr( $index ); ?>][points]" 
						   value="<?php echo esc_attr( $points ); ?>" 
						   min="0" 
						   step="1"
						   class="small-text">
					<span><?php esc_html_e( 'points', 'ta-editorial-assessments' ); ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Save meta boxes
	 */
	public static function save_meta_boxes( $post_id, $post ) {
		// Check nonce
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || 
		     ! wp_verify_nonce( $_POST[ self::NONCE_NAME ], self::NONCE_ACTION ) ) {
			return;
		}

		// Check autosave
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check permissions
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Check post type
		if ( $post->post_type !== self::POST_TYPE ) {
			return;
		}

		// Save duration
		if ( isset( $_POST['ta_duration'] ) ) {
			$duration = sanitize_text_field( $_POST['ta_duration'] );
			update_post_meta( $post_id, '_ta_duration', $duration );
		}

		// Save duration unit
		if ( isset( $_POST['ta_duration_unit'] ) ) {
			$allowed_units = array( 'minutes', 'hours', 'days' );
			$unit = sanitize_text_field( $_POST['ta_duration_unit'] );
			if ( in_array( $unit, $allowed_units, true ) ) {
				update_post_meta( $post_id, '_ta_duration_unit', $unit );
			}
		}

		// Save status
		if ( isset( $_POST['ta_status'] ) ) {
			$status_options = array_keys( TA_Assessments_CPT_Registration::get_status_options() );
			$status = sanitize_text_field( $_POST['ta_status'] );
			if ( in_array( $status, $status_options, true ) ) {
				update_post_meta( $post_id, '_ta_status', $status );
			}
		}

		// Save reviewer notes
		if ( isset( $_POST['ta_reviewer_notes'] ) ) {
			$notes = sanitize_textarea_field( $_POST['ta_reviewer_notes'] );
			update_post_meta( $post_id, '_ta_reviewer_notes', $notes );
		}

		// Save rubric
		if ( isset( $_POST['ta_rubric'] ) && is_array( $_POST['ta_rubric'] ) ) {
			$rubric = array();
			foreach ( $_POST['ta_rubric'] as $row ) {
				if ( isset( $row['criteria'] ) && ! empty( $row['criteria'] ) ) {
					$rubric[] = array(
						'criteria'    => sanitize_text_field( $row['criteria'] ),
						'description' => sanitize_textarea_field( $row['description'] ),
						'points'      => absint( $row['points'] ),
					);
				}
			}
			update_post_meta( $post_id, '_ta_rubric', $rubric );
		}

		// Action hook for custom processing
		do_action( 'ta_assessments_after_save_meta', $post_id, $post );
	}
}
