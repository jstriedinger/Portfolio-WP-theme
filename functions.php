<?php
/**
 * jrsp functions and definitions
 *
 * @package get
 */

define( 'THEME_HOOK_PREFIX', 'jrsp_' );

/** Register all navigation menus */
if ( ! function_exists( 'jrsp_setup' ) ) :

	function jrsp_setup() {
		/*
		 * Let WordPress manage the document title.
		 * By adding theme support, we declare that this theme does not use a
		 * hard-coded <title> tag in the document head, and expect WordPress to
		 * provide it for us.
		 */
		add_theme_support( 'title-tag' );
		/*
		 * Enable support for Post Thumbnails on posts and pages.
		 *
		 * @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
		 */
		add_theme_support( 'post-thumbnails' );
		
		// Register navigation menus
		register_nav_menus( array(
			'primary' => esc_html__( 'Primary Menu', 'jrsp' ),
		) );
		
		/*
		 * Switch default core markup for search form, comment form, and comments
		 * to output valid HTML5.
		 */
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
			)
		);
		// Set up the WordPress core custom background feature.
		add_theme_support(
			'custom-background',
			apply_filters(
				'get_custom_background_args',
				array(
					'default-color' => 'f5f5f5',
					'default-image' => '',
				)
			)
		);
		// Add theme support for selective refresh for widgets.
		add_theme_support( 'customize-selective-refresh-widgets' );

		/**
		 * Add support for core custom logo.
		 *
		 * @link https://codex.wordpress.org/Theme_Logo
		 */
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 128,
				'width'       => 128,
				'flex-width'  => true,
				'flex-height' => true,
			)
		);
	}
endif;
add_action( 'after_setup_theme', 'jrsp_setup' );

// The favicon is the theme's own JS monogram (header.php + src/images). Drop the Customizer "Site
// Icon" tags WordPress would otherwise add to <head>, so the old uploaded icon can't override it.
remove_action( 'wp_head', 'wp_site_icon', 99 );

add_filter( 'show_admin_bar', '__return_false' );

// Include custom nav walker
require_once get_template_directory() . '/inc/class-bulma-nav-walker.php';

// Include the Site Analytics admin dashboard (reads GA4 data via the Data API)
require_once get_template_directory() . '/inc/analytics-dashboard.php';

/**
 * Enqueue scripts and styles.
 */
