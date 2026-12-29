<?php
/*
Template Name: Role Landing
*/

/**
 * Selectable page template (wp-admin > Page Attributes > Template). For a job-specific
 * landing page pitched at one audience (e.g. "as a game designer" vs "as an engineer").
 * Deliberately a near-exact copy of front-page.php — same hero (name, tagline, intro, CV,
 * reel), same "Selected work" layout, same page-content section at the bottom — so a
 * recruiter landing here gets the same experience as the front page, just re-pitched. Every
 * hero field below has the identical name to its front-page.php counterpart (`hero_name`,
 * `hero_tagline`, `cv`, `hero_intro`, `reel_video`) but is its own ACF value on
 * this page (acf-json/group_7a1e2d3c4b5a6.json, scoped via `post_template` to this template)
 * — ACF fields don't fall back across pages/posts, so the same reel video (or a different CV,
 * tagline, etc.) has to be set again here. No image fallback either — the hero always tries
 * the reel (`reel_video`'s "Watch reel" card); if that's not set, that column is just empty.
 *
 * The projects sections are identical to the front page's, by design: both this template and
 * front-page.php read the same `selected_projects_title`/`game_work_projects`/
 * `selected_projects_other_title`/`non_game_work_projects` fields, which aren't defined on this
 * template's own group or the front page's — they live in their own separate ACF group
 * (acf-json/group_7e1f2a3b4c5d6.json, "Project Showcase"), whose location rule shows it on both
 * templates, so editing the field shape updates both at once — this page just has its own values
 * for them, same as the hero fields below. That group is split into two ACF tabs ("Game work" /
 * "Non-game work") so each section's own heading + toggle live visually inside it instead of
 * floating separately: the "Game work" tab holds `selected_projects_title`, `game_work_projects`,
 * and the `show_more_projects_button` ("More game projects") toggle; the "Non-game work" tab
 * holds `selected_projects_other_title` and `non_game_work_projects` only — that section is a
 * handful of rows (kept to ~3) that always render in full, with no "more" link and no toggle
 * field for it. Game-work rows are `{project (Post Object), override, role_override,
 * description_override}`; non-game-work rows drop `role_override` (that section never shows a
 * role) — override only takes effect when `override` is on, falling back to that project's own
 * Preview role/body otherwise. Rendered via the same template-parts/selected-projects.php
 * (full-row style, "game work") and template-parts/selected-projects-grid.php (3-column style,
 * "non-game work") front-page.php uses, so a change to either template's markup applies
 * everywhere automatically. Each section — title, rows and (for game work) its button — is
 * wrapped in its own `if ( ! empty( $..._rows ) )` guard, so an empty repeater hides the whole
 * section, title included, not just the rows.
 *
 * A third, independently optional section follows both: `game_jams` (ACF group — heading
 * (text), subheading (wysiwyg, basic toolbar — so "itch.io" can be linked out to a profile),
 * and a `projects` repeater of `{image, title, link}`), for small itch.io entries — not
 * `project` posts, so not reusable via the sections above. Rendered via
 * template-parts/game-jam-projects.php (whole-card links, no tags/description/button). Skipped
 * entirely when `game_jams.projects` has no rows. This section is Role-Landing-only, not on the
 * front page.
 */

get_header();

$page_id       = get_queried_object_id();
$reel_poster   = get_the_post_thumbnail_url( $page_id, 'full' );
$cv            = get_field( 'cv', $page_id );
$hero_intro    = get_field( 'hero_intro', $page_id );
$hero_name     = get_field( 'hero_name', $page_id ) ?: 'Jose Rafael Striedinger';
$hero_tagline  = get_field( 'hero_tagline', $page_id ) ?: 'Gameplay engineer and designer.';

// Reel video (YouTube or Vimeo): same logic/markup as front-page.php — see that file's own
// comment for why.
$reel_video_url = get_field( 'reel_video', $page_id );
$reel_video     = $reel_video_url ? jrsp_parse_video_url( $reel_video_url ) : null;
$reel_embed_url = $reel_video
	? $reel_video['embed_url'] . ( 'youtube' === $reel_video['platform'] ? '?rel=0' : '' )
	: '';
$reel_bg_embed  = jrsp_get_reel_bg_embed_url( $reel_video );
$reel_card_poster = $reel_poster ?: ( $reel_video['thumbnail'] ?? '' );

$about_page = get_page_by_path( 'about-me' );
$about_url  = $about_page ? get_permalink( $about_page ) : home_url( '/about-me/' );

$selected_projects_title = get_field( 'selected_projects_title', $page_id ) ?: 'Selected game work';
$game_work_rows           = get_field( 'game_work_projects', $page_id ) ?: [];
$show_more_button_game    = get_field( 'show_more_projects_button', $page_id );

// Second, independently optional section: see the file doc comment above.
$selected_projects_other_title = get_field( 'selected_projects_other_title', $page_id ) ?: 'Selected non-game work';
$non_game_work_rows            = get_field( 'non_game_work_projects', $page_id ) ?: [];

// Third, independently optional section: see the file doc comment above.
$game_jams             = get_field( 'game_jams', $page_id );
$game_jam_rows         = $game_jams['projects'] ?? [];
$game_jams_heading     = $game_jams['heading'] ?? '';
$game_jams_subheading  = $game_jams['subheading'] ?? '';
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
<section class="section" id="projects-section-grid">
	<div class="container is-max-widescreen">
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
