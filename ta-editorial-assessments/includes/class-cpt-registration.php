<?php
/**
 * CPT Registration Class
 *
 * Handles registration of the assessment_brief custom post type.
 *
 * @package TA_Editorial_Assessments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TA_Assessments_CPT_Registration {

	/**
	 * Post type slug
	 */
	const POST_TYPE = 'assessment_brief';

	/**
	 * Initialize the class
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ), 10 );
		add_action( 'init', array( __CLASS__, 'add_admin_columns' ), 20 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'set_custom_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'custom_column_content' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'custom_updated_messages' ) );
	}

	/**
	 * Register the custom post type
	 */
	public static function register_cpt() {
		$labels = array(
			'name'                  => _x( 'Assessment Briefs', 'Post type general name', 'ta-editorial-assessments' ),
			'singular_name'         => _x( 'Assessment Brief', 'Post type singular name', 'ta-editorial-assessments' ),
			'menu_name'             => _x( 'Assessment Briefs', 'Admin Menu text', 'ta-editorial-assessments' ),
			'name_admin_bar'        => _x( 'Assessment Brief', 'Add New on Toolbar', 'ta-editorial-assessments' ),
			'add_new'               => __( 'Add New', 'ta-editorial-assessments' ),
			'add_new_item'          => __( 'Add New Assessment Brief', 'ta-editorial-assessments' ),
			'new_item'              => __( 'New Assessment Brief', 'ta-editorial-assessments' ),
			'edit_item'             => __( 'Edit Assessment Brief', 'ta-editorial-assessments' ),
			'view_item'             => __( 'View Assessment Brief', 'ta-editorial-assessments' ),
			'all_items'             => __( 'All Assessment Briefs', 'ta-editorial-assessments' ),
			'search_items'          => __( 'Search Assessment Briefs', 'ta-editorial-assessments' ),
			'parent_item_colon'     => __( 'Parent Assessment Briefs:', 'ta-editorial-assessments' ),
			'not_found'             => __( 'No assessment briefs found.', 'ta-editorial-assessments' ),
			'not_found_in_trash'    => __( 'No assessment briefs found in Trash.', 'ta-editorial-assessments' ),
			'featured_image'        => _x( 'Brief Cover Image', 'Overrides the "Featured Image" phrase', 'ta-editorial-assessments' ),
			'set_featured_image'    => _x( 'Set cover image', 'Overrides the "Set featured image" phrase', 'ta-editorial-assessments' ),
			'remove_featured_image' => _x( 'Remove cover image', 'Overrides the "Remove featured image" phrase', 'ta-editorial-assessments' ),
			'use_featured_image'    => _x( 'Use as cover image', 'Overrides the "Use as featured image" phrase', 'ta-editorial-assessments' ),
		);

		$args = array(
			'labels'              => $labels,
			'description'         => 'Assessment briefs for editorial evaluation.',
			'public'              => true,
			'publicly_queryable'  => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => true,
			'show_in_admin_bar'   => true,
			'show_in_rest'        => true,
			'query_var'           => true,
			'rewrite'             => array(
				'slug'       => 'assessment-briefs',
				'with_front' => false,
			),
			'capability_type'     => 'post',
			'has_archive'         => true,
			'hierarchical'        => false,
			'menu_position'       => 25,
			'menu_icon'           => 'dashicons-clipboard',
			'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author' ),
			'taxonomies'          => array( 'assessment_role' ),
			'can_export'          => true,
			'delete_with_user'    => false,
		);

		// Filter for customization
		$args = apply_filters( 'ta_assessments_cpt_args', $args );

		register_post_type( self::POST_TYPE, $args );
	}

	/**
	 * Set custom admin columns
	 */
	public static function set_custom_columns( $columns ) {
		$new_columns = array();
		$new_columns['cb'] = $columns['cb'];
		$new_columns['title'] = $columns['title'];
		$new_columns['assessment_role'] = __( 'Role', 'ta-editorial-assessments' );
		$new_columns['duration'] = __( 'Duration', 'ta-editorial-assessments' );
		$new_columns['status'] = __( 'Status', 'ta-editorial-assessments' );
		$new_columns['date'] = $columns['date'];

		return $new_columns;
	}

	/**
	 * Add admin columns
	 */
	public static function add_admin_columns() {
		// Placeholder for any additional column setup
	}

	/**
	 * Custom column content
	 */
	public static function custom_column_content( $column, $post_id ) {
		switch ( $column ) {
			case 'assessment_role':
				$terms = get_the_terms( $post_id, 'assessment_role' );
				if ( $terms && ! is_wp_error( $terms ) ) {
					$term_links = array();
					foreach ( $terms as $term ) {
						$term_links[] = sprintf(
							'<a href="%s">%s</a>',
							esc_url( add_query_arg( array( 'post_type' => self::POST_TYPE, 'assessment_role' => $term->slug ), 'edit.php' ) ),
							esc_html( $term->name )
						);
					}
					echo implode( ', ', $term_links );
				} else {
					echo '—';
				}
				break;

			case 'duration':
				$duration = get_post_meta( $post_id, '_ta_duration', true );
				$unit = get_post_meta( $post_id, '_ta_duration_unit', true );
				if ( $duration ) {
					echo esc_html( $duration . ' ' . ( $unit ? $unit : 'hours' ) );
				} else {
					echo '—';
				}
				break;

			case 'status':
				$status = get_post_meta( $post_id, '_ta_status', true );
				if ( $status ) {
					$statuses = self::get_status_options();
					$status_label = isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status;
					echo esc_html( $status_label );
				} else {
					echo '—';
				}
				break;
		}
	}

	/**
	 * Get status options
	 */
	public static function get_status_options() {
		return apply_filters( 'ta_assessments_status_options', array(
			'draft'      => __( 'Draft', 'ta-editorial-assessments' ),
			'pending'    => __( 'Pending Review', 'ta-editorial-assessments' ),
			'active'     => __( 'Active', 'ta-editorial-assessments' ),
			'completed'  => __( 'Completed', 'ta-editorial-assessments' ),
			'archived'   => __( 'Archived', 'ta-editorial-assessments' ),
		) );
	}

	/**
	 * Custom updated messages
	 */
	public static function custom_updated_messages( $messages ) {
		global $post;

		$permalink = get_permalink( $post );
		$preview_url = get_preview_post_link( $post );

		$messages[ self::POST_TYPE ] = array(
			0  => '', // Unused. Messages start at index 1.
			1  => sprintf( __( 'Assessment brief updated. <a href="%s">View brief</a>', 'ta-editorial-assessments' ), esc_url( $permalink ) ),
			2  => __( 'Custom field updated.', 'ta-editorial-assessments' ),
			3  => __( 'Custom field deleted.', 'ta-editorial-assessments' ),
			4  => __( 'Assessment brief updated.', 'ta-editorial-assessments' ),
			5  => isset( $_GET['revision'] ) ? sprintf( __( 'Assessment brief restored to revision from %s', 'ta-editorial-assessments' ), wp_post_revision_title( (int) $_GET['revision'], false ) ) : false,
			6  => sprintf( __( 'Assessment brief published. <a href="%s">View brief</a>', 'ta-editorial-assessments' ), esc_url( $permalink ) ),
			7  => __( 'Assessment brief saved.', 'ta-editorial-assessments' ),
			8  => sprintf( __( 'Assessment brief submitted. <a target="_blank" href="%s">Preview brief</a>', 'ta-editorial-assessments' ), esc_url( $preview_url ) ),
			9  => sprintf( __( 'Assessment brief scheduled for: <strong>%1$s</strong>. <a target="_blank" href="%2$s">Preview brief</a>', 'ta-editorial-assessments' ), date_i18n( __( 'M j, Y @ G:i', 'ta-editorial-assessments' ), strtotime( $post->post_date ) ), esc_url( $permalink ) ),
			10 => sprintf( __( 'Assessment brief draft updated. <a target="_blank" href="%s">Preview brief</a>', 'ta-editorial-assessments' ), esc_url( $preview_url ) ),
		);

		return $messages;
	}
}