function jrsp_scripts() {

	wp_enqueue_style( 'main-css', get_template_directory_uri() . '/assets/main.css' );

	// Deregister the jquery version bundled with WordPress.
	wp_deregister_script( 'jquery' );

	wp_enqueue_script( 'jquery', 'https://code.jquery.com/jquery-3.6.0.min.js', array(), '3.2.1', true );
	wp_enqueue_script( 'jrsp-js', get_template_directory_uri() . '/assets/js/main.js' );
	
	// Add inline script for mobile menu toggle
	wp_add_inline_script( 'jrsp-js', '
		document.addEventListener("DOMContentLoaded", function() {
			const burger = document.querySelector(".navbar-burger");
			const nav = document.querySelector("#navbarMain");
			
			if (burger && nav) {
				burger.addEventListener("click", function() {
					burger.classList.toggle("is-active");
					nav.classList.toggle("is-active");
				});
			}
		});
	' );
	
	wp_localize_script(
		'jrsp-js',
		'jrsp_ajax',
		array(
			'ajaxurl'       => site_url() . '/wp-admin/admin-ajax.php',
			'nonce'         => wp_create_nonce( 'ajax-jrsp-nonce' ),
			// Same self-exclusion as the Clarity tag in header.php: Jose's own admin browsing,
			// and any non-production environment, never sends GA4 click events.
			'track_enabled' => ( ! current_user_can( 'administrator' ) && wp_get_environment_type() === 'production' ) ? '1' : '',
		)
	);

}
add_action( 'wp_enqueue_scripts', 'jrsp_scripts' );

/**
 * Legacy AJAX handler for the old JS-driven project grid.
 * The current grid uses the [projects_grid] shortcode (server-rendered).
 * Kept for backwards compatibility — do not remove.
 */
function get_projects() {
	if ( ! wp_verify_nonce( $_POST['nonce'], 'ajax-jrsp-nonce' ) ) {
		wp_send_json_error( 'Failed nonce check', 403 ); // received by JS as 'string'
	}
	if ( ! isset( $_POST['category'] ) ) {
		wp_send_json_error( 'Category can not be empty', 403 );
	}

	$category = sanitize_text_field( $_POST['category'] );

	$args = array(
		'post_type'      => 'project',
		'posts_per_page' => -1,
	);
	if ( $category !== '0' ) {
		$args['tag'] = $category;
	}

	$loop          = new WP_Query( $args );
	$projects_info = array();
	$success       = false;

	if ( $loop->have_posts() ) {
		$success = true;
		while ( $loop->have_posts() ) {
			$loop->the_post();

			$project_info              = array();
			$project_info['permalink'] = get_permalink();
			$project_info['id']        = get_the_ID();
			$project_info['name']      = get_the_title();
			$project_info['image']     = get_the_post_thumbnail_url( get_the_ID(), 'full' );
			$project_info['grid_dir']  = get_field( 'grid_dir' );
			array_push( $projects_info, $project_info );
		}
	}
	wp_reset_postdata();
	echo wp_json_encode(
		array(
			'success' => $success,
			'data'    => $projects_info,
		)
	);
	wp_die();
}

add_action( 'wp_ajax_nopriv_get_projects', 'get_projects' );
add_action( 'wp_ajax_get_projects', 'get_projects' );

// Projects Grid Masonry Shortcode
function projects_grid_masonry_shortcode($atts) {
	// Parse shortcode attributes
	$atts = shortcode_atts(array(
		'posts_per_page' => -1,
		'category' => '',
		'tag' => '',
	), $atts, 'projects_grid');

	// Build query arguments
	$args = array(
		'post_type' => 'project',
		'posts_per_page' => intval($atts['posts_per_page']),
		'post_status' => 'publish'
	);

	// Add category filter if specified
	if (!empty($atts['category'])) {
		$args['meta_query'] = array(
			array(
				'key' => 'category',
				'value' => $atts['category'],
				'compare' => 'LIKE'
			)
		);
	}

	// Add tag filter if specified
	if (!empty($atts['tag'])) {
		$args['tag'] = $atts['tag'];
	}

	$projects = get_posts($args);

	// A row needs artwork, so drop anything without a thumbnail.
	$projects = array_values( array_filter( $projects, function ( $project ) {
		return (bool) get_the_post_thumbnail_url( $project->ID, 'large' );
	} ) );

	if (empty($projects)) {
		ob_start();
		include get_template_directory() . '/template-parts/projects-empty.php';
		return ob_get_clean();
	}

	// Rendering lives in template-parts/projects-bento.php, which reads $projects.
	ob_start();
	include get_template_directory() . '/template-parts/projects-bento.php';
	return ob_get_clean();
}
add_shortcode('projects_grid', 'projects_grid_masonry_shortcode');

// Compact Projects Grid Shortcode — vertical cards, several per row.
// Same underlying project data as [projects_grid]; only the rendered
// template differs. Tag-driven: point this at a different tag than
// [projects_grid] so a project only ever shows up in one of the two.
function projects_grid_small_shortcode($atts) {
	$atts = shortcode_atts(array(
		'posts_per_page' => -1,
		'category' => '',
		'tag' => '',
	), $atts, 'projects_grid_small');

	$args = array(
		'post_type' => 'project',
		'posts_per_page' => intval($atts['posts_per_page']),
		'post_status' => 'publish'
	);

	if (!empty($atts['category'])) {
		$args['meta_query'] = array(
			array(
				'key' => 'category',
				'value' => $atts['category'],
				'compare' => 'LIKE'
			)
		);
	}

	if (!empty($atts['tag'])) {
		$args['tag'] = $atts['tag'];
	}

	$projects = get_posts($args);

	// A card needs artwork, so drop anything without a thumbnail.
	$projects = array_values( array_filter( $projects, function ( $project ) {
		return (bool) get_the_post_thumbnail_url( $project->ID, 'large' );
	} ) );

	if (empty($projects)) {
		return '';
	}

	// Rendering lives in template-parts/projects-list.php, which reads $projects.
	ob_start();
	include get_template_directory() . '/template-parts/projects-list.php';
	return ob_get_clean();
}
add_shortcode('projects_grid_small', 'projects_grid_small_shortcode');

// Blog Posts Shortcode
function blog_posts_shortcode($atts) {
    // Set default attributes
    $atts = shortcode_atts(array(
        'posts_per_page' => -1,
        'orderby' => 'date',
        'order' => 'DESC',
        'category' => '',
        'class' => 'masonry-grid blog-grid'
    ), $atts);

    // Query for blog posts
    $blog_posts = new WP_Query(array(
        'post_type' => 'post',
        'posts_per_page' => intval($atts['posts_per_page']),
        'post_status' => 'publish',
        'orderby' => $atts['orderby'],
        'order' => $atts['order'],
        'category_name' => $atts['category']
    ));

    // Rendering lives in template-parts/blog-posts.php, which reads $blog_posts and $atts.
    ob_start();
    include get_template_directory() . '/template-parts/blog-posts.php';
    return ob_get_clean();
}
add_shortcode('blog_posts', 'blog_posts_shortcode');

function jrsp_parse_video_url( $url ) {
    $id       = '';
    $platform = '';

    if ( preg_match( '/youtube\.com\/watch\?v=([^&]+)/', $url, $m ) ||
         preg_match( '/youtu\.be\/([^?]+)/', $url, $m ) ||
         preg_match( '/youtube\.com\/embed\/([^?]+)/', $url, $m ) ) {
        $platform = 'youtube';
        $id       = $m[1];
    } elseif ( preg_match( '/(?:vimeo\.com\/video\/|player\.vimeo\.com\/video\/|vimeo\.com\/)(\d+)/', $url, $m ) ) {
        $platform = 'vimeo';
        $id       = $m[1];
    }

    if ( ! $id ) {
        return null;
    }

    if ( $platform === 'youtube' ) {
        return array(
            'platform'  => 'youtube',
            'id'        => $id,
            'thumbnail' => "https://img.youtube.com/vi/{$id}/maxresdefault.jpg",
            'embed_url' => "https://www.youtube.com/embed/{$id}",
        );
    }

    $cache_key = 'vimeo_thumb_' . $id;
    $thumbnail = get_transient( $cache_key );

    if ( ! $thumbnail ) {
        $response = wp_remote_get( "https://vimeo.com/api/v2/video/{$id}.json" );
        if ( ! is_wp_error( $response ) ) {
            $data      = json_decode( wp_remote_retrieve_body( $response ), true );
            $thumbnail = $data[0]['thumbnail_large'] ?? '';
            if ( $thumbnail ) {
                set_transient( $cache_key, $thumbnail, WEEK_IN_SECONDS );
            }
        }
    }

    return array(
        'platform'  => 'vimeo',
        'id'        => $id,
        'thumbnail' => $thumbnail ?: '',
        'embed_url' => "https://player.vimeo.com/video/{$id}",
    );
}

// Finds whichever published page has the "All Projects" template (page-templates/projects-template.php)
// assigned in wp-admin, so the "More projects" button (selected-projects.php) doesn't need its URL
// hardcoded or kept in sync by hand. Falls back to /projects if no page has the template yet.
function jrsp_get_projects_page_url() {
	static $url = null;

	if ( null === $url ) {
		$pages = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_key'       => '_wp_page_template',
			'meta_value'     => 'page-templates/projects-template.php',
		) );

		$url = $pages ? get_permalink( $pages[0] ) : home_url( '/projects' );
	}

	return $url;
}

