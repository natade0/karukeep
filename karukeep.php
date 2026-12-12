<?php
/**
 * Plugin Name: KaruKeep
 * Plugin URI: https://github.com/natade0/karukeep
 * Description: Optimizes responsive image delivery without recompression.
 * Version: 0.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: natade
 * Author URI: https://blog.natade.net/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: karukeep
 * Domain Path: /languages
 *
 * @package KaruKeep
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'KARUKEEP_VERSION' ) ) {
	/**
	 * プラグインのバージョン番号。
	 */
	define( 'KARUKEEP_VERSION', '0.1.0' );
}

if ( ! defined( 'KARUKEEP_PLUGIN_FILE' ) ) {
	/**
	 * メインプラグインファイルの絶対パス。
	 */
	define( 'KARUKEEP_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'KARUKEEP_PLUGIN_DIR' ) ) {
	/**
	 * プラグインディレクトリの絶対パス。
	 */
	define( 'KARUKEEP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}

require_once KARUKEEP_PLUGIN_DIR . 'includes/srcset.php';

add_filter( 'wp_calculate_image_srcset', 'karukeep_filter_image_srcset', 20, 5 );
