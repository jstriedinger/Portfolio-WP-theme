<?php
/*
Template Name: Coursework
*/

/**
 * Selectable page template (wp-admin > Page Attributes > Template). The one page where
 * school/coursework work lives as a single write-up with multiple sections — each section
 * an HTML-anchored block in this page's own content (Gutenberg: Advanced > HTML anchor) —
 * rather than a separate `project` post per assignment, which would leave most project-only
 * fields (video trailer, platform links, accolades, prev/next ordering) empty for something
 * that isn't a single shipped project.
 *
 * Content on the left, a sticky "On this page" nav on the right (desktop only), auto-built
 * from the same `coursework_items` repeater (title + image + section_id;
 * acf-json/group_6f1a2b3c4d5e6.json) that also feeds the /projects page's Coursework cards
 * via [coursework_items] — one data source for both, no separate nav field to keep in sync.
 * Each nav link is that item's title, pointing at its section_id anchor. A real sticky grid
 * column (src/sass/index.scss .coursework-sidebar-col/.coursework-sidebar), not the
 * floating-margin JS positioning single-project.php's sidebar uses — see that CSS block's
 * comment for why. Active-link highlighting reuses initSectionScrollSpy() (src/js/app.js),
 * generalized to take a sidebar id so single-project.php's own sidebar isn't touched.
 */

get_header();

$coursework_items = get_field( 'coursework_items' ) ?: [];
?>

<section class="section coursework-page">
	<div class="container is-max-widescreen">
		<div class="columns is-centered">
			<div class="column has-text-centered">
				<h1 class="title is-1 canela-font"><?php the_title(); ?></h1>
			</div>
		</div>

		<div class="columns ">
			<div class="column is-8">
				<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
					<div class="content">
						<?php the_content(); ?>
					</div>
				<?php endwhile; endif; ?>
			</div>

			<?php if ( ! empty( $coursework_items ) ) : ?>
			<div class="column is-hidden-touch coursework-sidebar-col">
				<aside class="menu coursework-sidebar" id="coursework-sidebar">
					<p class="menu-label">On this page</p>
					<ul class="menu-list">
						<?php foreach ( $coursework_items as $item ) :
							$label      = $item['title'] ?? '';
							$section_id = $item['section_id'] ?? '';
							if ( ! $label || ! $section_id ) {
								continue;
							}
						?>
						<li><a href="#<?php echo esc_attr( $section_id ); ?>"><?php echo esc_html( $label ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</aside>
			</div>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
get_footer();
