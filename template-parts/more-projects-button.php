<?php
/**
 * Shared trailing "More projects" button — reads $show_more_button (a true/false ACF field,
 * one per section so each can be toggled independently: `show_more_projects_button` for the
 * front page's game-work section, `show_more_projects_button_other` for non-game work).
 * Href is jrsp_get_projects_page_url() (functions.php) — the page with the "All Projects"
 * template assigned, not a hardcoded /projects.
 * Used by selected-projects.php and selected-projects-grid.php.
 */
?>
<?php if ( $show_more_button ) : ?>
<div class="has-text-centered mt-6">
	<a class="button is-link is-rounded is-outlined" href="<?= esc_url( jrsp_get_projects_page_url() ) ?>">
		<span>More projects</span>
		<span class="icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
	</a>
</div>
<?php endif; ?>
