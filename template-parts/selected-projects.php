<?php
/**
 * "Selected game work" rows — shared between the front page and the Role Landing template,
 * both reading the same `game_work_projects` repeater field, which lives in its own separate
 * ACF group (acf-json/group_7e1f2a3b4c5d6.json, "Project Showcase") rather than either page's
 * own group — its location rule shows it on both templates. See that group's description. The
 * front page's/Role Landing's "non-game work" section is a different, simpler card style — see
 * template-parts/selected-projects-grid.php (also shared the same way).
 * Reads $rows (array of `game_work_projects` repeater rows, in field order) — each row is
 * `{project (WP_Post), override (bool), role_override, description_override}`. When `override`
 * is on, role_override/description_override win over the project's own `preview_role`/
 * `preview_body` whenever they're non-empty; otherwise (or when `override` is off) the project's
 * own fields are used — same per-field fallback the old Role-Landing-only repeater had, now just
 * gated by the boolean too. Everything else (title, thumbnail, tech, tags, accolades, trailer,
 * link) always comes straight from the project itself — never duplicated per page.
 * Shares the `.projects-rows` media markup/behaviour with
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
 * Ends with an optional "More game projects" button, reading $show_more_button (the shared
 * "Project Showcase" group's `show_more_projects_button` ACF true/false field, default on,
 * grouped in that group's "Game work" tab alongside the repeater itself). Its href comes from
 * jrsp_get_projects_page_url() (functions.php), which finds whichever page has the "All Projects"
 * template (page-templates/projects-template.php) assigned in wp-admin, rather than a hardcoded
 * /projects — falls back to /projects if no page has that template yet. (The non-game-work grid,
 * selected-projects-grid.php, has no such button — that section always renders all of its rows.)
 * Rows alternate media left/right (odd rows get .is-media-right, reversing the .columns flex order),
 * desktop only — Bulma's flex-direction helpers have no responsive-breakpoint variants in this version
 * (unlike the display/visibility ones), so the reversal is hand-rolled in _theme-dark.scss under
 * mixins.desktop instead.
 */
?>
<div class="projects-rows selected-projects-rows">
	<?php foreach ( $rows as $index => $row ) :
		$project = $row['project'];
		if ( ! $project instanceof WP_Post ) {
			continue;
		}
		$is_media_right        = ( $index % 2 === 1 );
		$project_meta          = get_fields( $project->ID );
		$preview               = $project_meta['preview'] ?? [];
		$thumbnail             = get_the_post_thumbnail_url( $project->ID, 'large' );
		$preview_video         = $preview['preview_video'] ?? null;
		$has_override          = ! empty( $row['override'] );
		$role_override         = $row['role_override'] ?? '';
		$description_override  = $row['description_override'] ?? '';
		$preview_role          = ( $has_override && $role_override !== '' ) ? $role_override : ( $preview['preview_role'] ?? null );
		$body                  = ( $has_override && $description_override !== '' ) ? $description_override : ( $preview['preview_body'] ?? null );
		$without_link          = $preview['without_link'] ?? false;
		$external_link         = ! empty( $preview['external_link'] )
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
		<span>More game projects</span>
		<span class="icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
	</a>
</div>
<?php endif; ?>