// Reads the About page's `contact_email` ACF field (acf-json/group_6a0b1c2d3e4f5.json, page ID 9)
// from wherever it's needed — avoids hardcoding the address or duplicating the field elsewhere.
function jrsp_get_contact_email() {
	static $email = null;

	if ( null === $email ) {
		$about_page = get_page_by_path( 'about-me' );
		$email      = $about_page ? get_field( 'contact_email', $about_page->ID ) : '';
	}

	return $email;
}

// Projects Showcase Shortcode
function projects_showcase_shortcode( $atts ) {
	$atts = shortcode_atts( array(
		'posts_per_page' => -1,
	), $atts, 'projects_showcase' );

	$projects = get_posts( array(
		'post_type'      => 'project',
		'posts_per_page' => intval( $atts['posts_per_page'] ),
		'post_status'    => 'publish',
		'tag'            => 'featured',
	) );

	if ( empty( $projects ) ) {
		ob_start();
		include get_template_directory() . '/template-parts/projects-empty.php';
		return ob_get_clean();
	}

	ob_start();
	include get_template_directory() . '/template-parts/projects-showcase.php';
	return ob_get_clean();
}
add_shortcode( 'projects_showcase', 'projects_showcase_shortcode' );

// Selected Projects Shortcode — front-page-only, curated list + order from the
// front page's ACF `selected_projects` relationship field (return_format: object).
function selected_projects_shortcode( $atts ) {
	$projects = get_field( 'selected_projects', get_queried_object_id() );

	if ( empty( $projects ) ) {
		return '';
	}

	ob_start();
	include get_template_directory() . '/template-parts/selected-projects.php';
	return ob_get_clean();
}
add_shortcode( 'selected_projects', 'selected_projects_shortcode' );

