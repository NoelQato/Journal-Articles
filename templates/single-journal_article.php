<?php
if (! defined('ABSPATH')) {
	exit;
}

$journal = jas_journal();

get_header();

while (have_posts()) :
	the_post();
	$meta          = $journal->get_article_meta(get_the_ID());
	$volume        = $journal->get_article_volume(get_the_ID());
	$doi_url       = $journal->get_doi_url($meta['doi']);
	$keywords      = $journal->get_article_keywords(get_the_ID());
	$assets        = $journal->get_single_article_assets(get_the_ID());
	$submit_url    = $journal->get_submit_article_url();
	$download_url  = $meta['pdf_url'] ? $journal->get_download_url(get_the_ID()) : '';
	$cover_image   = get_the_post_thumbnail_url(get_the_ID(), 'large');
	$secondary_image_id  = ! empty($meta['secondary_image_id']) ? absint($meta['secondary_image_id']) : 0;
	$secondary_image_url = ! empty($meta['secondary_image_url']) ? $meta['secondary_image_url'] : '';
	$journal_label = __('Published in ', 'journal-archive-system');
	$issue_label   = $meta['issue_full'] ? $meta['issue_full'] : ($volume ? $volume->name : '');
	$apa_citation  = $journal->get_apa_citation(get_the_ID());
	$previous_id   = $journal->get_adjacent_article_id(get_the_ID(), 'previous');
	$next_id       = $journal->get_adjacent_article_id(get_the_ID(), 'next');
	?>
	<main class="jas-page jas-page--single">
		<div class="jas-page__inner">
			<nav class="jas-breadcrumbs" aria-label="<?php esc_attr_e('Breadcrumbs', 'journal-archive-system'); ?>">
				<a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'journal-archive-system'); ?></a>
				<span class="jas-breadcrumbs__sep">&rsaquo;</span>
				<a href="<?php echo esc_url(get_post_type_archive_link(JAS_Journal_Archive_System::POST_TYPE)); ?>"><?php esc_html_e('Archive', 'journal-archive-system'); ?></a>
				<?php if ($issue_label) : ?>
					<span class="jas-breadcrumbs__sep">&rsaquo;</span>
					<span><?php echo esc_html($issue_label); ?></span>
				<?php endif; ?>
			</nav>

			<div class="jas-single-layout">
				<article class="jas-single-main">
					<div class="jas-single-topline">
						<span><?php echo esc_html($meta['article_type'] ? $meta['article_type'] : __('Research Article', 'journal-archive-system')); ?></span>
						<?php if ('1' === $meta['open_access']) : ?><span class="jas-single-topline__access"><?php esc_html_e('Open Access', 'journal-archive-system'); ?></span><?php endif; ?>
						<span class="jas-single-topline__peer"><?php esc_html_e('Peer-Reviewed', 'journal-archive-system'); ?></span>
					</div>

					<h1 class="jas-single__title"><?php the_title(); ?></h1>

					<?php if ($meta['authors']) : ?>
						<p class="jas-single__authors"><?php echo wp_kses_post($journal->render_author_links($meta['authors'])); ?></p>
					<?php endif; ?>

					<p class="jas-single__published">
						<?php echo esc_html($journal_label); ?>
						<strong><?php echo esc_html(get_bloginfo('name')); ?></strong>
						<?php if ($issue_label) : ?>
							<span>(<?php echo esc_html($issue_label); ?>)</span>
						<?php endif; ?>
					</p>

					<div class="jas-single__meta">
						<?php if ($meta['received_date']) : ?><div><strong><?php esc_html_e('Received', 'journal-archive-system'); ?>:</strong> <?php echo esc_html($journal->format_meta_date($meta['received_date'])); ?></div><?php endif; ?>
						<?php if ($meta['accepted_date']) : ?><div><strong><?php esc_html_e('Accepted', 'journal-archive-system'); ?>:</strong> <?php echo esc_html($journal->format_meta_date($meta['accepted_date'])); ?></div><?php endif; ?>
						<?php if ($meta['published_date']) : ?><div><strong><?php esc_html_e('Published', 'journal-archive-system'); ?>:</strong> <?php echo esc_html($journal->format_meta_date($meta['published_date'])); ?></div><?php endif; ?>
						<?php if ($meta['issn']) : ?><div><strong><?php esc_html_e('ISSN', 'journal-archive-system'); ?>:</strong> <?php echo esc_html($meta['issn']); ?></div><?php endif; ?>
					</div>

					<div class="jas-single__stats">
						<span><strong><?php esc_html_e('Views', 'journal-archive-system'); ?>:</strong> <?php echo esc_html((string) $meta['view_count']); ?></span>
						<span><strong><?php esc_html_e('Downloads', 'journal-archive-system'); ?>:</strong> <?php echo esc_html((string) $meta['download_count']); ?></span>
					</div>

					<div class="jas-single__actions">
						<?php if ($download_url) : ?>
							<a class="jas-action jas-action--download" href="<?php echo esc_url($download_url); ?>">
								<span class="jas-action__icon" aria-hidden="true">&darr;</span>
								<span><?php esc_html_e('Download PDF', 'journal-archive-system'); ?></span>
							</a>
						<?php endif; ?>
						<button type="button" class="jas-action jas-action--share" data-article-share="<?php echo esc_attr(get_permalink()); ?>" data-article-title="<?php echo esc_attr(get_the_title()); ?>">
							<span class="jas-action__icon" aria-hidden="true">+</span>
							<span><?php esc_html_e('Share This Article', 'journal-archive-system'); ?></span>
						</button>
					</div>

					<?php if ($meta['abstract']) : ?>
						<section class="jas-single__section" id="abstract">
							<h2><?php esc_html_e('Abstract', 'journal-archive-system'); ?></h2>
							<p><?php echo esc_html($meta['abstract']); ?></p>
						</section>
					<?php endif; ?>

					<div class="jas-single-info-card">
						<div><strong><?php esc_html_e('Published in', 'journal-archive-system'); ?></strong></div>
						<div><?php echo esc_html(get_bloginfo('name')); ?><?php echo $issue_label ? ' (' . esc_html($issue_label) . ')' : ''; ?></div>
						<?php if ($meta['doi']) : ?><div><strong><?php esc_html_e('DOI', 'journal-archive-system'); ?></strong></div><div><a href="<?php echo esc_url($doi_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($meta['doi']); ?></a></div><?php endif; ?>
						<?php if ($meta['issn']) : ?><div><strong><?php esc_html_e('ISSN', 'journal-archive-system'); ?></strong></div><div><?php echo esc_html($meta['issn']); ?></div><?php endif; ?>
						<?php if ($meta['pages']) : ?><div><strong><?php esc_html_e('Page(s)', 'journal-archive-system'); ?></strong></div><div><?php echo esc_html($meta['pages']); ?></div><?php endif; ?>
						<?php if (! empty($keywords)) : ?><div><strong><?php esc_html_e('Keywords', 'journal-archive-system'); ?></strong></div><div><?php echo esc_html(implode(', ', $keywords)); ?></div><?php endif; ?>
						<div><strong><?php esc_html_e('Creative Commons', 'journal-archive-system'); ?></strong></div>
						<div><?php esc_html_e('This is an Open Access article distributed under the Creative Commons Attribution 4.0 International License.', 'journal-archive-system'); ?></div>
						<div><strong><?php esc_html_e('Copyright', 'journal-archive-system'); ?></strong></div>
						<div>
							<?php
							/* translators: 1: copyright year, 2: site name. */
							echo esc_html(sprintf(__('Copyright © %1$s %2$s', 'journal-archive-system'), wp_date('Y'), get_bloginfo('name')));
							?>
						</div>
					</div>

					<?php if (! empty($keywords)) : ?>
						<section class="jas-single__section" id="keywords">
							<h2><?php esc_html_e('Keywords', 'journal-archive-system'); ?></h2>
							<p><?php echo esc_html(implode(', ', $keywords)); ?></p>
						</section>
					<?php endif; ?>

					<section class="jas-single__section jas-single__section--content" id="article-content">
						<div class="jas-prose">
							<?php echo wp_kses_post($assets['content']); ?>
						</div>
					</section>

					<?php if ($meta['references']) : ?>
						<section class="jas-single__section jas-accordion" id="references" data-jas-accordion>
							<button class="jas-accordion__toggle" type="button" aria-expanded="false" data-jas-accordion-toggle>
								<span><?php esc_html_e('References', 'journal-archive-system'); ?></span>
								<span class="jas-accordion__icon" aria-hidden="true">+</span>
							</button>
							<div class="jas-accordion__panel" data-jas-accordion-panel>
								<div class="jas-reference-text"><?php echo wpautop(esc_html($meta['references'])); ?></div>
							</div>
						</section>
					<?php endif; ?>

					<nav class="jas-single-nav" aria-label="<?php esc_attr_e('Article navigation', 'journal-archive-system'); ?>">
						<div>
							<?php if ($previous_id) : ?>
								<a href="<?php echo esc_url(get_permalink($previous_id)); ?>">&larr; <?php esc_html_e('Previous article', 'journal-archive-system'); ?></a>
							<?php endif; ?>
						</div>
						<div>
							<?php if ($next_id) : ?>
								<a href="<?php echo esc_url(get_permalink($next_id)); ?>"><?php esc_html_e('Next article', 'journal-archive-system'); ?> &rarr;</a>
							<?php endif; ?>
						</div>
					</nav>
				</article>

				<aside class="jas-single-sidebar">
					<div class="jas-sticky-panel">
						<div class="jas-sticky-panel__close" aria-hidden="true">&times;</div>

						<div class="jas-journal-cover">
							<?php if ($cover_image) : ?>
								<img src="<?php echo esc_url($cover_image); ?>" alt="<?php echo esc_attr(get_the_title()); ?>" />
							<?php else : ?>
								<div class="jas-journal-cover__placeholder">
									<strong><?php echo esc_html(get_bloginfo('name')); ?></strong>
									<span><?php esc_html_e('Set a featured image on the article to show the journal cover here.', 'journal-archive-system'); ?></span>
								</div>
							<?php endif; ?>
						</div>

						<?php if ($download_url) : ?>
							<a class="jas-sidebar-button jas-sidebar-button--download" href="<?php echo esc_url($download_url); ?>">
								<span><?php esc_html_e('Download PDF', 'journal-archive-system'); ?></span>
							</a>
						<?php endif; ?>

						<a class="jas-sidebar-button jas-sidebar-button--submit" href="<?php echo esc_url($submit_url); ?>">
							<span><?php esc_html_e('Submit an Article', 'journal-archive-system'); ?></span>
						</a>

						<div class="jas-side-tabs" data-journal-tabs>
							<div class="jas-side-tabs__nav">
								<button class="is-active" type="button" data-tab-target="sections"><?php esc_html_e('Sections', 'journal-archive-system'); ?></button>
								<button type="button" data-tab-target="figures"><?php esc_html_e('Figures', 'journal-archive-system'); ?></button>
								<button type="button" data-tab-target="citation"><?php esc_html_e('APA Citation', 'journal-archive-system'); ?></button>
							</div>

							<div class="jas-side-tabs__panel is-active" data-tab-panel="sections">
								<?php if ($meta['abstract']) : ?><a href="#abstract"><?php esc_html_e('Abstract', 'journal-archive-system'); ?></a><?php endif; ?>
								<?php if (! empty($keywords)) : ?><a href="#keywords"><?php esc_html_e('Keywords', 'journal-archive-system'); ?></a><?php endif; ?>
								<?php foreach ($assets['sections'] as $section) : ?>
									<a href="#<?php echo esc_attr($section['id']); ?>"><?php echo esc_html($section['label']); ?></a>
								<?php endforeach; ?>
								<?php if ($meta['references']) : ?><a href="#references"><?php esc_html_e('References', 'journal-archive-system'); ?></a><?php endif; ?>
							</div>

							<div class="jas-side-tabs__panel" data-tab-panel="figures">
								<?php if (empty($assets['figures'])) : ?>
									<p><?php esc_html_e('No figures found.', 'journal-archive-system'); ?></p>
								<?php else : ?>
									<?php foreach ($assets['figures'] as $index => $figure) : ?>
										<div class="jas-asset-card">
											<strong>
												<?php
												/* translators: %d: figure number. */
												echo esc_html(sprintf(__('Figure %d', 'journal-archive-system'), $index + 1));
												?>
											</strong>
											<?php if ($figure['src']) : ?><img src="<?php echo esc_url($figure['src']); ?>" alt="<?php echo esc_attr($figure['label']); ?>" /><?php endif; ?>
											<span><?php echo esc_html($figure['label']); ?></span>
										</div>
									<?php endforeach; ?>
								<?php endif; ?>
							</div>

							<div class="jas-side-tabs__panel" data-tab-panel="citation">
								<?php if ($apa_citation) : ?>
									<div class="jas-citation-card"><?php echo wp_kses_post($apa_citation); ?></div>
								<?php else : ?>
									<p><?php esc_html_e('APA citation data is not available for this article yet.', 'journal-archive-system'); ?></p>
								<?php endif; ?>
							</div>
						</div>

						<?php if ($secondary_image_id && $secondary_image_url) : ?>
							<figure class="jas-secondary-image">
								<?php
								echo wp_get_attachment_image(
									$secondary_image_id,
									'full',
									false,
									array(
										'class'   => 'jas-secondary-image__img',
										'loading' => 'lazy',
									)
								);
								?>
							</figure>
						<?php endif; ?>
					</div>
				</aside>
			</div>
		</div>
	</main>
	<?php
endwhile;

get_footer();
