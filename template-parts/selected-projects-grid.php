<?php
/**
 * "Non-game work" section — shared between the front page and the Role Landing template, both
 * reading the same `non_game_work_projects` repeater field, which lives in its own separate ACF
 * group (acf-json/group_7e1f2a3b4c5d6.json, "Project Showcase") rather than either page's own
 * group — its location rule shows it on both templates. See that group's description and
 * template-parts/selected-projects.php, which shares this same mechanism for "game work". A
 * simpler 3-column card grid (unlike the full-width alternating
 * rows used for game work): media (image + optional hover video, same
 * .showcase-media/.project-video markup/behavior as every other project grid on the site),
 * title, then a short description. Deliberately no role/tech line, no tags, no accolades and no
 * button — these are a secondary, lighter-weight section, with any role/context folded into the
 * description text itself instead of a separate field. Unlike the game-work repeater, this row
 * shape has no `role_override` field at all (not just an unrendered one) — this section never
 * shows a role, so there's nothing for it to override.
 * Description: when the row's `override` is on and `description_override` is non-empty, that
 * wysiwyg HTML is used as-is; otherwise falls back to the project's own `preview_desc` (a plain
 * textarea, so run through nl2br()). Only the media is a link (same convention as
 * projects-all.php) — title and description are plain text.
 * Reads $rows (array of `non_game_work_projects` repeater rows, in field order). Deliberately no
 * trailing "more" button here — this section is meant to stay a handful of rows (~3) that always
 * render in full; see selected-projects.php for the game-work section's own toggleable button.
 */
?>
<div class="projects-all selected-projects-grid">
	<div class="columns is-multiline is-variable is-8 is-centered">
		<?php foreach ( $rows as $row ) :
			$project = $row['project'];
			if ( ! $project instanceof WP_Post ) {
				continue;
			}
			$project_meta          = get_fields( $project->ID );
			$preview               = $project_meta['preview'] ?? [];
			$thumbnail             = get_the_post_thumbnail_url( $project->ID, 'large' );
			$preview_video         = $preview['preview_video'] ?? null;
			$has_override          = ! empty( $row['override'] );
			$description_override  = $row['description_override'] ?? '';
			$description_html      = ( $has_override && $description_override !== '' )
									  ? wp_kses_post( $description_override )
									  : ( ! empty( $preview['preview_desc'] ) ? nl2br( wp_kses_post( $preview['preview_desc'] ) ) : '' );
			$without_link          = $preview['without_link'] ?? false;
			$external_link         = ! empty( $preview['external_link'] )
							 ? $preview['external_link']
							 : get_permalink( $project->ID );

			$media_tag  = $without_link ? 'div' : 'a';
			$media_attr = $without_link ? '' : ' href="' . esc_url( $external_link ) . '" aria-label="' . esc_attr( $project->post_title ) . '"';
		?>
		<div class="column is-6-tablet is-5-desktop">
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

				<h3 class="title is-4 canela-font mb-1"><?= esc_html( $project->post_title ) ?></h3>
				<?php if ( $description_html ) : ?>
				<p class="showcase-desc is-size-6"><?= $description_html ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
</div>
