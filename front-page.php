<?php
/**
 * Front page: intro, project bento grid, other skills.
 */

get_header();

$front_page_id = get_queried_object_id();
$reel_poster   = get_the_post_thumbnail_url( $front_page_id, 'full' );
$cv            = get_field( 'cv', $front_page_id );
$hero_intro    = get_field( 'hero_intro', $front_page_id );
$hero_name     = get_field( 'hero_name', $front_page_id ) ?: 'Jose Rafael Striedinger';
$hero_tagline  = get_field( 'hero_tagline', $front_page_id ) ?: 'Gameplay engineer and designer.';

// Reel video (ACF `reel_video`, a YouTube or Vimeo URL — the only video for this card, no
// separate ambient-loop file): if not set, or the URL isn't recognized by
// jrsp_parse_video_url(), that hero column is just empty — no image fallback. The hero's
// right-hand column itself never autoplays the real video (with sound) — it shows a
// muted/looping/autoplaying embed of the same video, with every bit of chrome turned off
// (controls, related videos, captions icon, fullscreen, keyboard capture) via
// jrsp_get_reel_bg_embed_url() (functions.php — platform-specific query params), behind a
// "Watch reel" button that opens the real, unmuted video in the shared trailer modal
// (template-parts/video-modal.php, initVideoModal() in app.js).
$reel_video_url = get_field( 'reel_video', $front_page_id );
$reel_video     = $reel_video_url ? jrsp_parse_video_url( $reel_video_url ) : null;
$reel_embed_url = $reel_video
	? $reel_video['embed_url'] . ( 'youtube' === $reel_video['platform'] ? '?rel=0' : '' )
	: '';
$reel_bg_embed  = jrsp_get_reel_bg_embed_url( $reel_video );
// Site's own featured image if set, else the platform's own thumbnail for this video
// (jrsp_parse_video_url() fetches Vimeo's via its API, YouTube's is a predictable URL) —
// either way the card never has to wait on an empty box while the embed's own player boots up.
$reel_card_poster = $reel_poster ?: ( $reel_video['thumbnail'] ?? '' );
// About me page, found by slug (the one page-about-me.php applies to) so the URL is never hardcoded.
$about_page    = get_page_by_path( 'about-me' );
$about_url     = $about_page ? get_permalink( $about_page ) : home_url( '/about-me/' );

// "Selected work" is split into two independently curated sections — game work and non-game
// work — both reading `game_work_projects`/`non_game_work_projects`, which live in their own
// separate ACF group (acf-json/group_7e1f2a3b4c5d6.json, "Project Showcase"), not this page's own
// group — its location rule shows it here and on the Role Landing template
// (page-templates/role-landing-template.php), so both edit/render the exact same field shape
// without duplicating the definition. The group is split into two ACF tabs so each section's own
// heading + toggle live visually inside it rather than floating separately: the "Game work" tab
// holds `selected_projects_title`, `game_work_projects`, and the `show_more_projects_button`
// ("More game projects") toggle; the "Non-game work" tab holds `selected_projects_other_title`
// and `non_game_work_projects` only — that section is a handful of rows (kept to ~3) that always
// render in full, with no "more" link and no toggle field for it. Game-work rows are
// `{project, override, role_override, description_override}`; non-game-work rows drop
// `role_override` since that section never shows a role. See template-parts/selected-projects.php
// (full-row "game work" style) and template-parts/selected-projects-grid.php (3-column
// "non-game work" style) for the override-vs-fallback rendering logic, shared with Role Landing.
// Each section — title, rows and (for game work) its button — is wrapped in its own
// `if ( ! empty( $..._rows ) )` guard, so an empty repeater hides the whole section, title
// included, not just the rows.
$selected_projects_title       = get_field( 'selected_projects_title', $front_page_id ) ?: 'Selected game work';
$selected_projects_other_title = get_field( 'selected_projects_other_title', $front_page_id ) ?: 'Selected non-game work';
$game_work_rows                = get_field( 'game_work_projects', $front_page_id ) ?: [];
$show_more_button_game         = get_field( 'show_more_projects_button', $front_page_id );
$non_game_work_rows            = get_field( 'non_game_work_projects', $front_page_id ) ?: [];

