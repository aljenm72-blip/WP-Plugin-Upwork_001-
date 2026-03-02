<?php
/**
 * One-time setup: create Bund Quote page and add to Sales menu if possible.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Bund_Tool_Setup {

	const PAGE_SLUG = 'collapsible-bund-quote';
	const PAGE_TITLE = '';

	/**
	 * Create the tool page if it doesn't exist. Optionally add it to the Sales menu.
	 */
	public static function on_activation() {
		$page_id = self::ensure_page_exists();
		if ( $page_id && ! self::is_page_in_sales_menu( $page_id ) ) {
			self::add_page_to_sales_menu( $page_id );
		}
	}

	/**
	 * Get or create the Bund Quote page.
	 *
	 * @return int|false Page ID or false.
	 */
	public static function ensure_page_exists() {
		$existing = get_page_by_path( self::PAGE_SLUG, OBJECT, 'page' );
		if ( $existing ) {
			return (int) $existing->ID;
		}
		$page_id = wp_insert_post( array(
			'post_title'   => self::PAGE_TITLE,
			'post_name'   => self::PAGE_SLUG,
			'post_content' => '[collapsible_bund_tool]',
			'post_status' => 'publish',
			'post_type'   => 'page',
			'post_author' => 1,
		), true );
		return is_wp_error( $page_id ) ? false : (int) $page_id;
	}

	/**
	 * Check if the given page ID is already in any menu that has "Sales".
	 */
	protected static function is_page_in_sales_menu( $page_id ) {
		$menus = wp_get_nav_menus();
		if ( empty( $menus ) ) {
			return false;
		}
		foreach ( $menus as $menu ) {
			$items = wp_get_nav_menu_items( $menu->term_id );
			if ( ! $items ) {
				continue;
			}
			foreach ( $items as $item ) {
				if ( (string) $item->object_id === (string) $page_id ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Ensure the Bund page exists and add it under the Sales header menu item (if not already there).
	 * Call this from admin to add the link to Sales dropdown.
	 *
	 * @return array{ok: bool, message: string}
	 */
	public static function ensure_in_sales_menu() {
		$page_id = self::ensure_page_exists();
		if ( ! $page_id ) {
			return array( 'ok' => false, 'message' => __( 'Could not create or find the Bund page.', 'chatoyer-bund-tool' ) );
		}
		if ( self::is_page_in_sales_menu( $page_id ) ) {
			return array( 'ok' => true, 'message' => __( 'The Bund page is already in a Sales menu.', 'chatoyer-bund-tool' ) );
		}
		if ( self::add_page_to_sales_menu( $page_id ) ) {
			return array( 'ok' => true, 'message' => __( 'Added “Customize your Bund” under the Sales menu in the header.', 'chatoyer-bund-tool' ) );
		}
		return array( 'ok' => false, 'message' => __( 'No "Sales" menu item found. In Appearance → Menus, add a top-level item titled "Sales", assign the menu to your header, then try again.', 'chatoyer-bund-tool' ) );
	}

	/**
	 * Add the page as a sub-item under the first "Sales" menu item found.
	 *
	 * @return bool True if the page was added under a Sales item.
	 */
	protected static function add_page_to_sales_menu( $page_id ) {
		$menus = wp_get_nav_menus();
		if ( empty( $menus ) ) {
			return false;
		}
		foreach ( $menus as $menu ) {
			$items = wp_get_nav_menu_items( $menu->term_id );
			if ( ! $items ) {
				continue;
			}
			$sales_id = null;
			foreach ( $items as $item ) {
				if ( stripos( $item->title, 'Sales' ) !== false && (int) $item->menu_item_parent === 0 ) {
					$sales_id = (int) $item->ID;
					break;
				}
			}
			if ( $sales_id ) {
				wp_update_nav_menu_item( $menu->term_id, 0, array(
					'menu-item-title'     => self::PAGE_TITLE,
					'menu-item-url'       => get_permalink( $page_id ),
					'menu-item-status'   => 'publish',
					'menu-item-type'     => 'post_type',
					'menu-item-object'   => 'page',
					'menu-item-object-id' => $page_id,
					'menu-item-parent-id' => $sales_id,
				) );
				return true;
			}
		}
		return false;
	}
}
