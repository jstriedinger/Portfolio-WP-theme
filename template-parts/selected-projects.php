<?php
/**
 * Front-page "Selected work" rows, curated and ordered via the front page's ACF
 * `selected_projects` relationship field. Reads $projects (array of WP_Post `project`
 * posts, in field order). Shares the `.projects-rows` media markup/behaviour with
 * template-parts/projects-bento.php (image + optional hover video + optional trailer play
 * button) so initVideoHover()/initVideoModal() (app.js) and the dark-theme styling in
 * _theme-dark.scss work unchanged; the row itself is not a link.
 * Content order: title, then one line of role/tech/tag text (role bold, rest plain, "|"-separated —
 * not pills: a pill here read the same as the button below it), then any preview_accolades that have
 * a Text value as glowing award badges, then rich-text body (preview_body — paragraph + bullets),
 * "Read more" button to the project page.
 * preview_accolades with an Image (independent of Text) additionally overlay the media on the left,
 * bottom-left corner, desktop only (.showcase-media-awards, is-hidden-mobile) — a flex row capped at
 * 150px per image that shrinks items to fit if there are several, rather than wrapping.
 * Ends with an optional "More projects" button, reading $show_more_button (the page's own
 * `show_more_projects_button` ACF true/false field, default on) — this shortcode is meant to be
 * reused on more than just the front page, so the button and its toggle live here rather than
 * being added separately per page. Its href comes from jrsp_get_projects_page_url()
 * (functions.php), which finds whichever page has the "All Projects" template
 * (page-templates/projects-template.php) assigned in wp-admin, rather than a hardcoded
 * /projects — falls back to /projects if no page has that template yet.
 * Rows alternate media left/right (odd rows get .is-media-right, reversing the .columns flex order),
 * desktop only — Bulma's flex-direction helpers have no responsive-breakpoint variants in this version
 * (unlike the display/visibility ones), so the reversal is hand-rolled in _theme-dark.scss under
 * mixins.desktop instead.
 * Used by [selected_projects].
 */
