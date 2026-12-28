<?php
/**
 * Role-landing-page project rows. Reads $role_landing_rows (the page's own
 * `role_landing_projects` repeater — acf-json/group_7a1e2d3c4b5a6.json). Each row is
 * { project (Post Object), role_override, description_override }.
 *
 * Deliberately the same `.showcase-row`/`.projects-rows` markup and classes as
 * template-parts/selected-projects.php (front page's "Selected work" rows) — only the
 * role/body values differ (row override, falling back to the project's own
 * preview_role/preview_body), everything else (title, thumbnail, tech, tags, accolades,
 * trailer, link) always comes straight from the real project. Kept as its own file rather
 * than reusing selected-projects.php directly since the data source (this repeater vs a
 * relationship field of plain project posts) and override logic differ; see that file's own
 * comment for what each piece of markup does. Ends with the same optional "More projects"
 * button/link as selected-projects.php (reading $show_more_button, set by
 * page-templates/role-landing-template.php from this page's own `show_more_projects_button`
 * field), for the same visual parity with the front page.
 */
?>
<div class="projects-rows selected-projects-rows">
	<?php foreach ( $role_landing_rows as $index => $row ) :
		$project = $row['project'] ?? null;
		if ( ! $project instanceof WP_Post ) {
			continue;
		}

		$is_media_right = ( $index % 2 === 1 );
		$project_meta  = get_fields( $project->ID );
		$preview       = $project_meta['preview'] ?? [];
		$thumbnail     = get_the_post_thumbnail_url( $project->ID, 'large' );
		$preview_video = $preview['preview_video'] ?? null;
		$preview_role  = ! empty( $row['role_override'] ) ? $row['role_override'] : ( $preview['preview_role'] ?? null );
		$body          = ! empty( $row['description_override'] ) ? $row['description_override'] : ( $preview['preview_body'] ?? null );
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
