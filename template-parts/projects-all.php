<?php
/**
 * /projects page (page-templates/projects-template.php) — every published project, or just
 * those matching the tag passed to [all_projects], as a simple card grid (3-up by default,
 * 2-up when $columns is 2 — e.g. the "Other projects" section, a small single-project
 * category for now).
 * Reads $projects (array of WP_Post `project` posts, already in menu_order per
 * all_projects_shortcode()) and $columns (2 or 3). Each card: featured image (its hover-preview video if it has
 * one), name, then a role/tech/tags line reusing selected-projects.php's .selected-project-tags
 * markup/CSS ("|"-separated, devicon tech icons) but smaller and plain here (is-size-7, no
 * bold/italic on the role — overridden in _theme-dark.scss, scoped to .projects-all only, since
 * the bold-italic role treatment stays as-is on the front page's bigger rows). No description,
 * no accolades, no button — deliberately minimal. At 2 columns the cards are physically wider,
 * so the title/tags bump up a Bulma size step each (is-3/is-size-6 instead of is-4/is-size-7)
 * to match — plain Bulma helper classes, no new CSS.
 * Only the media is a link (.showcase-media-link, same as projects-bento.php/
 * selected-projects.php) — the title/tags text isn't a link. The outer .showcase-card still
 * gets .has-video so hovering anywhere on the card plays the preview (initVideoHover, app.js),
 * same as every other project grid on the site.
 * Used by [all_projects].
 */
?>
<div class="projects-all">
	<div class="columns is-multiline is-8">
		<?php foreach ( $projects as $project ) :
			$project_meta  = get_fields( $project->ID );
			$preview       = $project_meta['preview'] ?? [];
			$thumbnail     = get_the_post_thumbnail_url( $project->ID, 'large' );
			$preview_video = $preview['preview_video'] ?? null;
			$preview_role  = $preview['preview_role'] ?? null;
			$without_link  = $preview['without_link'] ?? false;
			$external_link = ! empty( $preview['external_link'] )
							 ? $preview['external_link']
							 : get_permalink( $project->ID );

			$preview_tech = $preview['preview_tech'] ?? [];
			if ( ! is_array( $preview_tech ) ) {
				$preview_tech = ! empty( $preview_tech ) ? [ $preview_tech ] : [];
			}
			$extra_tags = array_filter( array_column( $preview['preview_tags'] ?: [], 'tag' ) );

			$media_tag  = $without_link ? 'div' : 'a';
			$media_attr = $without_link ? '' : ' href="' . esc_url( $external_link ) . '" aria-label="' . esc_attr( $project->post_title ) . '"';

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
		<div class="column is-6-tablet <?= $columns === 2 ? 'is-6-desktop' : 'is-4-desktop' ?>">
			<div class="showcase-card <?= $preview_video ? 'has-video' : '' ?>">
				<<?= $media_tag ?> class="showcase-media-link"<?= $media_attr ?>>
					<div class="showcase-media is-aspect-ratio-16by9 mb-3">
						<img src="<?= esc_url( $thumbnail ) ?>" alt="<?= esc_attr( $project->post_title ) ?>" loading="lazy">
						<?php if ( $preview_video ) : ?>
						<video class="project-video" muted loop playsinline preload="none" poster="<?= esc_url( $thumbnail ) ?>">
							<source src="<?= esc_url( $preview_video ) ?>" type="video/mp4">
						</video>
						<?php endif; ?>
					</div>
				</<?= $media_tag ?>>

				<h3 class="title <?= $columns === 2 ? 'is-3' : 'is-4' ?> canela-font mb-1"><?= esc_html( $project->post_title ) ?></h3>
				<?php if ( ! empty( $tag_parts ) ) : ?>
				<p class="selected-project-tags <?= $columns === 2 ? 'is-size-6' : 'is-size-7' ?>"><?= implode( ' <span class="tag-sep">|</span> ', $tag_parts ) ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
</div>
