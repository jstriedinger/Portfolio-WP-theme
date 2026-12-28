<?php
/**
 * "Game jams" section — small itch.io entries, deliberately simpler than
 * projects-all.php/coursework-items.php's cards: image + title only, the whole card itself
 * is the link (no separate media-link vs title split, no tags/description/button) since
 * these aren't `project` posts, just an image/title/URL row from the current page's own
 * `game_jams.projects` ACF repeater (acf-json/group_7a1e2d3c4b5a6.json for Role Landing pages,
 * acf-json/group_639acad741940.json for the front page — same field shape in both).
 * Reads $game_jam_rows (the repeater rows). Reuses .showcase-card/.showcase-media markup so
 * the same card/hover CSS applies without duplicating it — `.showcase-card` as an `<a>` with
 * `is-block` (Bulma helper, since `<a>` is inline by default) is the same pattern
 * projects-list.php uses for its own whole-card links.
 * Used by front-page.php and page-templates/role-landing-template.php.
 */
?>
<div class="projects-all">
	<div class="columns is-multiline is-variable is-5">
		<?php foreach ( $game_jam_rows as $row ) :
			$title     = $row['title'] ?? '';
			$link      = $row['link'] ?? '';
			$image     = $row['image'] ?? null;
			$image_url = $image['url'] ?? '';

			if ( ! $link ) {
				continue;
			}
		?>
		<div class="column is-6-tablet is-4-desktop">
			<a class="showcase-card is-block has-text-centered" href="<?= esc_url( $link ) ?>" aria-label="<?= esc_attr( $title ) ?>">
				<div class="showcase-media is-aspect-ratio-16by9 mb-3">
					<img src="<?= esc_url( $image_url ) ?>" alt="<?= esc_attr( $title ) ?>" loading="lazy">
				</div>
				<h3 class="title is-4 canela-font mb-1"><?= esc_html( $title ) ?></h3>
			</a>
		</div>
		<?php endforeach; ?>
	</div>
</div>
