<?php
/**
 * Admin side of the plugin.
 *
 * Registers the meta boxes, the save handler, the admin list-table columns and
 * the admin assets. All behaviour is delegated to the shared core instance so
 * the data/rendering logic lives in a single place.
 *
 * @package Journal_Archive_System
 */

if (! defined('ABSPATH')) {
	exit;
}

final class JAS_Admin {

	/**
	 * Shared core plugin instance.
	 *
	 * @var JAS_Journal_Archive_System
	 */
	private $core;

	/**
	 * Constructor.
	 *
	 * @param JAS_Journal_Archive_System $core Core plugin instance.
	 */
	public function __construct(JAS_Journal_Archive_System $core) {
		$this->core = $core;

		add_action('add_meta_boxes', array($core, 'register_meta_boxes'));
		add_action('save_post_' . JAS_Journal_Archive_System::POST_TYPE, array($core, 'save_article_meta'));
		add_action('admin_enqueue_scripts', array($core, 'enqueue_admin_assets'));
		add_filter('manage_' . JAS_Journal_Archive_System::POST_TYPE . '_posts_columns', array($core, 'admin_columns'));
		add_action('manage_' . JAS_Journal_Archive_System::POST_TYPE . '_posts_custom_column', array($core, 'render_admin_columns'), 10, 2);
	}
}
