<?php
/**
 * Handles plugin activation and deactivation.
 *
 * @package WCLP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCLP_Install.
 *
 * Kept independent of the rest of the plugin (no other class is required to
 * exist yet) because activation hooks can fire before `plugins_loaded` has
 * run for this plugin in the same request.
 */
class WCLP_Install {

	/**
	 * Registers the "my-rentals" My Account endpoint and flushes rewrite
	 * rules, so the endpoint works immediately without a manual permalinks
	 * resave. The slug is intentionally hardcoded here (kept in sync with
	 * WCLP_My_Account::ENDPOINT) rather than referencing that class.
	 */
	public static function activate() {
		add_rewrite_endpoint( 'my-rentals', EP_ROOT | EP_PAGES );
		flush_rewrite_rules();
	}

	/**
	 * Flushes rewrite rules on deactivation to remove the endpoint.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
