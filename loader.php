<?php

/**
 * Plugin Name: BuddyPress xProfile Checkout Manager for WooCommerce
 * Plugin URI:  https://themekraft.com/products/wc4bp-checkout-manager/
 * Description: BuddyPress xProfile Checkout Manager for WooCommerce - Add BuddyPress xProfile Fields to the WooCommerce Checkout and remove WooCommerce Fields from the Checkout
 * Author: ThemeKraft
 * Author URI: https://themekraft.com/products/woocommerce-buddypress-integration/
 * Version: 1.3.15
 * Requires at least: 5.9
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce, wc4bp
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: woocommerce-buddypress-integration-xprofile-checkout-manager
 * Svn: woocommerce-buddypress-integration-xprofile-checkout-manager
 *
 * ****************************************************************************
 * WC requires at least: 3.0.0
 * WC tested up to: 11.1
 * WC HPOS support: yes
 * ****************************************************************************
 *
 * This script is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA
 *
 * ***************************************************************************
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

if ( ! function_exists( 'wc4bp_addon_plugin_dependencies_slug' ) ) {
	/**
	 * Let the running WooBuddy copy (free or premium) satisfy "Requires Plugins: wc4bp".
	 *
	 * @param string $slug Dependency slug.
	 *
	 * @return string
	 */
	function wc4bp_addon_plugin_dependencies_slug( $slug ) {
		if ( 'wc4bp' === $slug && defined( 'WC4BP_FOLDER' ) ) {
			return WC4BP_FOLDER;
		}

		return $slug;
	}

	add_filter( 'wp_plugin_dependencies_slug', 'wc4bp_addon_plugin_dependencies_slug' );
}

// Another copy of this add-on is already loaded (for example the wordpress.org copy and a
// second one in another folder): stop here, so only one copy runs. When this copy is the one
// being activated, deactivate the loaded copy, so activating a copy hands over to it.
if ( class_exists( 'WC4BP_xProfile', false ) ) {
	if ( ! function_exists( 'wc4bp_xprofile_deactivate_loaded_copy' ) ) {
		/**
		 * Deactivate the copy of the add-on that is loaded, while another copy is being activated.
		 *
		 * The loaded copy is found from the class it declared, so this also works when that copy
		 * is an older version without this hand-over.
		 */
		function wc4bp_xprofile_deactivate_loaded_copy() {
			$loaded_copy = new ReflectionClass( 'WC4BP_xProfile' );
			$loaded_copy = plugin_basename( $loaded_copy->getFileName() );

			// Never the copy that is being activated.
			if ( 'activate_' . $loaded_copy !== current_filter() ) {
				deactivate_plugins( $loaded_copy );
			}
		}
	}

	register_activation_hook( __FILE__, 'wc4bp_xprofile_deactivate_loaded_copy' );

	return;
}

// PHP declares the unconditional top-level functions and classes of a file before it runs it,
// so the code below is declared inside this block, where a second copy never reaches it.
if ( ! class_exists( 'WC4BP_xProfile', false ) ) {
	require_once dirname(__FILE__) . '/includes/wc4bp-xprofile-fs-integration.php';
	new wc4bp_xprofile_freemius_integration();

	class WC4BP_xProfile
	{
		/**
		 * @var string
		 */
		public $version = '1.3.15';

		/**
		 * @var bool
		 */
		public $active;

		/**
		 * Initiate the class
		 *
		 * @package wc4bp_xprofile
		 * @since 1.0
		 */
		public function __construct()
		{
			define('WC4BP_XPROFILE_VERSION', $this->version);
			require_once plugin_dir_path(__FILE__) . '/includes/wc4bp-xprofile-required.php';
			if (WC4BP_Xprofile_Required::is_wc4bp_active()) {
				if (!empty($GLOBALS['wc4bp_loader'])) {
					$wc4bp = $GLOBALS['wc4bp_loader'];
					$freemius = $wc4bp::getFreemius();
					if (!empty($freemius)) {
						if (WC4BP_Xprofile_Required::is_woocommerce_active() && WC4BP_Xprofile_Required::is_buddypress_active()) {
							add_action('init', array($this, 'includes'), 4, 1);
							add_action('init', array($this, 'load_plugin_textdomain'), 10, 1);
							$this->active = true;
						}
					}
				}
			}
		}

		public static function plugin_base_url()
		{
			return plugin_dir_url(__FILE__);
		}

		/**
		 * Load the language file
		 *
		 * @since    1.0
		 * @uses    load_plugin_textdomain()
		 */
		public function load_plugin_textdomain()
		{
			// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Kept on purpose: premium copies and builds not hosted on wordpress.org load their own translations from /languages.
			load_plugin_textdomain('woocommerce-buddypress-integration-xprofile-checkout-manager', false, dirname(plugin_basename(__FILE__)) . '/languages');
		}

		/**
		 * Include files needed by wc4bp_xprofile
		 *
		 * @package wc4bp_xprofile
		 * @since 1.0
		 */
		public function includes()
		{
			require_once plugin_dir_path(__FILE__) . '/includes/wc4bp-xprofile-checkout.php';
			if (is_admin()) {
				require_once plugin_dir_path(__FILE__) . 'admin/admin-xprofile.php';
				require_once plugin_dir_path(__FILE__) . 'admin/admin-xprofile-ajax.php';
			}
		}
	}

	// If there's not Race Condition
	// run the old entry point.
	if (!isset($GLOBALS['wc4bp_xprofile']) && isset($GLOBALS['wc4bp_loader'])) {
		$GLOBALS['wc4bp_xprofile'] = new WC4BP_xProfile();
	}

	// To avoid Race Conditon let's run
	// WC4BP_xProfile entry point after the WC4BP init action.
	add_action(
		'wc4bp_init',
		function () {
			if (!isset($GLOBALS['wc4bp_xprofile'])) {
				$GLOBALS['wc4bp_xprofile'] = new WC4BP_xProfile();
			}
		}
	);
}
