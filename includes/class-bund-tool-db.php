<?php
/**
 * Database table and helpers for Bund Quote submissions (Option A: one table).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Bund_Tool_DB {

	const TABLE_VERSION = 1;
	const TABLE_SLUG    = 'bund_quote_submissions';

	public static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_SLUG;
	}

	/**
	 * Create the submissions table if it does not exist; if it exists, run dbDelta to add any new columns (update).
	 */
	public static function create_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table = self::get_table_name();
		$saved_version = (int) get_option( 'chatoyer_bund_tool_db_version', 0 );

		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;

		if ( ! $table_exists || $saved_version < self::TABLE_VERSION ) {
			$charset_collate = $wpdb->get_charset_collate();
			$sql = "CREATE TABLE $table (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				submitted_at datetime NOT NULL,
				first_name varchar(100) NOT NULL,
				last_name varchar(100) NOT NULL,
				company varchar(255) NOT NULL,
				email varchar(255) NOT NULL,
				phone varchar(50) NOT NULL,
				state varchar(50) NOT NULL,
				delivery_location varchar(255) NOT NULL,
				project_date date DEFAULT NULL,
				is_urgent tinyint(1) NOT NULL DEFAULT 0,
				notes text DEFAULT NULL,
				configurations longtext NOT NULL,
				attachment_names text DEFAULT NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY created_at (created_at)
			) $charset_collate;";
			dbDelta( $sql );
			update_option( 'chatoyer_bund_tool_db_version', self::TABLE_VERSION );
		}
	}

	public static function insert( $data ) {
		global $wpdb;
		$table = self::get_table_name();
		$wpdb->insert(
			$table,
			array(
				'submitted_at'      => $data['submitted_at'],
				'first_name'        => $data['first_name'],
				'last_name'         => $data['last_name'],
				'company'           => $data['company'],
				'email'             => $data['email'],
				'phone'             => $data['phone'],
				'state'             => $data['state'],
				'delivery_location' => $data['delivery_location'],
				'project_date'      => $data['project_date'],
				'is_urgent'         => $data['is_urgent'],
				'notes'             => $data['notes'],
				'configurations'    => $data['configurations'],
				'attachment_names'  => $data['attachment_names'],
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
		);
		return $wpdb->insert_id;
	}

	public static function get_list( $limit = 50, $offset = 0 ) {
		global $wpdb;
		$table = self::get_table_name();
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM $table ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$limit,
				$offset
			),
			ARRAY_A
		);
	}

	public static function get_count() {
		global $wpdb;
		$table = self::get_table_name();
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" );
	}

	public static function get_by_id( $id ) {
		global $wpdb;
		$table = self::get_table_name();
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ),
			ARRAY_A
		);
		if ( $row && ! empty( $row['configurations'] ) ) {
			$row['configurations'] = json_decode( $row['configurations'], true );
		}
		if ( $row && $row['attachment_names'] !== null && $row['attachment_names'] !== '' ) {
			$decoded = json_decode( $row['attachment_names'], true );
			$row['attachment_names'] = is_array( $decoded ) ? $decoded : array();
			// Normalize legacy: array of strings -> array of {name, url} with url empty for display
			foreach ( $row['attachment_names'] as $i => $item ) {
				if ( is_string( $item ) ) {
					$row['attachment_names'][ $i ] = array( 'name' => $item, 'url' => '' );
				}
			}
		}
		return $row;
	}
}
