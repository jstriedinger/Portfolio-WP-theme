<?php
/**
 * Front page: intro, project bento grid, other skills.
 */

get_header();

// Hero background is either the "Portfolio preview" video (reel_preview, an .mp4) or, when the
// "Use image background" switch (hero_use_image) is on, a photo on the right (hero_image).
// The featured image doubles as the video's poster frame while it loads.
$front_page_id = get_queried_object_id();
$use_image     = (bool) get_field( 'hero_use_image', $front_page_id );
$hero_image    = $use_image ? (int) get_field( 'hero_image', $front_page_id ) : 0;
$reel_preview  = $use_image ? '' : get_field( 'reel_preview', $front_page_id );
$reel_poster   = get_the_post_thumbnail_url( $front_page_id, 'full' );
$cv            = get_field( 'cv', $front_page_id );
$hero_intro    = get_field( 'hero_intro', $front_page_id );
$hero_name     = get_field( 'hero_name', $front_page_id ) ?: 'Jose Rafael Striedinger';
$hero_tagline  = get_field( 'hero_tagline', $front_page_id ) ?: 'Gameplay engineer and designer.';

// Reel video (ACF `reel_video`, a YouTube URL): shown instead of the Hero image, independent of
// hero_use_image. The hero's right-hand column itself never autoplays the real video (with sound) —
// it shows an ambient loop behind a "Watch reel" button that opens the real, unmuted video in the
// shared trailer modal (template-parts/video-modal.php, initVideoModal() in app.js).
// jrsp_parse_video_url() gives the bare video ID.
//
// The ambient loop is a silent `reel_loop` mp4 (same .project-video pattern as the project cards,
// template-parts/projects-bento.php) when one's set — lighter, true object-fit: cover, no extra
// player JS. Without one, it falls back to the YouTube embed itself, muted/looping/autoplaying
// with every bit of chrome it can turn off (controls, related videos, captions icon, fullscreen,
// keyboard capture) via query params — YouTube still owns the pixels, so this can't be as clean or
// as light as a real file, but it needs no exported asset to work. Either way the card is never a
// live, interactive YouTube player until the "Watch reel" click swaps in the real one, with sound.
$reel_video_url = get_field( 'reel_video', $front_page_id );
$reel_video     = $reel_video_url ? jrsp_parse_video_url( $reel_video_url ) : null;
$reel_embed_url = ( $reel_video && 'youtube' === $reel_video['platform'] )
	? 'https://www.youtube.com/embed/' . $reel_video['id'] . '?rel=0'
	: '';
$reel_loop      = $reel_embed_url ? get_field( 'reel_loop', $front_page_id ) : '';
$reel_bg_embed  = ( $reel_embed_url && ! $reel_loop )
	? 'https://www.youtube.com/embed/' . $reel_video['id']
		. '?autoplay=1&mute=1&loop=1&playlist=' . $reel_video['id']
		. '&playsinline=1&rel=0&controls=0&modestbranding=1&iv_load_policy=3&disablekb=1&fs=0'
	: '';
// Site's own featured image if set, else YouTube's own thumbnail for this video (every public
// YouTube video has one) — either way the card never has to wait on an empty box while the mp4
// loads or the YouTube embed's own player boots up.
$reel_card_poster = $reel_poster ?: ( $reel_video ? 'https://i.ytimg.com/vi/' . $reel_video['id'] . '/hqdefault.jpg' : '' );
// About me page, found by slug (the one page-about-me.php applies to) so the URL is never hardcoded.
$about_page    = get_page_by_path( 'about-me' );
$about_url     = $about_page ? get_permalink( $about_page ) : home_url( '/about-me/' );
?>

