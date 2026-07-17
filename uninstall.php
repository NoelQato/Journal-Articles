<?php
/**
 * Uninstall handler for Journal Archive System.
 *
 * Runs only when the plugin is deleted from the WordPress admin.
 *
 * By default this file leaves your journal articles untouched, because deleting
 * published content on uninstall is rarely what site owners want. It removes
 * only the plugin's own options and transients.
 *
 * To also permanently delete every journal article, its meta and the volume
 * terms, add the following line to wp-config.php before deleting the plugin:
 *
 *     define( 'JAS_DELETE_DATA_ON_UNINSTALL', true );
 *
 * @package Journal_Archive_System
 */

// Exit if this file is called directly or outside of the uninstall routine.
if (! defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

/**
 * Always remove the plugin's own options and transients.
 */
delete_option('jas_version');
delete_transient('jas_archive_structure');

// Nothing else is removed unless the site owner explicitly opts in.
if (! defined('JAS_DELETE_DATA_ON_UNINSTALL') || true !== JAS_DELETE_DATA_ON_UNINSTALL) {
	return;
}

$jas_post_type = 'journal_article';
$jas_taxonomy  = 'journal_volume';

// Delete all journal article posts (and their post meta).
$jas_articles = get_posts(
	array(
		'post_type'      => $jas_post_type,
		'post_status'    => 'any',
		'numberposts'    => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	)
);

foreach ($jas_articles as $jas_article_id) {
	wp_delete_post($jas_article_id, true);
}

// Delete the custom volume taxonomy terms.
$jas_terms = get_terms(
	array(
		'taxonomy'   => $jas_taxonomy,
		'hide_empty' => false,
		'fields'     => 'ids',
	)
);

if (! is_wp_error($jas_terms)) {
	foreach ($jas_terms as $jas_term_id) {
		wp_delete_term($jas_term_id, $jas_taxonomy);
	}
}
