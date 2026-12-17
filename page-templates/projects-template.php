<?php
/*
Template Name: All Projects
*/

/**
 * Selectable page template (wp-admin > Page Attributes > Template). Pick it for whatever
 * page should list every project — simple: page title, a one-line "contact me" prompt, then
 * every published project as a 3-up card grid ([all_projects] shortcode), plus whatever the
 * page's own content editor has (optional).
 */

get_header();

$contact_email = jrsp_get_contact_email();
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

		<?php echo do_shortcode( '[all_projects]' ); ?>
	</div>
</section>

<?php
get_footer();