<section class="section intro pt-0 is-relative" id="top-section">
	<?php if ( $reel_preview ) : ?>
		<?php // No src here: app.js (initHeroReel) sets it from data-src on tablet/desktop only, so phones never download the reel. ?>
		<div class="intro-video is-overlay is-hidden-mobile" aria-hidden="true">
			<video muted loop playsinline preload="none" data-src="<?php echo esc_url( $reel_preview ); ?>"<?php echo $reel_poster ? ' poster="' . esc_url( $reel_poster ) . '"' : ''; ?>></video>
		</div>
	<?php endif; ?>
	<div class="container">
		<div class="columns is-vcentered is-8-widescreen">
			<div class="column <?php echo $reel_embed_url ? 'is-7' : 'is-8'; ?>">
				
				<h1 class="title is-size-0 canela-font has-text-weight-light"><?php echo esc_html( $hero_name ); ?></h1>
				<p class="subtitle is-size-3 is-size-4-mobile">
					<?php echo esc_html( $hero_tagline ); ?>
				</p>
				<?php if ( $hero_intro ) : ?>
				<p class="is-size-5 mb-5 hero-intro"><?php echo nl2br( esc_html( $hero_intro ) ); ?></p>
				<?php endif; ?>

				<div class="buttons">
					<?php if ( $cv ) : ?>
					<a class="button is-link is-rounded" href="<?php echo esc_url( $cv ); ?>" data-track="cv_download_click">
						<span>Download CV</span>
						<span class="icon"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></span>
					</a>
					<a class="button is-link is-outlined is-rounded" href="<?php echo esc_url( $about_url ); ?>">
						<span>More about me</span>
					</a>
					<?php endif; ?>
				</div>
			</div>
			<?php if ( $reel_embed_url ) : ?>
				<div class="column">
					<div class="reel-card <?php echo $reel_loop ? 'only-video' : ''; ?> is-aspect-ratio-16by9 is-clipped">
						<?php if ( $reel_card_poster ) : ?>
						<img src="<?php echo esc_url( $reel_card_poster ); ?>" alt="<?php echo esc_attr( $hero_name ); ?> reel" loading="lazy">
						<?php endif; ?>
						<?php if ( $reel_loop ) : ?>
						<video class="project-video" muted loop playsinline preload="none"<?php echo $reel_card_poster ? ' poster="' . esc_url( $reel_card_poster ) . '"' : ''; ?>>
							<source src="<?php echo esc_url( $reel_loop ); ?>" type="video/mp4">
						</video>
						<?php elseif ( $reel_bg_embed ) : ?>
						<iframe class="reel-bg-embed is-overlay" src="<?php echo esc_url( $reel_bg_embed ); ?>" title="" tabindex="-1" aria-hidden="true" allow="autoplay; encrypted-media"></iframe>
						<?php endif; ?>
						<button type="button" class="trailer-play reel-play is-overlay is-flex is-flex-direction-column is-align-items-center is-justify-content-center" data-embed="<?php echo esc_url( $reel_embed_url ); ?>" data-title="<?php echo esc_attr( $hero_name ); ?>" data-track="reel_watch" aria-label="Watch reel">
							<span class="icon is-large has-text-link"><i class="fa-solid fa-circle-play fa-4x" aria-hidden="true"></i></span>
							<span class="reel-play-label">Watch reel</span>
						</button>
					</div>
				</div>
			<?php elseif ( $hero_image ) : ?>
				<div class="column is-4">
					<?php // data-no-lazy: LiteSpeed's lazy-load placeholder would collapse this layout-critical image. ?>
					<?php echo wp_get_attachment_image( $hero_image, 'large', false, array( 'class' => 'intro-image', 'data-no-lazy' => '1', 'fetchpriority' => 'high' ) ); ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>

<section class="section" id="projects-section">
	<div class="container is-max-widescreen">
		<h2 class="title is-2 canela-font has-text-centered">Selected work</h2>
		<?php echo do_shortcode( '[selected_projects]' ); ?>

	</div>
</section>

<?php get_template_part( 'template-parts/video-modal' ); ?>

<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
<section class="section" id="page-content-section">
	<div class="container is-fullhd content">
		<?php the_content(); ?>
	</div>
</section>
<?php endwhile; endif; ?>

<?php get_footer(); ?>
