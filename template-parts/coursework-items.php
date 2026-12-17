<?php
/**
 * /projects page — Coursework section. Reads $items (coursework_items repeater rows from
 * the one Coursework-template page, functions.php::coursework_items_shortcode()) and
 * $page_url (that page's permalink). Deliberately simpler than projects-all.php's cards —
 * image + title only, no role/tech/tags line, since a coursework item isn't a project with
 * its own credits. Each card links to an anchor (#section_id) on that one page instead of
 * its own post. Reuses .showcase-card/.showcase-media markup so the same card/hover CSS
 * applies without duplicating it.
 * Used by [coursework_items].
 */
?>
<div class="projects-all">
	<div class="columns is-multiline is-variable is-5">
		<?php foreach ( $items as $item ) :
			$title      = $item['title'] ?? '';
			$image      = $item['image'] ?? null;
			$image_url  = $image['sizes']['large'] ?? ( $image['url'] ?? '' );
			$section_id = $item['section_id'] ?? '';
			$href       = $section_id ? $page_url . '#' . $section_id : $page_url;
		?>
		<div class="column is-6-tablet is-4-desktop">
			<div class="showcase-card">
				<a class="showcase-media-link" href="<?= esc_url( $href ) ?>">
					<div class="showcase-media is-aspect-ratio-16by9 mb-3">
						<img src="<?= esc_url( $image_url ) ?>" alt="<?= esc_attr( $title ) ?>" loading="lazy">
					</div>
				</a>
				<h3 class="title is-4 canela-font mb-1"><?= esc_html( $title ) ?></h3>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
</div>
