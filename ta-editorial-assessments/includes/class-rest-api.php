<?php
/**
 * REST API Class
 *
 * Handles custom REST API endpoints for assessment briefs.
 *
 * @package TA_Editorial_Assessments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TA_Assessments_REST_API {

	/**
	 * API namespace
	 */
	const NAMESPACE = 'ta-assessments/v1';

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
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register REST API routes
	 */
	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/briefs',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_briefs' ),
					'permission_callback' => array( __CLASS__, 'get_briefs_permission' ),
					'args'                => self::get_briefs_args(),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/briefs/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_brief' ),
					'permission_callback' => array( __CLASS__, 'get_brief_permission' ),
					'args'                => array(
						'id' => array(
							'required'          => true,
							'validate_callback' => function( $param ) {
								return is_numeric( $param );
							},
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);
	}

	/**
	 * Get briefs endpoint arguments
	 */
	private static function get_briefs_args() {
		return array(
			'role' => array(
				'required'          => false,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => function( $param ) {
					return is_string( $param );
				},
			),
			'status' => array(
				'required'          => false,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => function( $param ) {
					return is_string( $param );
				},
			),
			'per_page' => array(
				'required'          => false,
				'default'           => 10,
				'sanitize_callback' => 'absint',
				'validate_callback' => function( $param ) {
					return is_numeric( $param ) && $param > 0 && $param <= 100;
				},
			),
			'page' => array(
				'required'          => false,
				'default'           => 1,
				'sanitize_callback' => 'absint',
				'validate_callback' => function( $param ) {
					return is_numeric( $param ) && $param > 0;
				},
			),
			'orderby' => array(
				'required'          => false,
				'default'           => 'date',
				'sanitize_callback' => 'sanitize_key',
				'validate_callback' => function( $param ) {
					return in_array( $param, array( 'date', 'title', 'modified', 'menu_order' ), true );
				},
			),
			'order' => array(
				'required'          => false,
				'default'           => 'DESC',
				'sanitize_callback' => 'sanitize_key',
				'validate_callback' => function( $param ) {
					return in_array( strtoupper( $param ), array( 'ASC', 'DESC' ), true );
				},
			),
		);
	}

	/**
	 * Permission callback for get_briefs
	 */
	public static function get_briefs_permission() {
		// Public endpoint - no authentication required
		// Only returns published posts
		return true;
	}

	/**
	 * Permission callback for get_brief
	 */
	public static function get_brief_permission() {
		// Public endpoint - no authentication required
		// Only returns published posts
		return true;
	}

	/**
	 * Get briefs endpoint
	 *
	 * @param WP_REST_Request $request Request object
	 * @return WP_REST_Response|WP_Error Response object
	 */
	public static function get_briefs( $request ) {
		$params = $request->get_params();

		// Build query arguments
		$query_args = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => isset( $params['per_page'] ) ? absint( $params['per_page'] ) : 10,
			'paged'          => isset( $params['page'] ) ? absint( $params['page'] ) : 1,
			'orderby'        => isset( $params['orderby'] ) ? sanitize_key( $params['orderby'] ) : 'date',
			'order'          => isset( $params['order'] ) ? strtoupper( sanitize_key( $params['order'] ) ) : 'DESC',
		);

		// Filter by role taxonomy
		if ( ! empty( $params['role'] ) ) {
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => self::TAXONOMY,
					'field'    => 'slug',
					'terms'    => sanitize_text_field( $params['role'] ),
				),
			);
		}

		// Filter by meta status
		if ( ! empty( $params['status'] ) ) {
			$status_options = array_keys( TA_Assessments_CPT_Registration::get_status_options() );
			if ( in_array( $params['status'], $status_options, true ) ) {
				$query_args['meta_query'] = array(
					array(
						'key'   => '_ta_status',
						'value' => sanitize_text_field( $params['status'] ),
					),
				);
			}
		}

		// Filter for customization
		$query_args = apply_filters( 'ta_assessments_rest_query_args', $query_args, $request );

		// Run query
		$query = new WP_Query( $query_args );

		// Build response
		$briefs = array();
		foreach ( $query->posts as $post ) {
			$briefs[] = self::prepare_brief_data( $post );
		}

		$response = array(
			'data' => $briefs,
			'meta' => array(
				'total'      => (int) $query->found_posts,
				'pages'      => (int) $query->max_num_pages,
				'current_page' => (int) $query_args['paged'],
				'per_page'   => (int) $query_args['posts_per_page'],
			),
		);

		// Filter for customization
		$response = apply_filters( 'ta_assessments_rest_response', $response, $query, $request );

		return rest_ensure_response( $response );
	}

	/**
	 * Get single brief endpoint
	 *
	 * @param WP_REST_Request $request Request object
	 * @return WP_REST_Response|WP_Error Response object
	 */
	public static function get_brief( $request ) {
		$post_id = absint( $request->get_param( 'id' ) );

		$post = get_post( $post_id );

		if ( ! $post || $post->post_type !== self::POST_TYPE ) {
			return new WP_Error(
				'not_found',
				__( 'Assessment brief not found.', 'ta-editorial-assessments' ),
				array( 'status' => 404 )
			);
		}

		if ( $post->post_status !== 'publish' ) {
			return new WP_Error(
				'not_published',
				__( 'Assessment brief is not published.', 'ta-editorial-assessments' ),
				array( 'status' => 403 )
			);
		}

		$data = self::prepare_brief_data( $post );

		// Filter for customization
		$data = apply_filters( 'ta_assessments_rest_single_response', $data, $post, $request );

		return rest_ensure_response( $data );
	}

	/**
	 * Prepare brief data for response
	 *
	 * @param WP_Post $post Post object
	 * @return array Prepared data
	 */
	private static function prepare_brief_data( $post ) {
		// Get meta data
		$duration = get_post_meta( $post->ID, '_ta_duration', true );
		$duration_unit = get_post_meta( $post->ID, '_ta_duration_unit', true );
		$status = get_post_meta( $post->ID, '_ta_status', true );
		$reviewer_notes = get_post_meta( $post->ID, '_ta_reviewer_notes', true );
		$rubric = get_post_meta( $post->ID, '_ta_rubric', true );

		// Get roles
		$roles = get_the_terms( $post->ID, self::TAXONOMY );
		$role_data = array();
		if ( $roles && ! is_wp_error( $roles ) ) {
			foreach ( $roles as $role ) {
				$role_data[] = array(
					'id'   => $role->term_id,
					'name' => $role->name,
					'slug' => $role->slug,
				);
			}
		}

		// Calculate total points
		$total_points = 0;
		if ( is_array( $rubric ) ) {
			foreach ( $rubric as $row ) {
				$total_points += isset( $row['points'] ) ? absint( $row['points'] ) : 0;
			}
		}

		// Status label
		$status_options = TA_Assessments_CPT_Registration::get_status_options();
		$status_label = isset( $status_options[ $status ] ) ? $status_options[ $status ] : '';

		// Build response data
		$data = array(
			'id'              => $post->ID,
			'title'           => array(
				'rendered' => get_the_title( $post->ID ),
				'raw'      => $post->post_title,
			),
			'content'         => array(
				'rendered' => apply_filters( 'the_content', $post->post_content ),
				'raw'      => $post->post_content,
			),
			'excerpt'         => array(
				'rendered' => apply_filters( 'the_excerpt', get_the_excerpt( $post->ID ) ),
				'raw'      => $post->post_excerpt,
			),
			'link'            => get_permalink( $post->ID ),
			'date'            => get_the_date( 'c', $post->ID ),
			'date_gmt'        => get_post_time( 'c', true, $post->ID ),
			'modified'        => get_the_modified_date( 'c', $post->ID ),
			'modified_gmt'    => get_post_modified_time( 'c', true, $post->ID ),
			'author'          => $post->post_author,
			'featured_media'  => get_post_thumbnail_id( $post->ID ),
			'meta'            => array(
				'duration'       => absint( $duration ),
				'duration_unit' => sanitize_text_field( $duration_unit ),
				'status'         => sanitize_text_field( $status ),
				'status_label'   => sanitize_text_field( $status_label ),
				'reviewer_notes' => sanitize_textarea_field( $reviewer_notes ),
				'rubric'         => is_array( $rubric ) ? $rubric : array(),
				'total_points'   => absint( $total_points ),
			),
			'roles'           => $role_data,
		);

		// Add featured media URL if exists
		if ( has_post_thumbnail( $post->ID ) ) {
			$thumbnail_id = get_post_thumbnail_id( $post->ID );
			$thumbnail_url = wp_get_attachment_image_url( $thumbnail_id, 'medium' );
			if ( $thumbnail_url ) {
				$data['featured_media_url'] = esc_url_raw( $thumbnail_url );
			}
		}

		// Filter for customization
		$data = apply_filters( 'ta_assessments_rest_prepare_brief', $data, $post );

		return $data;
	}
}