?>
<div class="projects-rows selected-projects-rows">
	<?php foreach ( $projects as $index => $project ) :
		$is_media_right = ( $index % 2 === 1 );
		$project_meta  = get_fields( $project->ID );
		$preview       = $project_meta['preview'] ?? [];
		$thumbnail     = get_the_post_thumbnail_url( $project->ID, 'large' );
		$preview_video = $preview['preview_video'] ?? null;
		$preview_role  = $preview['preview_role'] ?? null;
		$body          = $preview['preview_body'] ?? null;
		$without_link  = $preview['without_link'] ?? false;
		$external_link = ! empty( $preview['external_link'] )
						 ? $preview['external_link']
						 : get_permalink( $project->ID );

		$preview_tech = $preview['preview_tech'] ?? [];
		if ( ! is_array( $preview_tech ) ) {
			$preview_tech = ! empty( $preview_tech ) ? [ $preview_tech ] : [];
		}

		$extra_tags    = array_filter( array_column( $preview['preview_tags'] ?: [], 'tag' ) );
		$accolades     = $preview['preview_accolades'] ?: [];
		$awards        = array_filter( $accolades, fn( $a ) => ! empty( $a['text'] ) );
		$award_images  = array_filter( array_column( $accolades, 'image' ) );

		// Trailer: same oEmbed-URL-based play button as the bento rows.
		$trailer_url = get_field( 'video_trailer', $project->ID, false );
		$trailer     = $trailer_url ? jrsp_parse_video_url( $trailer_url ) : null;
		$embed_url   = $trailer['embed_url'] ?? '';

		$media_tag  = ( $without_link || $embed_url ) ? 'div' : 'a';
		$media_attr = ( $without_link || $embed_url ) ? '' : ' href="' . esc_url( $external_link ) . '" aria-label="' . esc_attr( $project->post_title ) . '"';
	?>
	<article class="showcase-row selected-project-row py-6 <?= $preview_video ? 'has-video' : '' ?>">
		<div class="columns is-vcentered is-variable is-8<?= $is_media_right ? ' is-media-right' : '' ?>">
			<div class="column is-6-tablet">
				<<?= $media_tag ?> class="showcase-media-link"<?= $media_attr ?>>
					<div class="showcase-media is-aspect-ratio-16by9">
						<img src="<?= esc_url( $thumbnail ) ?>" alt="<?= esc_attr( $project->post_title ) ?>" loading="lazy">
						<?php if ( $preview_video ) : ?>
						<video class="project-video" muted loop playsinline preload="none" poster="<?= esc_url( $thumbnail ) ?>">
							<source src="<?= esc_url( $preview_video ) ?>" type="video/mp4">
						</video>
						<?php endif; ?>
						<?php if ( $embed_url ) : ?>
						<button type="button" class="trailer-play is-overlay is-flex is-align-items-center is-justify-content-center" data-embed="<?= esc_url( $embed_url ) ?>" data-title="<?= esc_attr( $project->post_title ) ?>" data-role="<?= esc_attr( $preview_role ) ?>"<?= $without_link ? '' : ' data-url="' . esc_url( $external_link ) . '"' ?> data-track="project_trailer_click" aria-label="Play <?= esc_attr( $project->post_title ) ?> trailer">
							<span class="icon is-large has-text-link"><i class="fa-solid fa-circle-play fa-4x" aria-hidden="true"></i></span>
						</button>
						<?php endif; ?>
						<?php if ( ! empty( $award_images ) ) : ?>
						<div class="showcase-media-awards is-overlay is-hidden-mobile">
							<?php foreach ( $award_images as $award_image ) : ?>
							<img src="<?= esc_url( $award_image['url'] ) ?>" alt="<?= esc_attr( $award_image['alt'] ?: $award_image['title'] ) ?>" data-no-lazy="1">
							<?php endforeach; ?>
						</div>
						<?php endif; ?>
					</div>
				</<?= $media_tag ?>>
			</div>

			<div class="column is-6-tablet">
				<h3 class="title is-3 canela-font mb-2"><?= esc_html( $project->post_title ) ?></h3>

				<?php
				$tag_parts = [];
				if ( $preview_role ) {
					$tag_parts[] = '<strong class="selected-project-role">' . esc_html( $preview_role ) . '</strong>';
				}
				foreach ( $preview_tech as $tech ) {
					if ( ! empty( $tech['value'] ) ) {
						$tag_parts[] = '<i class="devicon-' . esc_attr( $tech['value'] ) . '" aria-hidden="true"></i>' . esc_html( $tech['label'] ?? '' );
					}
				}
				foreach ( $extra_tags as $tag ) {
					$tag_parts[] = esc_html( $tag );
				}
				?>
				<?php if ( ! empty( $tag_parts ) ) : ?>
				<p class="selected-project-tags mb-3"><?= implode( ' <span class="tag-sep">|</span> ', $tag_parts ) ?></p>
				<?php endif; ?>

				<?php if ( ! empty( $awards ) ) : ?>
				<div class="selected-project-awards mb-3">
					<?php foreach ( $awards as $award ) : ?>
					<span class="award-badge"><i class="fa-solid fa-trophy" aria-hidden="true"></i><?= esc_html( $award['text'] ) ?></span>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>

				<?php if ( $body ) : ?>
				<div class="content selected-project-body mb-4"><?= $body ?></div>
				<?php endif; ?>

				<?php if ( ! $without_link ) : ?>
				<a class="button is-link is-rounded is-small" href="<?= esc_url( $external_link ) ?>" data-track="project_view_click" data-label="<?= esc_attr( $project->post_title ) ?>">
					<span>Read more</span>
					<span class="icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
				</a>
				<?php endif; ?>
			</div>
		</div>
	</article>
	<?php endforeach; ?>
</div>

<?php if ( $show_more_button ) : ?>
<div class="has-text-centered mt-6">
	<a class="button is-link is-rounded is-outlined" href="<?= esc_url( jrsp_get_projects_page_url() ) ?>">
		<span>More projects</span>
		<span class="icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
	</a>
</div>
<?php endif; ?>
