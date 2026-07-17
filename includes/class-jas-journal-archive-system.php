<?php
/**
 * Core plugin class: registers the journal article content type, taxonomy,
 * rewrite rules and provides the shared data, query and rendering helpers used
 * by the admin and public sides of the plugin.
 *
 * @package Journal_Archive_System
 */

if (! defined('ABSPATH')) {
	exit;
}

final class JAS_Journal_Archive_System {
	const POST_TYPE = 'journal_article';
	const TAXONOMY  = 'journal_volume';
	const NONCE_KEY = 'jas_journal_nonce';

	private static $instance = null;
	private $title_filter = '';

	public static function instance() {
		if (null === self::$instance) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		add_action('init', array($this, 'load_textdomain'));
		add_action('init', array($this, 'register_post_type'));
		add_action('init', array($this, 'register_taxonomy'));
		add_action('init', array($this, 'register_rewrite_rules'));
	}

	/**
	 * Load the plugin translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'journal-archive-system',
			false,
			dirname(plugin_basename(JAS_PLUGIN_FILE)) . '/languages'
		);
	}

	public static function activate() {
		self::instance()->register_post_type();
		self::instance()->register_taxonomy();
		self::instance()->register_rewrite_rules();
		flush_rewrite_rules();
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	public function register_post_type() {
		$labels = array(
			'name'               => __('Journal Articles', 'journal-archive-system'),
			'singular_name'      => __('Journal Article', 'journal-archive-system'),
			'add_new'            => __('Add New Article', 'journal-archive-system'),
			'add_new_item'       => __('Add New Journal Article', 'journal-archive-system'),
			'edit_item'          => __('Edit Journal Article', 'journal-archive-system'),
			'new_item'           => __('New Journal Article', 'journal-archive-system'),
			'view_item'          => __('View Journal Article', 'journal-archive-system'),
			'search_items'       => __('Search Journal Articles', 'journal-archive-system'),
			'not_found'          => __('No journal articles found.', 'journal-archive-system'),
			'not_found_in_trash' => __('No journal articles found in Trash.', 'journal-archive-system'),
			'menu_name'          => __('Journal Articles', 'journal-archive-system'),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'             => $labels,
				'public'             => true,
				'show_in_rest'       => true,
				'has_archive'        => true,
				'rewrite'            => array('slug' => 'journal-articles'),
				'menu_icon'          => 'dashicons-media-document',
				'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
				'taxonomies'         => array('post_tag'),
				'menu_position'      => 20,
				'capability_type'    => 'post',
				'publicly_queryable' => true,
			)
		);
	}

	public function register_taxonomy() {
		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __('Volumes', 'journal-archive-system'),
					'singular_name' => __('Volume', 'journal-archive-system'),
				),
				'public'            => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'hierarchical'      => false,
				'rewrite'           => array('slug' => 'journal-volume'),
			)
		);
	}

	public function register_rewrite_rules() {
		add_rewrite_rule(
			'^journal-articles/author/([^/]+)/?$',
			'index.php?post_type=' . self::POST_TYPE . '&journal_author=$matches[1]',
			'top'
		);
	}

	public function register_meta_boxes() {
		add_meta_box(
			'jas_article_details',
			__('Journal Article Details', 'journal-archive-system'),
			array($this, 'render_meta_box'),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	public function enqueue_admin_assets($hook) {
		global $post_type;

		if (in_array($hook, array('post.php', 'post-new.php'), true) && self::POST_TYPE === $post_type) {
			wp_enqueue_media();

			wp_enqueue_style(
				'jas-journal-admin',
				JAS_PLUGIN_URL . 'admin/css/journal-admin.css',
				array(),
				JAS_VERSION
			);

			wp_enqueue_script(
				'jas-journal-admin',
				JAS_PLUGIN_URL . 'admin/js/journal-admin.js',
				array(),
				JAS_VERSION,
				true
			);

			wp_localize_script(
				'jas-journal-admin',
				'jasAdminL10n',
				array(
					'selectPdf'       => __('Select PDF', 'journal-archive-system'),
					'usePdf'          => __('Use this PDF', 'journal-archive-system'),
					'selectImage'     => __('Select Secondary / Other Image', 'journal-archive-system'),
					'useImage'        => __('Use this image', 'journal-archive-system'),
					'noImage'         => __('No image', 'journal-archive-system'),
				)
			);
		}
	}

	public function enqueue_front_assets() {
		wp_enqueue_style(
			'jas-journal-style',
			JAS_PLUGIN_URL . 'assets/css/journal.css',
			array(),
			JAS_VERSION
		);

		wp_enqueue_script(
			'jas-journal-script',
			JAS_PLUGIN_URL . 'assets/js/journal.js',
			array(),
			JAS_VERSION,
			true
		);
	}

	public function register_query_vars($vars) {
		$vars[] = 'journal_volume';
		$vars[] = 'journal_issue';
		$vars[] = 'journal_author';

		return $vars;
	}

	public function filter_archive_query($query) {
		if (is_admin() || ! $query->is_main_query() || (! $query->is_post_type_archive(self::POST_TYPE) && ! get_query_var('journal_author'))) {
			return;
		}

		$meta_query  = array();
		$tax_query   = array();
		$volume_slug = sanitize_title((string) get_query_var('journal_volume'));
		$issue_slug  = sanitize_title((string) get_query_var('journal_issue'));
		$author_slug = sanitize_title((string) get_query_var('journal_author'));

		if ($volume_slug) {
			$tax_query[] = array(
				'taxonomy' => self::TAXONOMY,
				'field'    => 'slug',
				'terms'    => $volume_slug,
			);
		}

		if ($issue_slug) {
			$meta_query[] = array(
				'key'     => '_jas_issue_slug',
				'value'   => $issue_slug,
				'compare' => '=',
			);
		}

		if ($author_slug) {
			$author_name = $this->get_author_name_by_slug($author_slug);
			$author_like = array(
				'key'     => '_jas_author_lookup',
				'value'   => '|' . $author_slug . '|',
				'compare' => 'LIKE',
			);

			if ($author_name) {
				$meta_query[] = array(
					'relation' => 'OR',
					$author_like,
					array(
						'key'     => '_jas_authors',
						'value'   => $author_name,
						'compare' => 'LIKE',
					),
				);
			} else {
				$meta_query[] = $author_like;
			}
		}

		if (! empty($tax_query)) {
			$query->set('tax_query', $tax_query);
		}

		if (! empty($meta_query)) {
			$query->set('meta_query', $meta_query);
		}

		if ($author_slug || $volume_slug || $issue_slug) {
			$query->set('posts_per_page', 12);
		}
		$query->set('meta_key', '_jas_display_order');
		$query->set('orderby', array('meta_value_num' => 'ASC', 'date' => 'DESC'));
	}

	public function load_plugin_templates($template) {
		if (is_post_type_archive(self::POST_TYPE) || get_query_var('journal_author')) {
			$plugin_template = JAS_PLUGIN_DIR . 'templates/archive-journal_article.php';
			if (file_exists($plugin_template)) {
				return $plugin_template;
			}
		}

		if (is_singular(self::POST_TYPE)) {
			$plugin_template = JAS_PLUGIN_DIR . 'templates/single-journal_article.php';
			if (file_exists($plugin_template)) {
				return $plugin_template;
			}
		}

		return $template;
	}

	public function render_meta_box($post) {
		wp_nonce_field('jas_save_article', self::NONCE_KEY);
		$meta = $this->get_article_meta($post->ID);
		?>
		<div class="jas-admin-grid">
			<div class="jas-admin-field">
				<label for="jas_authors"><?php esc_html_e('Authors', 'journal-archive-system'); ?></label>
				<input type="text" id="jas_authors" name="jas_authors" value="<?php echo esc_attr($meta['authors']); ?>" />
				<p class="jas-help"><?php esc_html_e('Use semicolons to separate multiple authors for the most accurate author archive links.', 'journal-archive-system'); ?></p>
			</div>
			<div class="jas-admin-field">
				<label for="jas_article_type"><?php esc_html_e('Article Type Badge', 'journal-archive-system'); ?></label>
				<input type="text" id="jas_article_type" name="jas_article_type" value="<?php echo esc_attr($meta['article_type']); ?>" placeholder="Research Article" />
			</div>
			<div class="jas-admin-field jas-admin-field--full">
				<label for="jas_abstract"><?php esc_html_e('Abstract', 'journal-archive-system'); ?></label>
				<textarea id="jas_abstract" name="jas_abstract" rows="5"><?php echo esc_textarea($meta['abstract']); ?></textarea>
			</div>
			<div class="jas-admin-field">
				<label for="jas_doi"><?php esc_html_e('DOI', 'journal-archive-system'); ?></label>
				<input type="text" id="jas_doi" name="jas_doi" value="<?php echo esc_attr($meta['doi']); ?>" placeholder="10.11648/j.ijfmts.20261201.11" />
			</div>
			<div class="jas-admin-field">
				<label for="jas_issn"><?php esc_html_e('ISSN', 'journal-archive-system'); ?></label>
				<input type="text" id="jas_issn" name="jas_issn" value="<?php echo esc_attr($meta['issn']); ?>" placeholder="1234-5678" />
				<p class="jas-help"><?php esc_html_e('Use the format 1234-5678. The last character may also be X.', 'journal-archive-system'); ?></p>
			</div>
			<div class="jas-admin-field">
				<label for="jas_pages"><?php esc_html_e('Page Numbers', 'journal-archive-system'); ?></label>
				<input type="text" id="jas_pages" name="jas_pages" value="<?php echo esc_attr($meta['pages']); ?>" placeholder="1-15" />
			</div>
			<div class="jas-admin-field">
				<label for="jas_issue_label"><?php esc_html_e('Issue Label', 'journal-archive-system'); ?></label>
				<input type="text" id="jas_issue_label" name="jas_issue_label" value="<?php echo esc_attr($meta['issue_label']); ?>" placeholder="Issue 1, Mar." />
			</div>
			<div class="jas-admin-field">
				<label for="jas_issue_full"><?php esc_html_e('Issue Full Label', 'journal-archive-system'); ?></label>
				<input type="text" id="jas_issue_full" name="jas_issue_full" value="<?php echo esc_attr($meta['issue_full']); ?>" placeholder="Volume 12, Issue 1, March 2026" />
			</div>
			<div class="jas-admin-field">
				<label for="jas_volume_number"><?php esc_html_e('Volume Number', 'journal-archive-system'); ?></label>
				<input type="number" id="jas_volume_number" name="jas_volume_number" value="<?php echo esc_attr($meta['volume_number']); ?>" min="1" />
				<p class="jas-help"><?php esc_html_e('Saving a volume number will sync the matching Volume taxonomy term automatically.', 'journal-archive-system'); ?></p>
			</div>
			<div class="jas-admin-field">
				<label for="jas_issue_number"><?php esc_html_e('Issue Number', 'journal-archive-system'); ?></label>
				<input type="number" id="jas_issue_number" name="jas_issue_number" value="<?php echo esc_attr($meta['issue_number']); ?>" min="1" />
			</div>
			<div class="jas-admin-field">
				<label for="jas_pub_month"><?php esc_html_e('Publication Month', 'journal-archive-system'); ?></label>
				<input type="text" id="jas_pub_month" name="jas_pub_month" value="<?php echo esc_attr($meta['pub_month']); ?>" placeholder="March" />
			</div>
			<div class="jas-admin-field">
				<label for="jas_pub_year"><?php esc_html_e('Publication Year', 'journal-archive-system'); ?></label>
				<input type="number" id="jas_pub_year" name="jas_pub_year" value="<?php echo esc_attr($meta['pub_year']); ?>" min="1900" max="2100" />
			</div>
			<div class="jas-admin-field">
				<label for="jas_received_date"><?php esc_html_e('Received Date', 'journal-archive-system'); ?></label>
				<input type="date" id="jas_received_date" name="jas_received_date" value="<?php echo esc_attr($meta['received_date']); ?>" />
			</div>
			<div class="jas-admin-field">
				<label for="jas_accepted_date"><?php esc_html_e('Accepted Date', 'journal-archive-system'); ?></label>
				<input type="date" id="jas_accepted_date" name="jas_accepted_date" value="<?php echo esc_attr($meta['accepted_date']); ?>" />
			</div>
			<div class="jas-admin-field">
				<label for="jas_published_date"><?php esc_html_e('Published Date', 'journal-archive-system'); ?></label>
				<input type="date" id="jas_published_date" name="jas_published_date" value="<?php echo esc_attr($meta['published_date']); ?>" />
			</div>
			<div class="jas-admin-field">
				<label for="jas_display_order"><?php esc_html_e('Issue Display Order', 'journal-archive-system'); ?></label>
				<input type="number" id="jas_display_order" name="jas_display_order" value="<?php echo esc_attr($meta['display_order']); ?>" min="0" />
				<p class="jas-help"><?php esc_html_e('Lower numbers appear first inside the issue listing.', 'journal-archive-system'); ?></p>
			</div>
			<div class="jas-admin-field">
				<label for="jas_open_access"><?php esc_html_e('Open Access Label', 'journal-archive-system'); ?></label>
				<select id="jas_open_access" name="jas_open_access">
					<option value="1" <?php selected($meta['open_access'], '1'); ?>><?php esc_html_e('Yes', 'journal-archive-system'); ?></option>
					<option value="0" <?php selected($meta['open_access'], '0'); ?>><?php esc_html_e('No', 'journal-archive-system'); ?></option>
				</select>
			</div>
			<div class="jas-admin-field jas-admin-field--full">
				<label for="jas_keywords"><?php esc_html_e('Keywords', 'journal-archive-system'); ?></label>
				<input type="text" id="jas_keywords" name="jas_keywords" value="<?php echo esc_attr(implode(', ', $meta['keywords'])); ?>" placeholder="keyword one, keyword two, keyword three" />
				<p class="jas-help"><?php esc_html_e('Enter multiple keywords separated by commas.', 'journal-archive-system'); ?></p>
			</div>
			<div class="jas-admin-field jas-admin-field--full">
				<label for="jas_pdf_url"><?php esc_html_e('Article PDF', 'journal-archive-system'); ?></label>
				<div class="jas-media-row">
					<input type="url" id="jas_pdf_url" name="jas_pdf_url" value="<?php echo esc_attr($meta['pdf_url']); ?>" placeholder="https://example.com/article.pdf" />
					<button type="button" class="button jas-pdf-upload"><?php esc_html_e('Choose PDF', 'journal-archive-system'); ?></button>
				</div>
			</div>
			<div class="jas-admin-field jas-admin-field--full">
				<label for="jas_secondary_image_id"><?php esc_html_e('Secondary / Other Image', 'journal-archive-system'); ?></label>
				<div class="jas-media-row jas-image-row">
					<div class="jas-secondary-image-preview" data-jas-secondary-image-preview>
						<?php if (! empty($meta['secondary_image_url'])) : ?>
							<img src="<?php echo esc_url($meta['secondary_image_url']); ?>" alt="" />
						<?php else : ?>
							<span><?php esc_html_e('No image', 'journal-archive-system'); ?></span>
						<?php endif; ?>
					</div>
					<div>
						<input type="hidden" id="jas_secondary_image_id" name="jas_secondary_image_id" value="<?php echo esc_attr($meta['secondary_image_id']); ?>" />
						<div class="jas-secondary-image-controls">
							<button type="button" class="button jas-secondary-image-upload"><?php esc_html_e('Choose Image', 'journal-archive-system'); ?></button>
							<button type="button" class="button jas-secondary-image-remove" <?php disabled(empty($meta['secondary_image_id'])); ?>><?php esc_html_e('Remove Image', 'journal-archive-system'); ?></button>
						</div>
						<p class="jas-help"><?php esc_html_e('Use this for a QR code or small square graphic shown on the article page.', 'journal-archive-system'); ?></p>
					</div>
				</div>
			</div>
			<div class="jas-admin-field jas-admin-field--full">
				<label for="jas_references"><?php esc_html_e('References', 'journal-archive-system'); ?></label>
				<textarea id="jas_references" name="jas_references" rows="8" placeholder="<?php esc_attr_e('Enter one or more references, preserving line breaks as needed.', 'journal-archive-system'); ?>"><?php echo esc_textarea($meta['references']); ?></textarea>
			</div>
		</div>
		<?php
	}

	public function save_article_meta($post_id) {
		if (! isset($_POST[self::NONCE_KEY]) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE_KEY])), 'jas_save_article')) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (! current_user_can('edit_post', $post_id)) {
			return;
		}

		$previous_keywords = $this->get_article_keywords($post_id);

		$map = array(
			'_jas_authors'        => isset($_POST['jas_authors']) ? $this->sanitize_authors_value(wp_unslash($_POST['jas_authors'])) : '',
			'_jas_abstract'       => isset($_POST['jas_abstract']) ? sanitize_textarea_field(wp_unslash($_POST['jas_abstract'])) : '',
			'_jas_doi'            => isset($_POST['jas_doi']) ? sanitize_text_field(wp_unslash($_POST['jas_doi'])) : '',
			'_jas_issn'           => isset($_POST['jas_issn']) ? $this->sanitize_issn_value(wp_unslash($_POST['jas_issn'])) : '',
			'_jas_pages'          => isset($_POST['jas_pages']) ? sanitize_text_field(wp_unslash($_POST['jas_pages'])) : '',
			'_jas_article_type'   => isset($_POST['jas_article_type']) ? sanitize_text_field(wp_unslash($_POST['jas_article_type'])) : 'Research Article',
			'_jas_issue_label'    => isset($_POST['jas_issue_label']) ? sanitize_text_field(wp_unslash($_POST['jas_issue_label'])) : '',
			'_jas_issue_full'     => isset($_POST['jas_issue_full']) ? sanitize_text_field(wp_unslash($_POST['jas_issue_full'])) : '',
			'_jas_volume_number'  => isset($_POST['jas_volume_number']) ? absint($_POST['jas_volume_number']) : '',
			'_jas_issue_number'   => isset($_POST['jas_issue_number']) ? absint($_POST['jas_issue_number']) : '',
			'_jas_pub_month'      => isset($_POST['jas_pub_month']) ? sanitize_text_field(wp_unslash($_POST['jas_pub_month'])) : '',
			'_jas_pub_year'       => isset($_POST['jas_pub_year']) ? absint($_POST['jas_pub_year']) : '',
			'_jas_received_date'  => isset($_POST['jas_received_date']) ? $this->sanitize_date_value(wp_unslash($_POST['jas_received_date'])) : '',
			'_jas_accepted_date'  => isset($_POST['jas_accepted_date']) ? $this->sanitize_date_value(wp_unslash($_POST['jas_accepted_date'])) : '',
			'_jas_published_date' => isset($_POST['jas_published_date']) ? $this->sanitize_date_value(wp_unslash($_POST['jas_published_date'])) : '',
			'_jas_pdf_url'        => isset($_POST['jas_pdf_url']) ? esc_url_raw(wp_unslash($_POST['jas_pdf_url'])) : '',
			'_jas_secondary_image_id' => isset($_POST['jas_secondary_image_id']) ? absint($_POST['jas_secondary_image_id']) : 0,
			'_jas_open_access'    => isset($_POST['jas_open_access']) && '1' === sanitize_text_field(wp_unslash($_POST['jas_open_access'])) ? '1' : '0',
			'_jas_display_order'  => isset($_POST['jas_display_order']) ? absint($_POST['jas_display_order']) : 0,
			'_jas_references'     => isset($_POST['jas_references']) ? sanitize_textarea_field(wp_unslash($_POST['jas_references'])) : '',
			'_jas_keywords'       => isset($_POST['jas_keywords']) ? $this->parse_keywords(wp_unslash($_POST['jas_keywords'])) : array(),
		);

		if (! $map['_jas_issue_label']) {
			$map['_jas_issue_label'] = $this->build_issue_label($map['_jas_issue_number'], $map['_jas_pub_month']);
		}

		if (! $map['_jas_issue_full']) {
			$map['_jas_issue_full'] = $this->build_issue_full_label($map['_jas_volume_number'], $map['_jas_issue_number'], $map['_jas_pub_month'], $map['_jas_pub_year']);
		}

		$map['_jas_issue_slug'] = sanitize_title($map['_jas_issue_label']);
		$map['_jas_author_lookup'] = $this->build_author_lookup_value($map['_jas_authors']);
		$map['_jas_keywords_lookup'] = $this->build_keyword_lookup_value($map['_jas_keywords']);

		foreach ($map as $key => $value) {
			update_post_meta($post_id, $key, $value);
		}

		$this->sync_keyword_terms($post_id, $map['_jas_keywords'], $previous_keywords);

		if (! empty($map['_jas_volume_number'])) {
			$this->sync_volume_term($post_id, (int) $map['_jas_volume_number']);
		}
	}

	public function admin_columns($columns) {
		$columns['jas_issue']  = __('Issue', 'journal-archive-system');
		$columns['jas_pages']  = __('Pages', 'journal-archive-system');
		$columns['jas_status'] = __('Access', 'journal-archive-system');

		return $columns;
	}

	public function render_admin_columns($column, $post_id) {
		if ('jas_issue' === $column) {
			echo esc_html(get_post_meta($post_id, '_jas_issue_full', true));
		}

		if ('jas_pages' === $column) {
			echo esc_html(get_post_meta($post_id, '_jas_pages', true));
		}

		if ('jas_status' === $column) {
			echo '1' === get_post_meta($post_id, '_jas_open_access', true) ? esc_html__('Open Access', 'journal-archive-system') : esc_html__('Restricted', 'journal-archive-system');
		}
	}

	public function render_archive_shortcode($atts) {
		$atts = shortcode_atts(
			array(
				'volume' => '',
				'issue'  => '',
				'count' => 12,
			),
			$atts,
			'journal_archive'
		);

		if (! empty($atts['volume']) || ! empty($atts['issue'])) {
			return $this->render_article_list(array(
				'count'  => absint($atts['count']),
				'volume' => sanitize_title($atts['volume']),
				'issue'  => sanitize_title($atts['issue']),
			));
		}

		return $this->render_archive_browser(array(
			'count' => absint($atts['count']),
		));
	}

	public function render_jas_grouped_archive_shortcode($atts) {
		$atts = shortcode_atts(
			array(
				'open'        => 'latest',
				'show_search' => 'false',
			),
			$atts,
			'jas_grouped_archive'
		);

		$archive_tree = $this->get_archive_structure();
		$archive_id   = wp_unique_id('jas-grouped-archive-');
		$open_year    = 'none' === $atts['open'] ? '' : sanitize_text_field($atts['open']);
		$tree_keys    = array_keys($archive_tree);
		$first_year   = ! empty($tree_keys) ? (string) $tree_keys[0] : '';
		$open_year    = 'latest' === $open_year ? $first_year : $open_year;
		$show_search  = filter_var($atts['show_search'], FILTER_VALIDATE_BOOLEAN);

		ob_start();
		?>
		<section class="jas-grouped-archive" id="<?php echo esc_attr($archive_id); ?>" data-jas-grouped-archive>
			<header class="jas-grouped-archive__header">
				<p class="jas-grouped-archive__eyebrow"><?php esc_html_e('Past Issues', 'journal-archive-system'); ?></p>
				<h2><?php esc_html_e('JPASE Journal Archive', 'journal-archive-system'); ?></h2>
				<p><?php esc_html_e('Browse articles by publication year, volume, and issue.', 'journal-archive-system'); ?></p>
			</header>

			<?php if ($show_search) : ?>
				<div class="jas-grouped-archive__search">
					<?php echo $this->render_filter_form('horizontal'); ?>
				</div>
			<?php endif; ?>

			<div class="jas-grouped-year-list">
				<?php if (empty($archive_tree)) : ?>
					<div class="jas-empty-state"><?php esc_html_e('No journal articles are available in the archive yet.', 'journal-archive-system'); ?></div>
				<?php else : ?>
					<?php foreach ($archive_tree as $year_group) : ?>
						<?php
						$year       = (string) $year_group['year'];
						$is_open    = false;
						$panel_id   = $archive_id . '-panel-' . sanitize_html_class($year);
						$button_id  = $archive_id . '-button-' . sanitize_html_class($year);
						$post_count = 0;

						foreach ($year_group['volumes'] as $volume_group) {
							foreach ($volume_group['issues'] as $issue_group) {
								$post_count += count($issue_group['posts']);
							}
						}
						?>
						<section class="jas-grouped-year <?php echo $is_open ? 'is-open' : ''; ?>" data-jas-grouped-year>
							<h3 class="jas-grouped-year__heading">
								<button
									class="jas-grouped-year__toggle"
									id="<?php echo esc_attr($button_id); ?>"
									type="button"
									aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>"
									aria-controls="<?php echo esc_attr($panel_id); ?>"
									data-jas-grouped-year-toggle
								>
									<span class="jas-grouped-year__label"><?php echo esc_html($year); ?></span>
									<span class="jas-grouped-year__meta">
										<?php
										printf(
											/* translators: %d: number of articles in the year group. */
											esc_html(_n('%d article', '%d articles', $post_count, 'journal-archive-system')),
											absint($post_count)
										);
										?>
									</span>
									<span class="jas-grouped-year__chevron" aria-hidden="true"></span>
								</button>
							</h3>

							<div
								class="jas-grouped-year__panel"
								id="<?php echo esc_attr($panel_id); ?>"
								role="region"
								aria-labelledby="<?php echo esc_attr($button_id); ?>"
								<?php echo $is_open ? '' : 'hidden'; ?>
							>
								<?php echo $this->render_jas_grouped_year_issues($year_group); ?>
							</div>
						</section>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</section>
		<?php

		return ob_get_clean();
	}

	public function render_jas_grouped_year_issues($year_group) {
		ob_start();

		foreach ($year_group['volumes'] as $volume_group) {
			foreach ($volume_group['issues'] as $issue_group) {
				?>
				<section class="jas-grouped-issue">
					<header class="jas-grouped-issue__header">
						<h4><?php echo esc_html($volume_group['label'] . ' - ' . $issue_group['label']); ?></h4>
						<?php if (! empty($issue_group['month'])) : ?>
							<span><?php echo esc_html($issue_group['month']); ?></span>
						<?php endif; ?>
					</header>
					<div class="jas-grouped-article-list">
						<?php echo $this->render_jas_grouped_archive_cards($issue_group['posts']); ?>
					</div>
				</section>
				<?php
			}
		}

		return ob_get_clean();
	}

	public function render_jas_grouped_archive_cards($posts) {
		if (empty($posts)) {
			return '<div class="jas-empty-state">' . esc_html__('No journal articles were found for this issue.', 'journal-archive-system') . '</div>';
		}

		ob_start();

		foreach ($posts as $post) {
			$meta          = $this->get_article_meta($post->ID);
			$volume        = $this->get_article_volume($post->ID);
			$doi_url       = $this->get_doi_url($meta['doi']);
			$abstract_text = trim(wp_strip_all_tags($meta['abstract']));
			$abstract      = wp_trim_words($abstract_text, 46, '...');
			$has_more      = $abstract_text && $abstract !== $abstract_text;
			$issue_row     = $meta['issue_full'] ? $meta['issue_full'] : ($volume ? $volume->name : '');
			$keywords      = $this->get_article_keywords($post->ID);
			?>
			<article class="jas-grouped-card">
				<div class="jas-grouped-card__topline">
					<span class="jas-grouped-badge"><?php echo esc_html($meta['article_type'] ? $meta['article_type'] : __('Research Article', 'journal-archive-system')); ?></span>
					<?php if ('1' === $meta['open_access']) : ?>
						<span class="jas-grouped-access"><span class="jas-grouped-access__icon" aria-hidden="true"></span><?php esc_html_e('Open Access', 'journal-archive-system'); ?></span>
					<?php endif; ?>
				</div>

				<h5 class="jas-grouped-card__title">
					<a href="<?php echo esc_url(get_permalink($post)); ?>"><?php echo esc_html(get_the_title($post)); ?></a>
				</h5>

				<?php if ($meta['authors']) : ?>
					<p class="jas-grouped-card__authors"><?php echo wp_kses_post($this->render_author_links($meta['authors'])); ?></p>
				<?php endif; ?>

				<div class="jas-grouped-card__meta">
					<?php if ($issue_row) : ?><div><strong><?php esc_html_e('Issue', 'journal-archive-system'); ?>:</strong> <?php echo esc_html($issue_row); ?></div><?php endif; ?>
					<?php if ($meta['pages']) : ?><div><strong><?php esc_html_e('Pages', 'journal-archive-system'); ?>:</strong> <?php echo esc_html($meta['pages']); ?></div><?php endif; ?>
					<?php if ($meta['received_date']) : ?><div><strong><?php esc_html_e('Received', 'journal-archive-system'); ?>:</strong> <?php echo esc_html($this->format_meta_date($meta['received_date'])); ?></div><?php endif; ?>
					<?php if ($meta['accepted_date']) : ?><div><strong><?php esc_html_e('Accepted', 'journal-archive-system'); ?>:</strong> <?php echo esc_html($this->format_meta_date($meta['accepted_date'])); ?></div><?php endif; ?>
					<?php if ($meta['published_date']) : ?><div><strong><?php esc_html_e('Published', 'journal-archive-system'); ?>:</strong> <?php echo esc_html($this->format_meta_date($meta['published_date'])); ?></div><?php endif; ?>
					<?php if ($meta['doi']) : ?><div><strong><?php esc_html_e('DOI', 'journal-archive-system'); ?>:</strong> <a href="<?php echo esc_url($doi_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($meta['doi']); ?></a></div><?php endif; ?>
				</div>

				<?php if ($abstract_text) : ?>
					<div class="jas-grouped-card__abstract" data-jas-grouped-abstract>
						<strong><?php esc_html_e('Abstract', 'journal-archive-system'); ?>:</strong>
						<span data-jas-grouped-abstract-preview><?php echo esc_html($abstract); ?></span>
						<?php if ($has_more) : ?>
							<span data-jas-grouped-abstract-full hidden><?php echo esc_html($abstract_text); ?></span>
							<button class="jas-grouped-inline-button" type="button" aria-expanded="false" data-jas-grouped-abstract-toggle>
								<?php esc_html_e('Show More', 'journal-archive-system'); ?>
							</button>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if (! empty($keywords)) : ?>
					<div class="jas-grouped-card__keywords">
						<strong><?php esc_html_e('Keywords', 'journal-archive-system'); ?>:</strong>
						<span><?php echo esc_html(implode(', ', $keywords)); ?></span>
					</div>
				<?php endif; ?>

				<div class="jas-grouped-card__actions">
					<?php if ($meta['pdf_url']) : ?>
						<a class="jas-grouped-action jas-grouped-action--download" href="<?php echo esc_url($this->get_download_url($post->ID)); ?>">
							<span aria-hidden="true">PDF</span>
							<?php esc_html_e('Download PDF', 'journal-archive-system'); ?>
						</a>
					<?php endif; ?>
					<a class="jas-grouped-action jas-grouped-action--view" href="<?php echo esc_url(get_permalink($post)); ?>">
						<?php esc_html_e('View Online', 'journal-archive-system'); ?>
					</a>
				</div>
			</article>
			<?php
		}

		return ob_get_clean();
	}

	public function render_filter_shortcode($atts) {
		$atts = shortcode_atts(
			array(
				'count' => 12,
			),
			$atts,
			'journal_filter'
		);

		ob_start();
		echo $this->render_filter_form('horizontal');
		echo $this->render_article_list(array('count' => absint($atts['count'])));
		return ob_get_clean();
	}

	public function render_filter_horizontal_shortcode($atts) {
		return $this->render_filter_form('horizontal');
	}

	public function render_filter_vertical_shortcode($atts) {
		return $this->render_filter_form('vertical');
	}

	public function render_article_list_shortcode($atts) {
		$atts = shortcode_atts(
			array(
				'count' => 12,
			),
			$atts,
			'journal_article_list'
		);

		return $this->render_article_list(array('count' => absint($atts['count'])));
	}

	public function render_filter_form($layout = 'horizontal') {
		$filters   = $this->get_request_filters();
		$form_id   = 'jas-filter-' . uniqid();
		$base_url  = $this->get_filter_reset_url();
		$layout    = 'vertical' === $layout ? 'vertical' : 'horizontal';

		ob_start();
		?>
		<div class="jas-filter-wrap jas-filter-wrap--<?php echo esc_attr($layout); ?>">
			<form class="jas-filter-form jas-filter-form--<?php echo esc_attr($layout); ?>" method="get" action="<?php echo esc_url($base_url); ?>">
				<div class="jas-filter-grid">
					<div class="jas-filter-field">
						<label for="<?php echo esc_attr($form_id . '-title'); ?>"><?php esc_html_e('Title', 'journal-archive-system'); ?></label>
						<input type="text" id="<?php echo esc_attr($form_id . '-title'); ?>" name="jas_filter_title" value="<?php echo esc_attr($filters['title']); ?>" />
					</div>
					<div class="jas-filter-field">
						<label for="<?php echo esc_attr($form_id . '-author'); ?>"><?php esc_html_e('Author', 'journal-archive-system'); ?></label>
						<input type="text" id="<?php echo esc_attr($form_id . '-author'); ?>" name="jas_filter_author" value="<?php echo esc_attr($filters['author']); ?>" />
					</div>
					<div class="jas-filter-field">
						<label for="<?php echo esc_attr($form_id . '-doi'); ?>"><?php esc_html_e('DOI', 'journal-archive-system'); ?></label>
						<input type="text" id="<?php echo esc_attr($form_id . '-doi'); ?>" name="jas_filter_doi" value="<?php echo esc_attr($filters['doi']); ?>" />
					</div>
					<div class="jas-filter-field">
						<label for="<?php echo esc_attr($form_id . '-published'); ?>"><?php esc_html_e('Published Date', 'journal-archive-system'); ?></label>
						<input type="date" id="<?php echo esc_attr($form_id . '-published'); ?>" name="jas_filter_published" value="<?php echo esc_attr($filters['published']); ?>" />
					</div>
					<div class="jas-filter-field">
						<label for="<?php echo esc_attr($form_id . '-keyword'); ?>"><?php esc_html_e('Keywords', 'journal-archive-system'); ?></label>
						<input type="text" id="<?php echo esc_attr($form_id . '-keyword'); ?>" name="jas_filter_keyword" value="<?php echo esc_attr($filters['keyword']); ?>" list="<?php echo esc_attr($form_id . '-keyword-list'); ?>" placeholder="<?php esc_attr_e('keyword one, keyword two', 'journal-archive-system'); ?>" />
						<datalist id="<?php echo esc_attr($form_id . '-keyword-list'); ?>">
							<?php foreach ($this->get_all_keywords() as $keyword_option) : ?>
								<option value="<?php echo esc_attr($keyword_option); ?>"></option>
							<?php endforeach; ?>
						</datalist>
					</div>
					<div class="jas-filter-field">
						<label for="<?php echo esc_attr($form_id . '-volume'); ?>"><?php esc_html_e('Volume Number', 'journal-archive-system'); ?></label>
						<select id="<?php echo esc_attr($form_id . '-volume'); ?>" name="jas_filter_volume">
							<option value=""><?php esc_html_e('All volumes', 'journal-archive-system'); ?></option>
							<?php foreach ($this->get_volume_filter_options() as $volume_option) : ?>
								<option value="<?php echo esc_attr($volume_option['slug']); ?>" <?php selected($filters['volume'], $volume_option['slug']); ?>><?php echo esc_html($volume_option['label']); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="jas-filter-field">
						<label for="<?php echo esc_attr($form_id . '-issue'); ?>"><?php esc_html_e('Issue Number', 'journal-archive-system'); ?></label>
						<select id="<?php echo esc_attr($form_id . '-issue'); ?>" name="jas_filter_issue">
							<option value=""><?php esc_html_e('All issues', 'journal-archive-system'); ?></option>
							<?php foreach ($this->get_issue_filter_options() as $issue_option) : ?>
								<option value="<?php echo esc_attr($issue_option['slug']); ?>" <?php selected($filters['issue'], $issue_option['slug']); ?>><?php echo esc_html($issue_option['label']); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
				<div class="jas-filter-actions">
					<button type="submit" class="jas-filter-button jas-filter-button--primary"><?php esc_html_e('Filter Articles', 'journal-archive-system'); ?></button>
					<a class="jas-filter-button jas-filter-button--secondary" href="<?php echo esc_url($base_url); ?>"><?php esc_html_e('Reset', 'journal-archive-system'); ?></a>
				</div>
			</form>
		</div>
		<?php

		return ob_get_clean();
	}

	public function render_article_list($atts = array()) {
		$filters = $this->get_request_filters();
		$args    = $this->build_filtered_query_args($atts, $filters);
		$query   = $this->run_filtered_query($args, $filters);

		ob_start();
		?>
		<div class="jas-shortcode-wrap jas-list--classic">
			<div class="jas-filter-results">
				<?php echo $this->render_archive_cards($query->posts); ?>
			</div>
		</div>
		<?php
		wp_reset_postdata();

		return ob_get_clean();
	}

	public function get_request_filters() {
		return array(
			'title'     => $this->get_request_value(array('jas_filter_title', 'jas_title')),
			'author'    => $this->get_request_value(array('jas_filter_author', 'jas_author')),
			'doi'       => $this->get_request_value(array('jas_filter_doi', 'jas_doi')),
			'published' => $this->get_request_value(array('jas_filter_published', 'jas_published')),
			'keyword'   => $this->normalize_keywords_input($this->get_request_value(array('jas_filter_keyword', 'jas_keyword'))),
			'volume'    => sanitize_title($this->get_request_value(array('jas_filter_volume', 'jas_volume'))),
			'issue'     => sanitize_title($this->get_request_value(array('jas_filter_issue', 'jas_issue'))),
		);
	}

	public function build_filtered_query_args($atts, $filters = array()) {
		$args = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => isset($atts['count']) ? absint($atts['count']) : 12,
			'meta_key'       => '_jas_display_order',
			'orderby'        => array('meta_value_num' => 'ASC', 'date' => 'DESC'),
		);

		$meta_query = array();
		$tax_query  = array();

		if (! empty($atts['volume'])) {
			$tax_query[] = array(
				'taxonomy' => self::TAXONOMY,
				'field'    => 'slug',
				'terms'    => sanitize_title($atts['volume']),
			);
		}

		if (! empty($filters['volume'])) {
			$tax_query[] = array(
				'taxonomy' => self::TAXONOMY,
				'field'    => 'slug',
				'terms'    => sanitize_title($filters['volume']),
			);
		}

		if (! empty($atts['issue'])) {
			$meta_query[] = array(
				'key'     => '_jas_issue_slug',
				'value'   => sanitize_title($atts['issue']),
				'compare' => '=',
			);
		}

		if (! empty($filters['issue'])) {
			$meta_query[] = array(
				'key'     => '_jas_issue_slug',
				'value'   => sanitize_title($filters['issue']),
				'compare' => '=',
			);
		}

		if (! empty($filters['author'])) {
			$meta_query[] = array(
				'key'     => '_jas_authors',
				'value'   => $filters['author'],
				'compare' => 'LIKE',
			);
		}

		if (! empty($filters['doi'])) {
			$meta_query[] = array(
				'key'     => '_jas_doi',
				'value'   => $filters['doi'],
				'compare' => 'LIKE',
			);
		}

		if (! empty($filters['published'])) {
			$meta_query[] = array(
				'key'     => '_jas_published_date',
				'value'   => $filters['published'],
				'compare' => '=',
			);
		}

		if (! empty($filters['keyword'])) {
			$keyword_terms = $this->parse_keywords($filters['keyword']);

			if (! empty($keyword_terms)) {
				$tax_query[] = array(
					'taxonomy' => 'post_tag',
					'field'    => 'slug',
					'terms'    => array_map('sanitize_title', $keyword_terms),
					'operator' => count($keyword_terms) > 1 ? 'AND' : 'IN',
				);
			} else {
				$args['post__in'] = array(0);
			}
		}

		if (! empty($meta_query)) {
			$args['meta_query'] = $meta_query;
		}

		if (! empty($tax_query)) {
			$args['tax_query'] = count($tax_query) > 1 ? array_merge(array('relation' => 'AND'), $tax_query) : $tax_query;
		}

		return $args;
	}

	public function run_filtered_query($args, $filters = array()) {
		$this->title_filter = ! empty($filters['title']) ? $filters['title'] : '';

		if ($this->title_filter) {
			add_filter('posts_where', array($this, 'filter_posts_by_title'), 10, 2);
		}

		$query = new WP_Query($args);

		if ($this->title_filter) {
			remove_filter('posts_where', array($this, 'filter_posts_by_title'), 10);
			$this->title_filter = '';
		}

		return $query;
	}

	public function filter_posts_by_title($where, $query) {
		global $wpdb;

		if (! $this->title_filter || self::POST_TYPE !== $query->get('post_type')) {
			return $where;
		}

		$like = '%' . $wpdb->esc_like($this->title_filter) . '%';
		$where .= $wpdb->prepare(" AND {$wpdb->posts}.post_title LIKE %s", $like);

		return $where;
	}

	public function track_article_views() {
		if (! is_singular(self::POST_TYPE)) {
			return;
		}

		$post_id = get_queried_object_id();
		if (! $post_id) {
			return;
		}

		$key     = 'jas_viewed_' . $post_id;
		$viewed  = isset($_COOKIE[$key]) ? '1' : '0';
		$current = (int) get_post_meta($post_id, '_jas_view_count', true);

		if ('1' !== $viewed) {
			update_post_meta($post_id, '_jas_view_count', $current + 1);
			setcookie($key, '1', time() + DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true);
		}
	}

	public function handle_pdf_download() {
		if (! isset($_GET['jas_download'])) {
			return;
		}

		$post_id = absint($_GET['jas_download']);
		if (! $post_id || self::POST_TYPE !== get_post_type($post_id)) {
			return;
		}

		check_admin_referer('jas_download_pdf_' . $post_id);

		$pdf_url = get_post_meta($post_id, '_jas_pdf_url', true);
		if (! $pdf_url) {
			wp_safe_redirect(get_permalink($post_id));
			exit;
		}

		$count = (int) get_post_meta($post_id, '_jas_download_count', true);
		update_post_meta($post_id, '_jas_download_count', $count + 1);

		wp_safe_redirect($pdf_url);
		exit;
	}

	public function get_article_meta($post_id) {
		return array(
			'authors'        => (string) get_post_meta($post_id, '_jas_authors', true),
			'abstract'       => (string) get_post_meta($post_id, '_jas_abstract', true),
			'doi'            => (string) get_post_meta($post_id, '_jas_doi', true),
			'issn'           => (string) get_post_meta($post_id, '_jas_issn', true),
			'pages'          => (string) get_post_meta($post_id, '_jas_pages', true),
			'article_type'   => (string) get_post_meta($post_id, '_jas_article_type', true),
			'issue_label'    => (string) get_post_meta($post_id, '_jas_issue_label', true),
			'issue_full'     => (string) get_post_meta($post_id, '_jas_issue_full', true),
			'volume_number'  => (string) get_post_meta($post_id, '_jas_volume_number', true),
			'issue_number'   => (string) get_post_meta($post_id, '_jas_issue_number', true),
			'pub_month'      => (string) get_post_meta($post_id, '_jas_pub_month', true),
			'pub_year'       => (string) get_post_meta($post_id, '_jas_pub_year', true),
			'received_date'  => (string) get_post_meta($post_id, '_jas_received_date', true),
			'accepted_date'  => (string) get_post_meta($post_id, '_jas_accepted_date', true),
			'published_date' => (string) get_post_meta($post_id, '_jas_published_date', true),
			'pdf_url'        => (string) get_post_meta($post_id, '_jas_pdf_url', true),
			'secondary_image_id' => (int) get_post_meta($post_id, '_jas_secondary_image_id', true),
			'secondary_image_url' => wp_get_attachment_image_url((int) get_post_meta($post_id, '_jas_secondary_image_id', true), 'full'),
			'open_access'    => (string) get_post_meta($post_id, '_jas_open_access', true),
			'display_order'  => (string) get_post_meta($post_id, '_jas_display_order', true),
			'references'     => (string) get_post_meta($post_id, '_jas_references', true),
			'keywords'       => $this->get_article_keywords($post_id),
			'view_count'     => (int) get_post_meta($post_id, '_jas_view_count', true),
			'download_count' => (int) get_post_meta($post_id, '_jas_download_count', true),
			'issue_slug'     => (string) get_post_meta($post_id, '_jas_issue_slug', true),
		);
	}

	public function get_article_volume($post_id) {
		$terms = wp_get_post_terms($post_id, self::TAXONOMY);
		return ! empty($terms) && ! is_wp_error($terms) ? $terms[0] : null;
	}

	public function format_meta_date($date_string) {
		if (! $date_string) {
			return '';
		}

		$timestamp = strtotime($date_string);
		return $timestamp ? wp_date('j F Y', $timestamp) : $date_string;
	}

	public function get_doi_url($doi) {
		if (! $doi) {
			return '';
		}

		$doi = trim(str_replace(array('https://doi.org/', 'http://doi.org/'), '', $doi));
		return 'https://doi.org/' . ltrim($doi, '/');
	}

	public function get_issue_archive_url($volume_slug, $issue_slug) {
		return add_query_arg(
			array(
				'journal_volume' => sanitize_title($volume_slug),
				'journal_issue'  => sanitize_title($issue_slug),
			),
			get_post_type_archive_link(self::POST_TYPE)
		);
	}

	public function get_shortcode_archive_url($volume_slug, $issue_slug) {
		return add_query_arg(
			array(
				'jas_archive_volume' => sanitize_title($volume_slug),
				'jas_archive_issue'  => sanitize_title($issue_slug),
			),
			$this->get_filter_reset_url()
		);
	}

	public function get_author_archive_url($author_name) {
		$author_slug = sanitize_title($author_name);
		$archive_url = get_post_type_archive_link(self::POST_TYPE);

		if ($archive_url) {
			return user_trailingslashit(trailingslashit($archive_url) . 'author/' . $author_slug);
		}

		return add_query_arg('journal_author', $author_slug, home_url('/'));
	}

	public function get_download_url($post_id) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'jas_download' => $post_id,
				),
				home_url('/')
			),
			'jas_download_pdf_' . $post_id
		);
	}

	public function get_request_value($keys) {
		foreach ((array) $keys as $key) {
			if (isset($_GET[$key])) {
				return sanitize_text_field(wp_unslash($_GET[$key]));
			}
		}

		return '';
	}

	public function get_filter_reset_url() {
		$remove_args = array(
			'jas_filter_title',
			'jas_filter_author',
			'jas_filter_doi',
			'jas_filter_published',
			'jas_filter_keyword',
			'jas_filter_volume',
			'jas_filter_issue',
			'jas_title',
			'jas_author',
			'jas_doi',
			'jas_published',
			'jas_keyword',
			'jas_volume',
			'jas_issue',
		);

		return remove_query_arg($remove_args);
	}

	public function get_archive_sidebar_data() {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$grouped = array();

		foreach ($posts as $post) {
			$meta   = $this->get_article_meta($post->ID);
			$volume = $this->get_article_volume($post->ID);

			if (! $volume) {
				continue;
			}

			if (! isset($grouped[$volume->slug])) {
				$grouped[$volume->slug] = array(
					'term'   => $volume,
					'year'   => (int) $meta['pub_year'],
					'volume' => (int) $meta['volume_number'],
					'issues' => array(),
				);
			}

			$issue_slug = $meta['issue_slug'] ? $meta['issue_slug'] : sanitize_title($meta['issue_label']);
			if (! $issue_slug) {
				continue;
			}

			$grouped[$volume->slug]['issues'][$issue_slug] = array(
				'label'  => $meta['issue_label'],
				'full'   => $meta['issue_full'],
				'slug'   => $issue_slug,
				'number' => (int) $meta['issue_number'],
				'month'  => $meta['pub_month'],
				'year'   => (int) $meta['pub_year'],
				'volume' => $volume->slug,
			);
		}

		uasort(
			$grouped,
			static function ($a, $b) {
				if ($a['year'] === $b['year']) {
					return $b['volume'] <=> $a['volume'];
				}

				return $b['year'] <=> $a['year'];
			}
		);

		foreach ($grouped as &$volume_group) {
			uasort(
				$volume_group['issues'],
				static function ($a, $b) {
					return $a['number'] <=> $b['number'];
				}
			);
		}

		return $grouped;
	}

	public function get_current_archive_heading() {
		$author_slug = sanitize_title((string) get_query_var('journal_author'));
		$volume_slug = sanitize_title((string) get_query_var('journal_volume'));
		$issue_slug  = sanitize_title((string) get_query_var('journal_issue'));
		$archive_map = $this->get_archive_sidebar_data();

		if ($author_slug) {
			$author_name = $this->get_author_name_by_slug($author_slug);
			if ($author_name) {
				/* translators: %s: author name. */
				return sprintf(__('Articles by author %s', 'journal-archive-system'), $author_name);
			}

			return __('Articles by author', 'journal-archive-system');
		}

		if ($volume_slug && isset($archive_map[$volume_slug])) {
			$volume_group = $archive_map[$volume_slug];
			if ($issue_slug && isset($volume_group['issues'][$issue_slug])) {
				$issue = $volume_group['issues'][$issue_slug];
				return sprintf(
					/* translators: 1: volume number, 2: issue number, 3: publication month, 4: publication year. */
					__('Volume %1$s, Issue %2$s, %3$s %4$s', 'journal-archive-system'),
					$volume_group['volume'],
					$issue['number'],
					$issue['month'],
					$issue['year']
				);
			}

			return $volume_group['term']->name;
		}

		return __('Journal Archive', 'journal-archive-system');
	}

	public function get_submit_article_url() {
		return apply_filters('jas_submit_article_url', home_url('/submit-article/'));
	}

	public function get_article_keywords($post_id) {
		$stored_keywords = $this->get_stored_keywords($post_id);
		if (! empty($stored_keywords)) {
			return $stored_keywords;
		}

		$tags = get_the_terms($post_id, 'post_tag');
		if (empty($tags) || is_wp_error($tags)) {
			return array();
		}

		return wp_list_pluck($tags, 'name');
	}

	public function get_single_article_assets($post_id) {
		$content = apply_filters('the_content', get_post_field('post_content', $post_id));

		if (! class_exists('DOMDocument')) {
			return array(
				'content'  => $content,
				'sections' => array(),
				'figures'  => array(),
				'tables'   => array(),
			);
		}

		libxml_use_internal_errors(true);
		$dom = new DOMDocument();
		$dom->loadHTML('<?xml encoding="utf-8" ?><div id="jas-content-root">' . $content . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
		libxml_clear_errors();

		$xpath    = new DOMXPath($dom);
		$sections = array();
		$figures  = array();
		$tables   = array();
		$index    = 0;

		foreach ($xpath->query('//*[@id="jas-content-root"]//*[self::h2 or self::h3]') as $heading) {
			$index++;
			$label = trim(wp_strip_all_tags($heading->textContent));
			$id    = $heading->getAttribute('id');
			if (! $id) {
				$id = 'jas-section-' . $index . '-' . sanitize_title($label);
				$heading->setAttribute('id', $id);
			}
			$sections[] = array(
				'id'    => $id,
				'label' => $label,
			);
		}

		$figure_number = 0;
		foreach ($xpath->query('//*[@id="jas-content-root"]//img') as $image) {
			$figure_number++;
			$caption = trim($image->getAttribute('alt'));
			$figures[] = array(
				/* translators: %d: figure number. */
				'label'   => $caption ? $caption : sprintf(__('Figure %d', 'journal-archive-system'), $figure_number),
				'src'     => $image->getAttribute('src'),
				'caption' => $caption,
			);
		}

		$table_number = 0;
		foreach ($xpath->query('//*[@id="jas-content-root"]//table') as $table) {
			$table_number++;
			$caption_node = $table->getElementsByTagName('caption')->item(0);
			$label = $caption_node ? trim(wp_strip_all_tags($caption_node->textContent)) : 'Table ' . $table_number;
			$tables[] = array(
				'label' => $label,
			);
		}

		$root         = $dom->getElementById('jas-content-root');
		$parsed_html  = '';
		if ($root) {
			foreach ($root->childNodes as $child) {
				$parsed_html .= $dom->saveHTML($child);
			}
		}

		return array(
			'content'  => $parsed_html ? $parsed_html : $content,
			'sections' => $sections,
			'figures'  => $figures,
			'tables'   => $tables,
		);
	}

	public function get_archive_structure() {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'meta_key'       => '_jas_display_order',
				'orderby'        => array('meta_value_num' => 'ASC', 'date' => 'DESC'),
			)
		);

		$grouped = array();

		foreach ($posts as $post) {
			$meta         = $this->get_article_meta($post->ID);
			$volume       = $this->get_article_volume($post->ID);
			$year         = $this->get_article_year($post->ID, $meta);
			$volume_slug  = $volume ? $volume->slug : 'volume-' . ($meta['volume_number'] ? $meta['volume_number'] : '0');
			/* translators: %s: volume number. */
			$volume_label = $volume ? $volume->name : sprintf(__('Volume %s', 'journal-archive-system'), $meta['volume_number'] ? $meta['volume_number'] : __('Unknown', 'journal-archive-system'));
			$volume_no    = $this->get_article_volume_number($post->ID, $meta, $volume);
			$issue_slug   = $meta['issue_slug'] ? $meta['issue_slug'] : sanitize_title($this->get_issue_display_label($meta));

			if (! isset($grouped[$year])) {
				$grouped[$year] = array(
					'year'    => $year,
					'volumes' => array(),
				);
			}

			if (! isset($grouped[$year]['volumes'][$volume_slug])) {
				$grouped[$year]['volumes'][$volume_slug] = array(
					'slug'        => $volume_slug,
					'label'       => $volume_label,
					'number'      => $volume_no,
					'issue_count' => 0,
					'issues'      => array(),
				);
			}

			if (! isset($grouped[$year]['volumes'][$volume_slug]['issues'][$issue_slug])) {
				$grouped[$year]['volumes'][$volume_slug]['issues'][$issue_slug] = array(
					'slug'   => $issue_slug,
					'label'  => $this->get_issue_display_label($meta),
					'number' => (int) $meta['issue_number'],
					'month'  => $meta['pub_month'],
					'posts'  => array(),
				);
				$grouped[$year]['volumes'][$volume_slug]['issue_count']++;
			}

			$grouped[$year]['volumes'][$volume_slug]['issues'][$issue_slug]['posts'][] = $post;
		}

		krsort($grouped, SORT_NUMERIC);

		foreach ($grouped as &$year_group) {
			uasort(
				$year_group['volumes'],
				static function ($a, $b) {
					return $b['number'] <=> $a['number'];
				}
			);

			foreach ($year_group['volumes'] as &$volume_group) {
				uasort(
					$volume_group['issues'],
					static function ($a, $b) {
						if ($a['number'] === $b['number']) {
							return strcasecmp($a['label'], $b['label']);
						}

						return $a['number'] <=> $b['number'];
					}
				);
			}
			unset($volume_group);
		}
		unset($year_group);

		return $grouped;
	}

	public function get_selected_archive_issue_data($archive_tree, $args = array()) {
		$args = wp_parse_args(
			$args,
			array(
				'volume_slug' => '',
				'issue_slug'  => '',
			)
		);

		$selected = null;

		foreach ($archive_tree as $year_group) {
			foreach ($year_group['volumes'] as $volume_group) {
				foreach ($volume_group['issues'] as $issue_group) {
					if (! $selected) {
						$selected = array(
							'year'   => $year_group['year'],
							'volume' => $volume_group,
							'issue'  => $issue_group,
						);
					}

					if ($args['volume_slug'] && $args['issue_slug'] && $volume_group['slug'] === $args['volume_slug'] && $issue_group['slug'] === $args['issue_slug']) {
						return array(
							'year'   => $year_group['year'],
							'volume' => $volume_group,
							'issue'  => $issue_group,
						);
					}
				}
			}
		}

		return $selected;
	}

	public function render_archive_browser($args = array()) {
		$archive_tree   = $this->get_archive_structure();
		$current_volume = sanitize_title($this->get_request_value('jas_archive_volume'));
		$current_issue  = sanitize_title($this->get_request_value('jas_archive_issue'));
		$selected_data  = $this->get_selected_archive_issue_data(
			$archive_tree,
			array(
				'volume_slug' => $current_volume,
				'issue_slug'  => $current_issue,
			)
		);

		ob_start();
		?>
		<div class="jas-layout jas-layout--archive-browser">
			<aside class="jas-sidebar">
				<div class="jas-sidebar__card">
					<div class="jas-sidebar__heading"><?php esc_html_e('Archive', 'journal-archive-system'); ?></div>
					<div class="jas-sidebar__body">
						<?php if (empty($archive_tree)) : ?>
							<div class="jas-empty-state"><?php esc_html_e('No journal articles are available in the archive yet.', 'journal-archive-system'); ?></div>
						<?php else : ?>
							<?php foreach ($archive_tree as $year_group) : ?>
								<section class="jas-archive-year-nav">
									<h2 class="jas-archive-year-nav__title"><?php echo esc_html((string) $year_group['year']); ?></h2>
									<?php foreach ($year_group['volumes'] as $volume_group) : ?>
										<?php
										$is_open = $selected_data && $selected_data['volume']['slug'] === $volume_group['slug'];
										?>
										<section class="jas-volume <?php echo $is_open ? 'is-open' : ''; ?>" data-journal-volume>
											<button class="jas-volume__toggle" type="button" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>">
												<span><?php echo esc_html($volume_group['label']); ?></span>
												<span class="jas-volume__caret" aria-hidden="true">v</span>
											</button>
											<div class="jas-volume__issues">
												<?php foreach ($volume_group['issues'] as $issue_group) : ?>
													<?php $is_current_issue = $selected_data && $selected_data['volume']['slug'] === $volume_group['slug'] && $selected_data['issue']['slug'] === $issue_group['slug']; ?>
													<a class="jas-issue-link <?php echo $is_current_issue ? 'is-active' : ''; ?>" href="<?php echo esc_url($this->get_shortcode_archive_url($volume_group['slug'], $issue_group['slug'])); ?>">
														<?php echo esc_html($issue_group['label']); ?>
													</a>
												<?php endforeach; ?>
											</div>
										</section>
									<?php endforeach; ?>
								</section>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>
			</aside>

			<section class="jas-content">
				<header class="jas-content__header">
					<h1>
						<?php
						if ($selected_data) {
							echo esc_html($selected_data['volume']['label'] . ' - ' . $selected_data['issue']['label']);
						} else {
							esc_html_e('Journal Archive', 'journal-archive-system');
						}
						?>
					</h1>
				</header>

				<div class="jas-content__cards jas-list--classic">
					<?php
					if ($selected_data) {
						echo $this->render_archive_cards($selected_data['issue']['posts']);
					} else {
						echo '<div class="jas-empty-state">' . esc_html__('No journal articles are available in the archive yet.', 'journal-archive-system') . '</div>';
					}
					?>
				</div>
			</section>
		</div>
		<?php

		return ob_get_clean();
	}

	public function render_archive_cards($posts) {
		if (empty($posts)) {
			return '<div class="jas-empty-state">' . esc_html__('No journal articles were found for this issue.', 'journal-archive-system') . '</div>';
		}

		ob_start();

		foreach ($posts as $post) {
			$meta      = $this->get_article_meta($post->ID);
			$volume    = $this->get_article_volume($post->ID);
			$doi_url   = $this->get_doi_url($meta['doi']);
			$abstract  = wp_trim_words($meta['abstract'], 42, '...');
			$issue_row = $meta['issue_full'] ? $meta['issue_full'] : ($volume ? $volume->name : '');
			$keywords  = $this->get_article_keywords($post->ID);
			?>
			<article class="jas-card">
				<div class="jas-card__topline">
					<span class="jas-badge"><?php echo esc_html($meta['article_type'] ? $meta['article_type'] : __('Research Article', 'journal-archive-system')); ?></span>
					<?php if ('1' === $meta['open_access']) : ?>
						<span class="jas-access"><span class="jas-access__icon" aria-hidden="true"></span><?php esc_html_e('Open Access', 'journal-archive-system'); ?></span>
					<?php endif; ?>
				</div>
				<h2 class="jas-card__title">
					<a href="<?php echo esc_url(get_permalink($post)); ?>"><?php echo esc_html(get_the_title($post)); ?></a>
				</h2>
				<?php if ($meta['authors']) : ?>
					<p class="jas-card__authors"><?php echo wp_kses_post($this->render_author_links($meta['authors'])); ?></p>
				<?php endif; ?>
				<div class="jas-card__meta">
					<div class="jas-card__meta-item"><span class="jas-card__meta-label"><?php esc_html_e('Issue', 'journal-archive-system'); ?>:</span> <span><?php echo esc_html($issue_row); ?></span></div>
					<?php if ($meta['pages']) : ?><div class="jas-card__meta-item"><span class="jas-card__meta-label"><?php esc_html_e('Pages', 'journal-archive-system'); ?>:</span> <span><?php echo esc_html($meta['pages']); ?></span></div><?php endif; ?>
					<?php if ($meta['issn']) : ?><div class="jas-card__meta-item"><span class="jas-card__meta-label"><?php esc_html_e('ISSN', 'journal-archive-system'); ?>:</span> <span><?php echo esc_html($meta['issn']); ?></span></div><?php endif; ?>
					<?php if ($meta['received_date']) : ?><div class="jas-card__meta-item"><span class="jas-card__meta-label"><?php esc_html_e('Received', 'journal-archive-system'); ?>:</span> <span><?php echo esc_html($this->format_meta_date($meta['received_date'])); ?></span></div><?php endif; ?>
					<?php if ($meta['accepted_date']) : ?><div class="jas-card__meta-item"><span class="jas-card__meta-label"><?php esc_html_e('Accepted', 'journal-archive-system'); ?>:</span> <span><?php echo esc_html($this->format_meta_date($meta['accepted_date'])); ?></span></div><?php endif; ?>
					<?php if ($meta['published_date']) : ?><div class="jas-card__meta-item"><span class="jas-card__meta-label"><?php esc_html_e('Published', 'journal-archive-system'); ?>:</span> <span><?php echo esc_html($this->format_meta_date($meta['published_date'])); ?></span></div><?php endif; ?>
					<?php if ($meta['doi']) : ?><div class="jas-card__meta-item"><span class="jas-card__meta-label"><?php esc_html_e('DOI', 'journal-archive-system'); ?>:</span> <span><a href="<?php echo esc_url($doi_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($meta['doi']); ?></a></span></div><?php endif; ?>
					<div class="jas-card__meta-item"><span class="jas-card__meta-label"><?php esc_html_e('Downloads', 'journal-archive-system'); ?>:</span> <span><?php echo esc_html((string) $meta['download_count']); ?></span></div>
					<div class="jas-card__meta-item"><span class="jas-card__meta-label"><?php esc_html_e('Views', 'journal-archive-system'); ?>:</span> <span><?php echo esc_html((string) $meta['view_count']); ?></span></div>
				</div>
				<?php if ($meta['abstract']) : ?>
					<div class="jas-card__abstract">
						<strong><?php esc_html_e('Abstract', 'journal-archive-system'); ?>:</strong>
						<span><?php echo esc_html($abstract); ?></span>
						<a href="<?php echo esc_url(get_permalink($post)); ?>" class="jas-inline-link"><?php esc_html_e('Show More', 'journal-archive-system'); ?></a>
					</div>
				<?php endif; ?>
				<?php if (! empty($keywords)) : ?>
					<div class="jas-card__keywords">
						<strong><?php esc_html_e('Keywords', 'journal-archive-system'); ?>:</strong>
						<span><?php echo esc_html(implode(', ', $keywords)); ?></span>
					</div>
				<?php endif; ?>
				<div class="jas-card__actions">
					<?php if ($meta['pdf_url']) : ?>
						<a class="jas-action jas-action--download" href="<?php echo esc_url($this->get_download_url($post->ID)); ?>">
							<span class="jas-action__icon" aria-hidden="true">&darr;</span>
							<span><?php esc_html_e('Download PDF', 'journal-archive-system'); ?></span>
						</a>
					<?php endif; ?>
					<a class="jas-action jas-action--view" href="<?php echo esc_url(get_permalink($post)); ?>">
						<span class="jas-action__icon" aria-hidden="true">&#9679;</span>
						<span><?php esc_html_e('View Online', 'journal-archive-system'); ?></span>
					</a>
				</div>
			</article>
			<?php
		}

		return ob_get_clean();
	}

	public function render_author_links($authors_raw) {
		$authors = $this->parse_authors($authors_raw);

		if (empty($authors)) {
			return esc_html($authors_raw);
		}

		$links = array();

		foreach ($authors as $author_name) {
			$links[] = sprintf(
				'<a class="jas-author-link" href="%1$s">%2$s</a>',
				esc_url($this->get_author_archive_url($author_name)),
				esc_html($author_name)
			);
		}

		return implode(', ', $links);
	}

	public function get_author_name_by_slug($author_slug) {
		$authors = $this->get_all_authors();
		return isset($authors[$author_slug]) ? $authors[$author_slug] : '';
	}

	public function get_all_authors() {
		static $authors = null;

		if (null !== $authors) {
			return $authors;
		}

		$authors = array();
		$posts   = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		foreach ($posts as $post_id) {
			foreach ($this->parse_authors((string) get_post_meta($post_id, '_jas_authors', true)) as $author_name) {
				$authors[sanitize_title($author_name)] = $author_name;
			}
		}

		asort($authors, SORT_NATURAL | SORT_FLAG_CASE);

		return $authors;
	}

	public function get_volume_filter_options() {
		$archive_structure = $this->get_archive_structure();
		$options           = array();

		foreach ($archive_structure as $year_group) {
			foreach ($year_group['volumes'] as $volume_group) {
				$options[$volume_group['slug']] = array(
					'slug'   => $volume_group['slug'],
					'label'  => $volume_group['label'],
					'number' => $volume_group['number'],
				);
			}
		}

		uasort(
			$options,
			static function ($a, $b) {
				return $b['number'] <=> $a['number'];
			}
		);

		return array_values($options);
	}

	public function get_issue_filter_options() {
		$archive_structure = $this->get_archive_structure();
		$options           = array();

		foreach ($archive_structure as $year_group) {
			foreach ($year_group['volumes'] as $volume_group) {
				foreach ($volume_group['issues'] as $issue_group) {
					$options[$issue_group['slug']] = array(
						'slug'  => $issue_group['slug'],
						'label' => $issue_group['label'] . ' (' . $volume_group['label'] . ')',
					);
				}
			}
		}

		return array_values($options);
	}

	public function get_all_keywords() {
		$keywords = array();
		$posts    = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		foreach ($posts as $post_id) {
			foreach ($this->get_article_keywords($post_id) as $keyword) {
				$keywords[$keyword] = $keyword;
			}
		}

		natcasesort($keywords);

		return array_values($keywords);
	}

	public function get_adjacent_article_id($post_id, $direction = 'previous') {
		$post_ids = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'date',
				'order'          => 'ASC',
			)
		);

		$index = array_search((int) $post_id, array_map('intval', $post_ids), true);
		if (false === $index) {
			return 0;
		}

		$target_index = 'next' === $direction ? $index + 1 : $index - 1;

		return isset($post_ids[$target_index]) ? (int) $post_ids[$target_index] : 0;
	}

	public function parse_authors($authors_raw) {
		$authors_raw = $this->sanitize_authors_value($authors_raw);
		if (! $authors_raw) {
			return array();
		}

		if (preg_match('/[;\r\n|]/', $authors_raw)) {
			$parts = preg_split('/[\r\n;|]+/', $authors_raw);
		} elseif (false !== stripos($authors_raw, ' and ') && false === strpos($authors_raw, ',')) {
			$parts = preg_split('/\s+and\s+/i', $authors_raw);
		} else {
			$comma_parts = preg_split('/\s*,\s*/', $authors_raw);

			if (count($comma_parts) > 1) {
				$can_split = true;

				foreach ($comma_parts as $comma_part) {
					if (count(preg_split('/\s+/', trim($comma_part))) < 2) {
						$can_split = false;
						break;
					}
				}

				$parts = $can_split ? $comma_parts : array($authors_raw);
			} else {
				$parts = array($authors_raw);
			}
		}

		$parts = array_filter(array_map('trim', $parts));
		return array_values(array_unique($parts));
	}

	public function sanitize_authors_value($authors_raw) {
		$authors_raw = sanitize_text_field((string) $authors_raw);
		$authors_raw = trim($authors_raw);

		if (! $authors_raw) {
			return '';
		}

		$authors_raw = preg_replace('/^\s*authors?\s*:\s*/i', '', $authors_raw);

		return trim((string) $authors_raw);
	}

	public function parse_keywords($keywords_raw) {
		if (is_array($keywords_raw)) {
			$parts = $keywords_raw;
		} else {
			$parts = preg_split('/[,;\r\n]+/', (string) $keywords_raw);
		}

		$keywords = array();

		foreach ((array) $parts as $keyword) {
			$keyword = sanitize_text_field((string) $keyword);
			$keyword = trim(preg_replace('/\s+/', ' ', $keyword));

			if ($keyword) {
				$keywords[] = $keyword;
			}
		}

		return array_values(array_unique($keywords));
	}

	public function normalize_keywords_input($keywords_raw) {
		return implode(', ', $this->parse_keywords($keywords_raw));
	}

	public function get_stored_keywords($post_id) {
		$keywords = get_post_meta($post_id, '_jas_keywords', true);

		if (! is_array($keywords)) {
			return array();
		}

		return $this->parse_keywords($keywords);
	}

	public function build_author_lookup_value($authors_raw) {
		$authors = $this->parse_authors($authors_raw);
		if (empty($authors)) {
			return '';
		}

		$slugs = array_map('sanitize_title', $authors);
		return '|' . implode('|', array_filter(array_unique($slugs))) . '|';
	}

	public function build_keyword_lookup_value($keywords) {
		$keywords = $this->parse_keywords($keywords);
		if (empty($keywords)) {
			return '';
		}

		$slugs = array_map('sanitize_title', $keywords);
		return '|' . implode('|', array_filter(array_unique($slugs))) . '|';
	}

	public function sanitize_date_value($value) {
		$value = sanitize_text_field((string) $value);
		if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
			return '';
		}

		$timestamp = strtotime($value);
		return $timestamp ? gmdate('Y-m-d', $timestamp) : '';
	}

	public function sanitize_issn_value($issn) {
		$issn = strtoupper(trim(sanitize_text_field((string) $issn)));
		if (! $issn) {
			return '';
		}

		return preg_match('/^\d{4}-[\dX]{4}$/', $issn) ? $issn : '';
	}

	public function sync_volume_term($post_id, $volume_number) {
		if ($volume_number < 1) {
			return;
		}

		/* translators: %d: volume number. */
		$term_name = sprintf(__('Volume %d', 'journal-archive-system'), $volume_number);
		$slug      = sanitize_title('volume-' . $volume_number);
		$term      = term_exists($slug, self::TAXONOMY);

		if (! $term) {
			$term = wp_insert_term(
				$term_name,
				self::TAXONOMY,
				array(
					'slug' => $slug,
				)
			);
		}

		if (! is_wp_error($term) && ! empty($term['term_id'])) {
			wp_set_post_terms($post_id, array((int) $term['term_id']), self::TAXONOMY, false);
		}
	}

	public function sync_keyword_terms($post_id, $keywords, $previous_keywords = array()) {
		$keywords     = $this->parse_keywords($keywords);
		$existing     = wp_get_post_terms($post_id, 'post_tag', array('fields' => 'names'));
		$existing     = is_wp_error($existing) ? array() : array_map('strval', $existing);
		$previous_map = array_fill_keys(array_map('sanitize_title', $this->parse_keywords($previous_keywords)), true);
		$retained     = array();

		foreach ($existing as $term_name) {
			if (! isset($previous_map[sanitize_title($term_name)])) {
				$retained[] = $term_name;
			}
		}

		wp_set_post_terms($post_id, array_values(array_unique(array_merge($retained, $keywords))), 'post_tag', false);
	}

	public function build_issue_label($issue_number, $pub_month) {
		$parts = array();

		if ($issue_number) {
			/* translators: %d: issue number. */
			$parts[] = sprintf(__('Issue %d', 'journal-archive-system'), $issue_number);
		}

		if ($pub_month) {
			$parts[] = $pub_month;
		}

		return implode(', ', $parts);
	}

	public function build_issue_full_label($volume_number, $issue_number, $pub_month, $pub_year) {
		$parts = array();

		if ($volume_number) {
			/* translators: %d: volume number. */
			$parts[] = sprintf(__('Volume %d', 'journal-archive-system'), $volume_number);
		}

		$issue_label = $this->build_issue_label($issue_number, $pub_month);
		if ($issue_label) {
			$parts[] = $issue_label;
		}

		if ($pub_year) {
			$parts[] = (string) $pub_year;
		}

		return implode(', ', $parts);
	}

	public function get_issue_display_label($meta) {
		if (! empty($meta['issue_label'])) {
			return $meta['issue_label'];
		}

		$issue_label = $this->build_issue_label((int) $meta['issue_number'], $meta['pub_month']);
		return $issue_label ? $issue_label : __('Issue Unassigned', 'journal-archive-system');
	}

	public function get_article_year($post_id, $meta = array()) {
		$meta = ! empty($meta) ? $meta : $this->get_article_meta($post_id);

		if (! empty($meta['published_date'])) {
			$timestamp = strtotime($meta['published_date']);
			if ($timestamp) {
				return (int) wp_date('Y', $timestamp);
			}
		}

		if (! empty($meta['pub_year'])) {
			return (int) $meta['pub_year'];
		}

		return (int) get_the_date('Y', $post_id);
	}

	public function get_article_volume_number($post_id, $meta = array(), $volume = null) {
		$meta   = ! empty($meta) ? $meta : $this->get_article_meta($post_id);
		$volume = $volume ? $volume : $this->get_article_volume($post_id);

		if (! empty($meta['volume_number'])) {
			return (int) $meta['volume_number'];
		}

		if ($volume && preg_match('/(\d+)/', $volume->name, $matches)) {
			return (int) $matches[1];
		}

		return 0;
	}

	public function get_apa_citation($post_id) {
		$meta          = $this->get_article_meta($post_id);
		$volume        = $this->get_article_volume($post_id);
		$authors       = $this->format_apa_authors($meta['authors']);
		$year          = $this->get_article_year($post_id, $meta);
		$title         = get_the_title($post_id);
		$journal_title = get_bloginfo('name');
		$volume_number = $this->get_article_volume_number($post_id, $meta, $volume);
		$issue_number  = ! empty($meta['issue_number']) ? (int) $meta['issue_number'] : 0;
		$pages         = trim($meta['pages']);
		$doi_url       = $this->get_doi_url($meta['doi']);

		$parts = array();

		if ($authors) {
			$parts[] = esc_html($authors);
		}

		if ($year) {
			/* translators: %d: publication year. */
			$parts[] = esc_html(sprintf(__('(%d).', 'journal-archive-system'), $year));
		} else {
			$parts[] = esc_html__('(n.d.).', 'journal-archive-system');
		}

		$parts[] = esc_html($title) . '.';

		$journal_line = '';
		if ($journal_title) {
			$journal_line .= '<em>' . esc_html($journal_title) . '</em>';
		}

		if ($volume_number) {
			$journal_line .= ($journal_line ? ', ' : '') . '<em>' . esc_html((string) $volume_number) . '</em>';
		}

		if ($issue_number) {
			$journal_line .= '(' . esc_html((string) $issue_number) . ')';
		}

		if ($pages) {
			$journal_line .= ($journal_line ? ', ' : '') . esc_html($pages);
		}

		if ($journal_line) {
			$parts[] = $journal_line . '.';
		}

		if ($doi_url) {
			$parts[] = '<a href="' . esc_url($doi_url) . '" target="_blank" rel="noopener noreferrer">' . esc_html($doi_url) . '</a>';
		}

		return implode(' ', array_filter($parts));
	}

	public function format_apa_authors($authors_raw) {
		$authors = $this->parse_authors($authors_raw);
		if (empty($authors)) {
			return '';
		}

		$formatted = array();

		foreach ($authors as $author_name) {
			$author_name = trim($author_name);
			if (! $author_name) {
				continue;
			}

			if (false !== strpos($author_name, ',')) {
				list($last_name, $given_names) = array_map('trim', array_pad(explode(',', $author_name, 2), 2, ''));
			} else {
				$name_parts  = preg_split('/\s+/', $author_name);
				$last_name   = array_pop($name_parts);
				$given_names = implode(' ', $name_parts);
			}

			if (! $given_names) {
				$formatted[] = $author_name;
				continue;
			}

			$initials = '';
			foreach (preg_split('/\s+/', trim($given_names)) as $part) {
				if ($part) {
					$initials .= strtoupper(substr($part, 0, 1)) . '. ';
				}
			}

			$formatted[] = trim($last_name . ', ' . trim($initials));
		}

		$count = count($formatted);
		if (1 === $count) {
			return $formatted[0];
		}

		$last = array_pop($formatted);
		return implode(', ', $formatted) . ', & ' . $last;
	}
}
