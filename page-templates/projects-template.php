<?php
/*
Template Name: All Projects
*/

/**
 * Selectable page template (wp-admin > Page Attributes > Template). Pick it for whatever
 * page should list every project — simple: page title, a one-line "contact me" prompt, the
 * page's own content editor (optional), then three sections, each only rendering if it has
 * something to show (no empty heading):
 * - "Shipped games" ([all_projects exclude_tag="coursework,other"] — every `project` post
 *   NOT tagged "coursework" or "other", so an untagged project defaults here; the 3-up grid).
 * - "Other projects" ([all_projects tag="other" columns="2"] — explicitly tagged "other";
 *   a small, single-project category for now (ARKDE), so a 2-up grid reads better than 3-up
 *   with mostly empty space).
 * - "Course and learning" ([coursework_items] — cards from the one Coursework-template
 *   page's own repeater, not from `project` posts at all; page-templates/coursework-template.php).
 */

get_header();

$contact_email = jrsp_get_contact_email();
$shipped_html    = do_shortcode( '[all_projects exclude_tag="coursework,other"]' );
$other_html      = do_shortcode( '[all_projects tag="other" columns="2"]' );
$coursework_html = do_shortcode( '[coursework_items]' );
?>

<section class="section">
	<div class="container">
		<div class="columns is-centered ">
			<div class="column has-text-centered">
				<h1 class="title is-2 canela-font"><?php the_title(); ?></h1>
		
				<?php if ( $contact_email ) : ?>
				<p class="is-size-5 mb-6">Interested in working with me? Contact me at <?php echo antispambot( $contact_email ); ?>.</p>
				<?php endif; ?>
				
			</div>
		</div>

		<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
			<?php if ( get_the_content() ) : ?>
			<div class="content mb-6"><?php the_content(); ?></div>
			<?php endif; ?>
		<?php endwhile; endif; ?>

		<?php
		$prev_rendered = false;
		foreach ( [
			[ 'Shipped games',      $shipped_html ],
			[ 'Other projects',     $other_html ],
			[ 'Coursework and learning', $coursework_html ],
		] as [ $heading, $html ] ) :
			if ( ! $html ) {
				continue;
			}
		?>
		<h2 class="title is-3 canela-font section-title<?= $prev_rendered ? ' mt-6 pt-6' : '' ?>"><?= esc_html( $heading ) ?></h2>
		<?php echo $html; ?>
		<?php
			$prev_rendered = true;
		endforeach;
		?>
		<br>
	</div>
</section>

<?php
get_footer();