// All Projects Shortcode — every published project, optionally filtered by `tag` or
// narrowed by `exclude_tag` (comma-separated for more than one — e.g. the /projects page's
// "Shipped games" section is everything NOT tagged "coursework" or "other" — untagged
// projects default to Shipped games, only one of those explicit tags moves a project out
// of it), in the same manual drag-order (menu_order, via the Post Types Order plugin) used
// for single-project prev/next. `columns` (2 or 3, default 3) sets the card grid's desktop
// column count — the /projects page's "Other projects" section uses 2 since it's a small,
// single-project category for now (ARKDE).
// Used by page-templates/projects-template.php (/projects).
function all_projects_shortcode( $atts ) {
	$atts = shortcode_atts( array(
		'tag'         => '',
		'exclude_tag' => '',
		'columns'     => 3,
	), $atts, 'all_projects' );

	$columns = (int) $atts['columns'] === 2 ? 2 : 3;

	$args = array(
		'post_type'      => 'project',
		'posts_per_page' => -1,
		'post_status'    => 'publish',
		'orderby'        => 'menu_order',
		'order'          => 'ASC',
	);

	if ( ! empty( $atts['tag'] ) ) {
		$args['tag'] = $atts['tag'];
	}

	if ( ! empty( $atts['exclude_tag'] ) ) {
		$args['tax_query'] = array( array(
			'taxonomy' => 'post_tag',
			'field'    => 'slug',
			'terms'    => array_map( 'trim', explode( ',', $atts['exclude_tag'] ) ),
			'operator' => 'NOT IN',
		) );
	}

	$projects = get_posts( $args );

	if ( empty( $projects ) ) {
		// A tag-filtered/excluded call (one of the /projects page's sections) just renders
		// nothing while that tag has no posts yet, rather than showing "No projects found"
		// per section — only the unfiltered, whole-site-empty case shows that placeholder.
		if ( ! empty( $atts['tag'] ) || ! empty( $atts['exclude_tag'] ) ) {
			return '';
		}
		ob_start();
		include get_template_directory() . '/template-parts/projects-empty.php';
		return ob_get_clean();
	}

	ob_start();
	include get_template_directory() . '/template-parts/projects-all.php';
	return ob_get_clean();
}
add_shortcode( 'all_projects', 'all_projects_shortcode' );

// Coursework Items Shortcode — flattens the `coursework_items` repeater (acf-json/
// group_6f1a2b3c4d5e6.json) on whichever published page uses the Coursework template
// into individual cards for the /projects page's Coursework section. These cards come
// from that one page, not from `project` posts — see page-templates/coursework-template.php
// for why. Each card links to an anchor (#section_id) on that page.
function coursework_items_shortcode( $atts ) {
	$pages = get_posts( array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'meta_key'       => '_wp_page_template',
		'meta_value'     => 'page-templates/coursework-template.php',
	) );

	if ( empty( $pages ) ) {
		return '';
	}

	$page_id  = $pages[0]->ID;
	$page_url = get_permalink( $page_id );
	$items    = get_field( 'coursework_items', $page_id ) ?: [];

	if ( empty( $items ) ) {
		return '';
	}

	ob_start();
	include get_template_directory() . '/template-parts/coursework-items.php';
	return ob_get_clean();
}
add_shortcode( 'coursework_items', 'coursework_items_shortcode' );



