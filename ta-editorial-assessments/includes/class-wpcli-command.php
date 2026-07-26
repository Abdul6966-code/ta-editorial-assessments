<?php
/**
 * WP-CLI Command Class
 *
 * Handles WP-CLI commands for assessment briefs.
 *
 * @package TA_Editorial_Assessments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TA_Assessments_WPCLI_Command {

	/**
	 * Post type
	 */
	const POST_TYPE = 'assessment_brief';

	/**
	 * Taxonomy
	 */
	const TAXONOMY = 'assessment_role';

	/**
	 * Import assessment briefs from CSV file
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to CSV file to import
	 *
	 * [--dry-run]
	 * : Preview the import without actually creating posts
	 *
	 * [--skip-existing]
	 * : Skip posts that already exist (based on title)
	 *
	 * [--author=<id>]
	 * : Set author ID for imported posts. Default: current user
	 *
	 * [--status=<status>]
	 * : Set post status for imported posts. Default: publish
	 *
	 * ## EXAMPLES
	 *
	 *     wp ta-assessments import assessments.csv --dry-run
	 *     wp ta-assessments import assessments.csv --author=1 --status=publish
	 *
	 * @when before_wp_load
	 */
	public function import( $args, $assoc_args ) {
		$file = $args[0];

		// Check if file exists
		if ( ! file_exists( $file ) ) {
			WP_CLI::error( sprintf( __( 'File not found: %s', 'ta-editorial-assessments' ), $file ) );
		}

		// Check if file is readable
		if ( ! is_readable( $file ) ) {
			WP_CLI::error( sprintf( __( 'File is not readable: %s', 'ta-editorial-assessments' ), $file ) );
		}

		// Parse flags
		$dry_run = isset( $assoc_args['dry-run'] );
		$skip_existing = isset( $assoc_args['skip-existing'] );
		$author_id = isset( $assoc_args['author'] ) ? absint( $assoc_args['author'] ) : get_current_user_id();
		$post_status = isset( $assoc_args['status'] ) ? sanitize_key( $assoc_args['status'] ) : 'publish';

		// Validate author
		if ( ! get_userdata( $author_id ) ) {
			WP_CLI::error( sprintf( __( 'Invalid author ID: %d', 'ta-editorial-assessments' ), $author_id ) );
		}

		// Validate post status
		$valid_statuses = array( 'publish', 'draft', 'pending', 'private' );
		if ( ! in_array( $post_status, $valid_statuses, true ) ) {
			WP_CLI::error( sprintf( __( 'Invalid post status: %s', 'ta-editorial-assessments' ), $post_status ) );
		}

		WP_CLI::log( sprintf( __( 'Reading CSV file: %s', 'ta-editorial-assessments' ), $file ) );

		// Parse CSV
		$rows = $this->parse_csv( $file );

		if ( empty( $rows ) ) {
			WP_CLI::error( __( 'No data found in CSV file', 'ta-editorial-assessments' ) );
		}

		WP_CLI::log( sprintf( __( 'Found %d rows in CSV file', 'ta-editorial-assessments' ), count( $rows ) ) );

		// Validate headers
		$headers = array_keys( $rows[0] );
		$required_headers = array( 'title', 'content' );
		$missing_headers = array_diff( $required_headers, $headers );

		if ( ! empty( $missing_headers ) ) {
			WP_CLI::error( sprintf( __( 'Missing required columns: %s', 'ta-editorial-assessments' ), implode( ', ', $missing_headers ) ) );
		}

		// Show dry-run mode
		if ( $dry_run ) {
			WP_CLI::warning( __( 'DRY RUN MODE - No posts will be created', 'ta-editorial-assessments' ) );
		}

		// Process rows
		$success_count = 0;
		$error_count = 0;
		$skipped_count = 0;
		$errors = array();

		$progress = \WP_CLI\Utils\make_progress_bar( __( 'Processing rows', 'ta-editorial-assessments' ), count( $rows ) );

		foreach ( $rows as $index => $row ) {
			$progress->tick();

			// Validate required fields
			if ( empty( $row['title'] ) || empty( $row['content'] ) ) {
				$error_count++;
				$errors[] = sprintf( __( 'Row %d: Missing title or content', 'ta-editorial-assessments' ), $index + 2 );
				continue;
			}

			// Check if post already exists
			if ( $skip_existing ) {
				$existing = get_page_by_title( $row['title'], OBJECT, self::POST_TYPE );
				if ( $existing ) {
					$skipped_count++;
					continue;
				}
			}

			// Prepare post data
			$post_data = array(
				'post_title'   => sanitize_text_field( $row['title'] ),
				'post_content' => wp_kses_post( $row['content'] ),
				'post_status'  => $post_status,
				'post_author'  => $author_id,
				'post_type'    => self::POST_TYPE,
			);

			// Add excerpt if provided
			if ( isset( $row['excerpt'] ) && ! empty( $row['excerpt'] ) ) {
				$post_data['post_excerpt'] = sanitize_textarea_field( $row['excerpt'] );
			}

			// Dry run - just validate
			if ( $dry_run ) {
				$success_count++;
				continue;
			}

			// Insert post
			$post_id = wp_insert_post( $post_data, true );

			if ( is_wp_error( $post_id ) ) {
				$error_count++;
				$errors[] = sprintf( __( 'Row %d: %s', 'ta-editorial-assessments' ), $index + 2, $post_id->get_error_message() );
				continue;
			}

			// Add role taxonomy
			if ( isset( $row['role'] ) && ! empty( $row['role'] ) ) {
				$role = sanitize_text_field( $row['role'] );
				$term = term_exists( $role, self::TAXONOMY );

				if ( ! $term ) {
					$term = wp_insert_term( $role, self::TAXONOMY );
				}

				if ( ! is_wp_error( $term ) ) {
					wp_set_object_terms( $post_id, $term['term_id'], self::TAXONOMY );
				}
			}

			// Add duration
			if ( isset( $row['duration'] ) && ! empty( $row['duration'] ) ) {
				$duration = absint( $row['duration'] );
				$duration_unit = isset( $row['duration_unit'] ) ? sanitize_text_field( $row['duration_unit'] ) : 'hours';
				update_post_meta( $post_id, '_ta_duration', $duration );
				update_post_meta( $post_id, '_ta_duration_unit', $duration_unit );
			}

			// Add status
			if ( isset( $row['status'] ) && ! empty( $row['status'] ) ) {
				$status_options = array_keys( TA_Assessments_CPT_Registration::get_status_options() );
				$status = sanitize_text_field( $row['status'] );
				if ( in_array( $status, $status_options, true ) ) {
					update_post_meta( $post_id, '_ta_status', $status );
				}
			}

			// Add reviewer notes
			if ( isset( $row['reviewer_notes'] ) && ! empty( $row['reviewer_notes'] ) ) {
				$notes = sanitize_textarea_field( $row['reviewer_notes'] );
				update_post_meta( $post_id, '_ta_reviewer_notes', $notes );
			}

			// Add rubric (JSON format)
			if ( isset( $row['rubric'] ) && ! empty( $row['rubric'] ) ) {
				$rubric = json_decode( $row['rubric'], true );
				if ( is_array( $rubric ) ) {
					$sanitized_rubric = array();
					foreach ( $rubric as $row_data ) {
						if ( isset( $row_data['criteria'] ) ) {
							$sanitized_rubric[] = array(
								'criteria'    => sanitize_text_field( $row_data['criteria'] ),
								'description' => isset( $row_data['description'] ) ? sanitize_textarea_field( $row_data['description'] ) : '',
								'points'      => isset( $row_data['points'] ) ? absint( $row_data['points'] ) : 0,
							);
						}
					}
					update_post_meta( $post_id, '_ta_rubric', $sanitized_rubric );
				}
			}

			$success_count++;
		}

		$progress->finish();

		// Display results
		WP_CLI::log( '' );
		WP_CLI::log( __( 'Import Summary:', 'ta-editorial-assessments' ) );
		WP_CLI::log( sprintf( __( 'Total rows processed: %d', 'ta-editorial-assessments' ), count( $rows ) ) );
		WP_CLI::log( sprintf( __( 'Successful: %d', 'ta-editorial-assessments' ), $success_count ) );
		WP_CLI::log( sprintf( __( 'Skipped: %d', 'ta-editorial-assessments' ), $skipped_count ) );
		WP_CLI::log( sprintf( __( 'Errors: %d', 'ta-editorial-assessments' ), $error_count ) );

		if ( ! empty( $errors ) ) {
			WP_CLI::log( '' );
			WP_CLI::log( __( 'Errors:', 'ta-editorial-assessments' ) );
			foreach ( $errors as $error ) {
				WP_CLI::log( '  - ' . $error );
			}
		}

		if ( $dry_run ) {
			WP_CLI::success( __( 'Dry run completed successfully', 'ta-editorial-assessments' ) );
		} elseif ( $error_count > 0 ) {
			WP_CLI::warning( sprintf( __( 'Import completed with %d errors', 'ta-editorial-assessments' ), $error_count ) );
		} else {
			WP_CLI::success( sprintf( __( 'Successfully imported %d assessment briefs', 'ta-editorial-assessments' ), $success_count ) );
		}
	}

	/**
	 * Parse CSV file
	 *
	 * @param string $file Path to CSV file
	 * @return array Parsed data
	 */
	private function parse_csv( $file ) {
		$rows = array();
		$header = null;

		if ( ( $handle = fopen( $file, 'r' ) ) !== false ) {
			while ( ( $data = fgetcsv( $handle, 0, ',' ) ) !== false ) {
				if ( $header === null ) {
					$header = $data;
				} else {
					$row = array();
					foreach ( $header as $i => $key ) {
						$row[ $key ] = isset( $data[ $i ] ) ? $data[ $i ] : '';
					}
					$rows[] = $row;
				}
			}
			fclose( $handle );
		}

		return $rows;
	}
}

// Register WP-CLI command
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'ta-assessments', 'TA_Assessments_WPCLI_Command' );
}
