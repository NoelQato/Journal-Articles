<?php
/**
 * Public (front-end) side of the plugin.
 *
 * Registers the shortcodes, template loading, query filtering, view/download
 * tracking and the front-end assets. All behaviour is delegated to the shared
 * core instance.
 *
 * @package Journal_Archive_System
 */

if (! defined('ABSPATH')) {
	exit;
}

final class JAS_Public {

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

		add_action('wp_enqueue_scripts', array($core, 'enqueue_front_assets'));
		add_filter('template_include', array($core, 'load_plugin_templates'));
		add_filter('query_vars', array($core, 'register_query_vars'));
		add_action('pre_get_posts', array($core, 'filter_archive_query'));
		add_action('template_redirect', array($core, 'track_article_views'));
		add_action('template_redirect', array($core, 'handle_pdf_download'));

		add_shortcode('journal_archive', array($core, 'render_archive_shortcode'));
		add_shortcode('jas_grouped_archive', array($core, 'render_jas_grouped_archive_shortcode'));
		add_shortcode('journal', array($core, 'render_article_list_shortcode'));
		add_shortcode('journal_list', array($core, 'render_article_list_shortcode'));
		add_shortcode('journal_article_list', array($core, 'render_article_list_shortcode'));
		add_shortcode('journal_filter', array($core, 'render_filter_shortcode'));
		add_shortcode('journal_filter_horizontal', array($core, 'render_filter_horizontal_shortcode'));
		add_shortcode('journal_filter_vertical', array($core, 'render_filter_vertical_shortcode'));
	}
}
