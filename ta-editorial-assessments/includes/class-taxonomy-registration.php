<?php
/**
 * Taxonomy Registration Class
 *
 * Handles registration of the assessment_role custom taxonomy.
 *
 * @package TA_Editorial_Assessments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TA_Assessments_Taxonomy_Registration {

	/**
	 * Taxonomy slug
	 */
	const TAXONOMY = 'assessment_role';

	/**
	 * Initialize the class
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_taxonomy' ), 10 );
	}

	/**
	 * Register the custom taxonomy
	 */
	public static function register_taxonomy() {
		$labels = array(
			'name'              => _x( 'Assessment Roles', 'taxonomy general name', 'ta-editorial-assessments' ),
			'singular_name'     => _x( 'Assessment Role', 'taxonomy singular name', 'ta-editorial-assessments' ),
			'search_items'      => __( 'Search Assessment Roles', 'ta-editorial-assessments' ),
			'all_items'         => __( 'All Assessment Roles', 'ta-editorial-assessments' ),
			'parent_item'       => __( 'Parent Assessment Role', 'ta-editorial-assessments' ),
			'parent_item_colon' => __( 'Parent Assessment Role:', 'ta-editorial-assessments' ),
			'edit_item'         => __( 'Edit Assessment Role', 'ta-editorial-assessments' ),
			'view_item'         => __( 'View Assessment Role', 'ta-editorial-assessments' ),
			'update_item'       => __( 'Update Assessment Role', 'ta-editorial-assessments' ),
			'add_new_item'      => __( 'Add New Assessment Role', 'ta-editorial-assessments' ),
			'new_item_name'     => __( 'New Assessment Role Name', 'ta-editorial-assessments' ),
			'menu_name'         => __( 'Assessment Roles', 'ta-editorial-assessments' ),
		);

		$args = array(
			'labels'            => $labels,
			'description'       => 'Roles for assessment briefs.',
			'public'            => true,
			'publicly_queryable' => true,
			'hierarchical'      => true,
			'show_ui'           => true,
			'show_in_menu'      => true,
			'show_in_nav_menus' => true,
			'show_in_rest'      => true,
			'show_tagcloud'     => true,
			'show_in_quick_edit' => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'rewrite'           => array(
				'slug'         => 'assessment-role',
				'with_front'   => false,
				'hierarchical' => true,
			),
			'capabilities'      => array(
				'manage_terms' => 'manage_categories',
				'edit_terms'   => 'manage_categories',
				'delete_terms' => 'manage_categories',
				'assign_terms' => 'edit_posts',
			),
		);

		// Filter for customization
		$args = apply_filters( 'ta_assessments_taxonomy_args', $args );

		register_taxonomy( self::TAXONOMY, array( 'assessment_brief' ), $args );
	}
}
