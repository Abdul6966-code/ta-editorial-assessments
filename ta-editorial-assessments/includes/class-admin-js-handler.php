<?php
/**
 * Admin JS Handler Class
 *
 * Handles JavaScript enhancements for admin interface.
 *
 * @package TA_Editorial_Assessments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TA_Assessments_Admin_JS_Handler {

	/**
	 * Post type
	 */
	const POST_TYPE = 'assessment_brief';

	/**
	 * Initialize the class
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );
	}

	/**
	 * Enqueue admin scripts
	 */
	public static function enqueue_scripts( $hook ) {
		// Only load on our post type edit screens
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		global $post;
		if ( ! $post || $post->post_type !== self::POST_TYPE ) {
			return;
		}

		wp_enqueue_script(
			'ta-assessments-admin',
			TA_ASSESSMENTS_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			TA_ASSESSMENTS_VERSION,
			true
		);

		wp_enqueue_style(
			'ta-assessments-admin',
			TA_ASSESSMENTS_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			TA_ASSESSMENTS_VERSION
		);

		// Localize script
		wp_localize_script( 'ta-assessments-admin', 'taAssessmentsAdmin', array(
			'addRowText' => __( '+ Add Rubric Row', 'ta-editorial-assessments' ),
			'removeRowText' => __( 'Remove row', 'ta-editorial-assessments' ),
			'criteriaText' => __( 'Criteria', 'ta-editorial-assessments' ),
			'descriptionText' => __( 'Description', 'ta-editorial-assessments' ),
			'pointsText' => __( 'Points', 'ta-editorial-assessments' ),
		) );
	}
}
