<?php
/**
 * AJAX handler for Bund Quote form submission.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Bund_Tool_Ajax {

	const ACTION = 'chatoyer_bund_submit_quote';
	const NONCE_FIELD = 'chatoyer_bund_nonce';

	protected static $allowed_states = array(
		'ACT', 'NSW', 'NT', 'QLD', 'SA', 'TAS', 'VIC', 'WA',
		'New Zealand', 'Export',
	);

	public static function register() {
		add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( __CLASS__, 'handle' ) );
	}

	public static function handle() {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::ACTION ) ) {
			wp_send_json( array( 'success' => false, 'message' => __( 'Security check failed.', 'chatoyer-bund-tool' ) ) );
		}

		$raw = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
		if ( is_string( $raw ) ) {
			$payload = json_decode( $raw, true );
		} else {
			$payload = array();
		}
		if ( ! is_array( $payload ) ) {
			wp_send_json( array( 'success' => false, 'message' => __( 'Invalid request data.', 'chatoyer-bund-tool' ) ) );
		}

		$contact = isset( $payload['contact'] ) && is_array( $payload['contact'] ) ? $payload['contact'] : array();
		$configurations = isset( $payload['configurations'] ) && is_array( $payload['configurations'] ) ? $payload['configurations'] : array();

		$first_name = isset( $contact['firstName'] ) ? sanitize_text_field( $contact['firstName'] ) : '';
		$last_name  = isset( $contact['lastName'] ) ? sanitize_text_field( $contact['lastName'] ) : '';
		$company    = isset( $contact['company'] ) ? sanitize_text_field( $contact['company'] ) : '';
		$email      = isset( $contact['email'] ) ? sanitize_email( $contact['email'] ) : '';
		$phone      = isset( $contact['phone'] ) ? sanitize_text_field( $contact['phone'] ) : '';
		$state      = isset( $contact['state'] ) ? sanitize_text_field( $contact['state'] ) : '';
		$delivery   = isset( $contact['deliveryLocation'] ) ? sanitize_text_field( $contact['deliveryLocation'] ) : '';

		if ( $first_name === '' || $last_name === '' || $company === '' || $email === '' || $phone === '' || $state === '' || $delivery === '' ) {
			wp_send_json( array( 'success' => false, 'message' => __( 'Please complete all required contact and delivery details.', 'chatoyer-bund-tool' ) ) );
		}
		if ( ! is_email( $email ) ) {
			wp_send_json( array( 'success' => false, 'message' => __( 'Please enter a valid email address.', 'chatoyer-bund-tool' ) ) );
		}
		if ( ! in_array( $state, self::$allowed_states, true ) ) {
			wp_send_json( array( 'success' => false, 'message' => __( 'Please select a valid state or region.', 'chatoyer-bund-tool' ) ) );
		}
		if ( count( $configurations ) < 1 ) {
			wp_send_json( array( 'success' => false, 'message' => __( 'Please add at least one bund configuration.', 'chatoyer-bund-tool' ) ) );
		}

		$project_date = isset( $payload['projectDate'] ) && $payload['projectDate'] !== '' ? sanitize_text_field( $payload['projectDate'] ) : null;
		if ( $project_date !== null ) {
			$time = strtotime( $project_date );
			if ( $time === false ) {
				$project_date = null;
			} else {
				$project_date = gmdate( 'Y-m-d', $time );
			}
		}

		$urgent = ! empty( $payload['urgent'] );
		$notes = isset( $payload['notes'] ) && is_string( $payload['notes'] ) ? sanitize_textarea_field( $payload['notes'] ) : null;
		if ( $notes === '' ) {
			$notes = null;
		}

		$attachment_data = self::process_uploaded_attachments();
		$attachment_names = wp_json_encode( $attachment_data );

		$submitted_at = isset( $payload['submittedAt'] ) ? sanitize_text_field( $payload['submittedAt'] ) : current_time( 'mysql' );
		$time = strtotime( $submitted_at );
		if ( $time === false ) {
			$submitted_at = current_time( 'mysql' );
		} else {
			$submitted_at = gmdate( 'Y-m-d H:i:s', $time );
		}

		$configs_sanitized = array();
		foreach ( $configurations as $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			$configs_sanitized[] = array(
				'internal'   => isset( $c['internal'] ) ? sanitize_text_field( $c['internal'] ) : '',
				'material'   => isset( $c['material'] ) ? sanitize_text_field( $c['material'] ) : '',
				'capacity'   => isset( $c['capacity'] ) ? sanitize_text_field( $c['capacity'] ) : '',
				'footprint'  => isset( $c['footprint'] ) ? sanitize_text_field( $c['footprint'] ) : '',
				'qty'        => isset( $c['qty'] ) ? absint( $c['qty'] ) : 0,
				'accessories' => isset( $c['accessories'] ) && is_array( $c['accessories'] ) ? array_map( 'sanitize_text_field', $c['accessories'] ) : array(),
			);
		}
		$configurations_json = wp_json_encode( $configs_sanitized );

		$data = array(
			'submitted_at'      => $submitted_at,
			'first_name'        => $first_name,
			'last_name'         => $last_name,
			'company'           => $company,
			'email'             => $email,
			'phone'             => $phone,
			'state'             => $state,
			'delivery_location' => $delivery,
			'project_date'      => $project_date,
			'is_urgent'         => $urgent ? 1 : 0,
			'notes'             => $notes,
			'configurations'    => $configurations_json,
			'attachment_names'  => $attachment_names,
		);

		$id = Bund_Tool_DB::insert( $data );
		if ( ! $id ) {
			wp_send_json( array( 'success' => false, 'message' => __( 'Could not save your request. Please try again.', 'chatoyer-bund-tool' ) ) );
		}

		wp_send_json( array( 'success' => true, 'id' => (int) $id ) );
	}

	/**
	 * Process uploaded files from $_FILES['attachments']. Saves to uploads dir and returns array of {name, url} for DB.
	 *
	 * @return array<int, array{name: string, url: string}>
	 */
	protected static function process_uploaded_attachments() {
		$out = array();
		if ( empty( $_FILES['attachments'] ) || ! is_array( $_FILES['attachments']['name'] ) ) {
			return $out;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$allowed_mimes = array(
			'pdf'  => 'application/pdf',
			'doc'  => 'application/msword',
			'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'xls'  => 'application/vnd.ms-excel',
			'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'gif'  => 'image/gif',
			'txt'  => 'text/plain',
		);
		$max_size = 10 * 1024 * 1024; // 10 MB per file
		foreach ( array_keys( $_FILES['attachments']['name'] ) as $i ) {
			if ( (int) $_FILES['attachments']['error'][ $i ] !== UPLOAD_ERR_OK ) {
				continue;
			}
			if ( (int) $_FILES['attachments']['size'][ $i ] > $max_size ) {
				continue;
			}
			$name = sanitize_file_name( wp_unslash( $_FILES['attachments']['name'][ $i ] ) );
			$type = isset( $_FILES['attachments']['type'][ $i ] ) ? $_FILES['attachments']['type'][ $i ] : '';
			if ( ! in_array( $type, $allowed_mimes, true ) ) {
				continue;
			}
			$file = array(
				'name'     => $name,
				'type'     => $_FILES['attachments']['type'][ $i ],
				'tmp_name' => $_FILES['attachments']['tmp_name'][ $i ],
				'error'    => $_FILES['attachments']['error'][ $i ],
				'size'     => (int) $_FILES['attachments']['size'][ $i ],
			);
			$upload = wp_handle_upload( $file, array( 'test_form' => false ), gmdate( 'Y/m' ) );
			if ( ! empty( $upload['url'] ) && empty( $upload['error'] ) ) {
				$out[] = array( 'name' => $name, 'url' => $upload['url'] );
			}
		}
		return $out;
	}
}
