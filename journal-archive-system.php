<?php
/**
 * Plugin Name:       Journal Archive System
 * Plugin URI:        https://example.com/journal-archive-system
 * Description:        Publish and browse academic journal articles with volumes, issues, authors, DOIs, keywords, PDF downloads, filtering and APA citations.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Noel & Deizi
 * Author URI:        https://example.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       journal-archive-system
 * Domain Path:       /languages
 *
 * @package Journal_Archive_System
 */

if (! defined('ABSPATH')) {
	exit;
}

define('JAS_VERSION', '1.0.0');
define('JAS_PLUGIN_FILE', __FILE__);
define('JAS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('JAS_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once JAS_PLUGIN_DIR . 'includes/class-jas-journal-archive-system.php';
require_once JAS_PLUGIN_DIR . 'admin/class-jas-admin.php';
require_once JAS_PLUGIN_DIR . 'public/class-jas-public.php';

/**
 * Return the shared core plugin instance.
 *
 * Used by the bundled templates and by third-party code.
 *
 * @return JAS_Journal_Archive_System
 */
function jas_journal() {
	return JAS_Journal_Archive_System::instance();
}

/**
 * Boot the plugin once all plugins are loaded.
 */
function jas_bootstrap() {
	$core = JAS_Journal_Archive_System::instance();

	new JAS_Admin($core);
	new JAS_Public($core);
}
add_action('plugins_loaded', 'jas_bootstrap');

register_activation_hook(__FILE__, array('JAS_Journal_Archive_System', 'activate'));
register_deactivation_hook(__FILE__, array('JAS_Journal_Archive_System', 'deactivate'));
