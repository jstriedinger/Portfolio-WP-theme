<?php
/*
Template Name: All Projects
*/

/**
 * Selectable page template (wp-admin > Page Attributes > Template). Pick it for whatever
 * page should list every project — simple: page title, a one-line "contact me" prompt, the
 * page's own content editor (optional), then two sections as 3-up card grids: "Shipped"
 * ([all_projects exclude_tag="coursework"] — everything NOT tagged "coursework", so an
 * untagged project defaults here) and "Coursework" ([all_projects tag="coursework"]).
 * A section with no matching posts yet just doesn't render (no empty heading).
 */

get_header();

$contact_email = jrsp_get_contact_email();
$shipped_html    = do_shortcode( '[all_projects exclude_tag="coursework"]' );
$coursework_html = do_shortcode( '[all_projects tag="coursework"]' );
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

		<?php if ( $shipped_html ) : ?>
		<h2 class="title is-3 canela-font section-title">Shipped</h2>
		<?php echo $shipped_html; ?>
		<?php endif; ?>

		<?php if ( $coursework_html ) : ?>
		<h2 class="title is-3 canela-font section-title<?= $shipped_html ? ' mt-6 pt-6' : '' ?>">Coursework & learning</h2>
		<?php echo $coursework_html; ?>
		<?php endif; ?>
		<br>
	</div>
</section>

<?php
get_footer();