// Third, independently optional section: small itch.io / game-jam entries, not `project`
// posts — same `game_jams` group field shape as page-templates/role-landing-template.php,
// rendered via the same template-parts/game-jam-projects.php. Skipped entirely when
// `game_jams.projects` has no rows.
$game_jams            = get_field( 'game_jams', $front_page_id );
$game_jam_rows        = $game_jams['projects'] ?? [];
$game_jams_heading    = $game_jams['heading'] ?? '';
$game_jams_subheading = $game_jams['subheading'] ?? '';
?>

<section class="section intro pt-0 is-relative" id="top-section">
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
					<div class="reel-card is-aspect-ratio-16by9 is-clipped">
						<?php if ( $reel_card_poster ) : ?>
						<img src="<?php echo esc_url( $reel_card_poster ); ?>" alt="<?php echo esc_attr( $hero_name ); ?> reel" loading="lazy">
						<?php endif; ?>
						<?php if ( $reel_bg_embed ) : ?>
						<iframe class="reel-bg-embed is-overlay" src="<?php echo esc_url( $reel_bg_embed ); ?>" title="" tabindex="-1" aria-hidden="true" allow="autoplay; encrypted-media"></iframe>
						<?php endif; ?>
						<button type="button" class="trailer-play reel-play is-overlay is-flex is-flex-direction-column is-align-items-center is-justify-content-center" data-embed="<?php echo esc_url( $reel_embed_url ); ?>" data-title="<?php echo esc_attr( $hero_name ); ?>" data-track="reel_watch" aria-label="Watch reel">
							<span class="icon is-large has-text-link"><i class="fa-solid fa-circle-play fa-4x" aria-hidden="true"></i></span>
							<span class="reel-play-label">Watch reel</span>
						</button>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php if ( ! empty( $game_work_rows ) ) : ?>
<section class="section" id="projects-section">
	<div class="container is-max-widescreen">
		<h2 class="title is-2 canela-font has-text-centered section-heading-divided"><?php echo esc_html( $selected_projects_title ); ?></h2>
		<?php
		$rows             = $game_work_rows;
		$show_more_button = $show_more_button_game;
		include get_template_directory() . '/template-parts/selected-projects.php';
		?>
	</div>
</section>
<?php endif; ?>

<?php if ( ! empty( $non_game_work_rows ) ) : ?>
<section class="section" id="projects-section-other">
	<div class="container">
		<h2 class="title is-2 canela-font has-text-centered section-heading-divided"><?php echo esc_html( $selected_projects_other_title ); ?></h2>
		<?php
		$rows = $non_game_work_rows;
		include get_template_directory() . '/template-parts/selected-projects-grid.php';
		?>
	</div>
</section>
<?php endif; ?>

<?php if ( ! empty( $game_jam_rows ) ) : ?>
<section class="section" id="game-jams-section">
	<div class="container is-max-widescreen">
		<?php if ( $game_jams_heading ) : ?>
		<h2 class="title is-2 canela-font has-text-centered mb-1"><?php echo esc_html( $game_jams_heading ); ?></h2>
		<?php endif; ?>
		<?php if ( $game_jams_subheading ) : ?>
		<div class="content game-jams-subheading has-text-centered mb-6"><?php echo $game_jams_subheading; ?></div>
		<?php endif; ?>
		<?php include get_template_directory() . '/template-parts/game-jam-projects.php'; ?>
	</div>
</section>
<?php endif; ?>

<?php get_template_part( 'template-parts/video-modal' ); ?>

<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
<section class="section" id="page-content-section">
	<div class="container is-fullhd content">
		<?php the_content(); ?>
	</div>
</section>
<?php endwhile; endif; ?>

<?php get_footer(); ?>
