<?php
if (! defined('ABSPATH')) {
	exit;
}

$journal         = jas_journal();
$archive_tree    = $journal->get_archive_structure();
$current_vol     = sanitize_title((string) get_query_var('journal_volume'));
$current_issue   = sanitize_title((string) get_query_var('journal_issue'));
$current_author  = sanitize_title((string) get_query_var('journal_author'));
$selected_issue  = $journal->get_selected_archive_issue_data(
	$archive_tree,
	array(
		'volume_slug' => $current_vol,
		'issue_slug'  => $current_issue,
	)
);

get_header();
?>
<main class="jas-page">
	<div class="jas-page__inner">
		<nav class="jas-breadcrumbs" aria-label="<?php esc_attr_e('Breadcrumbs', 'journal-archive-system'); ?>">
			<a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'journal-archive-system'); ?></a>
			<span class="jas-breadcrumbs__sep">&rsaquo;</span>
			<span><?php esc_html_e('Archive', 'journal-archive-system'); ?></span>
		</nav>

		<?php if ($current_author) : ?>
			<section class="jas-content jas-content--full">
				<header class="jas-content__header">
					<h1><?php echo esc_html($journal->get_current_archive_heading()); ?></h1>
				</header>

				<div class="jas-content__cards jas-list--classic">
					<?php
					global $wp_query;
					echo $journal->render_archive_cards($wp_query->posts);
					?>
				</div>
			</section>
		<?php else : ?>
			<div class="jas-layout">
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
											<?php $is_open = false; ?>
											<section class="jas-volume <?php echo $is_open ? 'is-open' : ''; ?>" data-journal-volume>
												<button class="jas-volume__toggle" type="button" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>">
													<span><?php echo esc_html($volume_group['label']); ?></span>
													<span class="jas-volume__caret" aria-hidden="true">v</span>
												</button>
												<div class="jas-volume__issues">
													<?php foreach ($volume_group['issues'] as $issue_group) : ?>
														<?php $is_current_issue = $selected_issue && $selected_issue['volume']['slug'] === $volume_group['slug'] && $selected_issue['issue']['slug'] === $issue_group['slug']; ?>
														<a class="jas-issue-link <?php echo $is_current_issue ? 'is-active' : ''; ?>" href="<?php echo esc_url($journal->get_issue_archive_url($volume_group['slug'], $issue_group['slug'])); ?>">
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
							if ($selected_issue) {
								echo esc_html($selected_issue['volume']['label'] . ' - ' . $selected_issue['issue']['label']);
							} else {
								esc_html_e('Journal Archive', 'journal-archive-system');
							}
							?>
						</h1>
					</header>

					<div class="jas-content__cards jas-list--classic">
						<?php
						if ($selected_issue) {
							echo $journal->render_archive_cards($selected_issue['issue']['posts']);
						} else {
							echo '<div class="jas-empty-state">' . esc_html__('No journal articles are available in the archive yet.', 'journal-archive-system') . '</div>';
						}
						?>
					</div>
				</section>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
