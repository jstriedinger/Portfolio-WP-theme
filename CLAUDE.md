# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Jose Striedinger's personal portfolio site — a custom WordPress theme. Its main job is supporting his job search: showcasing engineering/design project work and giving recruiters/hiring managers a page to land on. Tracking (Microsoft Clarity) and job-specific landing pages exist for that reason — when in doubt about a feature's purpose, "does this help an application land a callback" is the lens.

## Commands

```bash
npm run dev    # Webpack watch + BrowserSync at http://127.0.0.1:3000 (proxies https://jstriedinger.local/)
npm run prod   # Production Webpack build
npm run scss   # Standalone SCSS watch (rarely needed — webpack dev covers this)
```

No manual refresh needed during dev — BrowserSync auto-reloads on any `.php` file change.

Deploy: `.github/workflows/deploy.yml`, manual `workflow_dispatch` only (does **not** run on push) — `gh workflow run deploy.yml --ref master` to ship `master` to Hostinger via rsync after a push.

## Architecture

Custom WordPress theme, no separate plugin — all shortcodes, AJAX handlers, and enqueue logic live in `functions.php`.

### Folder map

- `functions.php` — shortcodes, AJAX, enqueue, theme setup. The only PHP logic hub; no plugin.
- `header.php` / `footer.php` — site chrome, loading overlay, Clarity tracking tag (gated — see Tracking below)
- `front-page.php`, `page.php`, `page-about-me.php`, `single.php`, `single-project.php`, `404.php`, `index.php` — WP template hierarchy entries
- `page-templates/` — selectable page templates (`blog-template.php`, `projects-template.php`, `coursework-template.php`, `role-landing-template.php`)
- `template-parts/` — included partials: `projects-bento.php`, `projects-list.php`, `projects-all.php`, `projects-showcase.php`, `projects-empty.php`, `selected-projects.php` (shared "game work" rows, includes its own trailing "More game projects" button), `selected-projects-grid.php` (shared "non-game work" grid, no trailing button), `game-jam-projects.php`, `coursework-items.php`, `blog-posts.php`, `video-modal.php`
- `inc/class-bulma-nav-walker.php` — custom `Walker_Nav_Menu` so wp_nav_menu output matches Bulma's `navbar-item`/`navbar-dropdown` markup
- `acf-json/` — ACF field group definitions, version-controlled (sync in wp-admin if it drifts from the DB)
- `src/js/app.js` — single JS entry (see JS section below)
- `src/sass/` — SCSS source (see SCSS section below)
- `assets/` — **build output only** (`js/main.js`, `main.css`, `webfonts/`). Never hand-edit; `npm run dev`/`prod` regenerates it and wipes it first.

### Build pipeline

- Entry: `src/js/app.js` + `src/sass/index.scss`
- Output: `assets/js/main.js` + `assets/main.css`
- Bulma is imported selectively in `src/sass/index.scss` (only needed components) with CSS variable overrides via `@forward ... with ()`
- Fonts are copied from `src/fonts/` → `assets/webfonts/`
- jQuery is loaded externally (CDN) and declared as a webpack external — do not bundle it

### Custom post type: `project`

Filtered by WordPress tags (not categories). All metadata comes from ACF (`get_fields()`). ACF field definitions are version-controlled in `acf-json/`.

**`preview` group** (drives the front-page project cards):
- `preview_video` — mp4 URL; plays on hover (`has-video`)
- `preview_role`, `preview_tech` — row text; `preview_tech` is a multi-select of devicon slugs (`unity-plain`, `unrealengine-original`, `javascript-plain`, `php-plain`)
- `preview_accolades` — repeater of `{image, text}`. The image shows beside the title on the front-page `[projects_grid]` rows and above it on the project page (as before); the text additionally renders as a glowing award badge on the "Selected game/non-game work" rows (see below) — an entry with no text just skips that badge
- `external_link` — overrides the card `<a>` href
- `without_link` — renders card with no anchor at all
- `preview_body` (wysiwyg), `preview_tags` (repeater of freeform text) — used only by the "Selected work" rows (see below), not by `[projects_grid]`/`[projects_grid_small]`

**Single project page** (`single-project.php`) fields: `summary`, `links` (repeater of platform URLs — Steam/Epic/itch.io detected by URL string), `video_trailer` (oEmbed), `video_trailer_mode` (select, `normal`/`background`, default `normal` — only matters when `video_trailer` is set), `page_sections` (repeater of `{section_id, label, children}` — drives the "On this page" sidebar nav, Bulma's `menu` component; see below). Feature-column fallback order: `video_trailer` → `preview.preview_video` (mp4) → featured image (there used to be a fourth fallback, a `gif_preview` image field, between those last two — removed once an audit found zero projects, published or draft, had ever set it). `video_trailer_mode = background` only changes how the trailer itself renders, not that order: same muted/looped/chrome-off embed as the front page's hero reel (`reel_video`, below), but with no separate "watch" overlay button — the whole card is the click target, toggling play/pause in place via the YouTube IFrame postMessage API (`initProjectTrailerToggle()`, `app.js`; the embed's `src` carries `enablejsapi=1` for this, no need to load the full `iframe_api.js`). Only wired up for YouTube — a Vimeo trailer set to `background` just falls back to `normal` since there's no established muted-loop pattern for Vimeo here. Reads the field's raw URL via `get_field( 'video_trailer', get_the_ID(), false )` rather than `get_fields()`'s formatted oEmbed HTML, since it needs the bare video ID (`jrsp_parse_video_url()`) to build the autoplay/mute/loop query string by hand — same reason `front-page.php`'s `reel_video` does it this way, below.

**Discipline tabs** (single-project.php): not an ACF field — `parse_blocks(post_content)` scans for top-level `core/group` blocks whose HTML anchor is `engineering` or `design`. Two matches → Bulma `.tabs` bar, JS shows one panel at a time; one or none → plain content, no tabs.

**Prev/next project**: ordered by `menu_order` (via the Post Types Order plugin's manual drag-order in wp-admin), **not** publish date — don't "fix" this to `date`/`DESC` without checking that's actually wanted.

**Front page** (`front-page.php`) ACF fields: `cv` (download link), `hero_intro`, `hero_name`, `hero_tagline`, `reel_video` (a YouTube **or Vimeo** URL — the only thing driving the hero's right-hand column; no image fallback, and if it's not set or unrecognized that column is just empty). There used to be a `hero_use_image`/`hero_image` pair for a static photo, and a `reel_preview` ("Portfolio preview") mp4-upload field for a full-bleed background video — both removed once the reel moved fully to an embed (`reel_video`) and stopped needing a locally-hosted mp4 at all. `reel_video` renders as a muted, looping, autoplaying embed when set. `jrsp_parse_video_url()` (`functions.php`, also used by the trailer embed on `[projects_grid]` rows, by the "Selected work" rows, and by `single-project.php`'s `video_trailer`) detects the platform (YouTube or Vimeo) and extracts the video ID, returning a normalized `{platform, id, thumbnail, embed_url}` either way — Vimeo's thumbnail comes from its own oEmbed-ish `api/v2/video/{id}.json` endpoint (cached a week via transient), YouTube's is a predictable `img.youtube.com` URL, no API call needed. The hero reel's own muted/looped/chrome-off "ambient" embed (behind the "Watch reel" button) is built by `jrsp_get_reel_bg_embed_url()` (`functions.php`) from that same parsed video — YouTube and Vimeo need different query params for the same effect (Vimeo has a single `background=1` flag that implies autoplay/mute/loop; YouTube needs each spelled out) — used identically by `front-page.php` and `page-templates/role-landing-template.php`, so a platform fix only has to happen once.

The front page's "Selected work" is split into two independently curated sections — `game_work_projects` and `non_game_work_projects` — that are **not** defined on the front page's own group at all. Both (plus their section titles and the game-work button toggle, see below) live in their own separate ACF group, "Project Showcase" (`acf-json/group_7e1f2a3b4c5d6.json`, DB post 1370), whose `location` rule is two OR'd conditions — `page_type == front_page` and `post_template == page-templates/role-landing-template.php` — so this one group shows up as its own metabox directly on both the front page's edit screen and any Role Landing page's edit screen, with no duplication and no clone mechanism. Editing a row on either screen writes to the same `game_work_projects`/`non_game_work_projects` postmeta either way. This is why the fields are defined once but editable (and independently populated per page) on both the front page and any Role Landing page — see "Role landing pages" below for why this exists: both templates need the *exact same* field shape (title + project rows + override + role/description overrides + toggle), just different instance data per page.

Each game-work repeater row is `{project (Post Object, `project` CPT), override (true/false), role_override (text), description_override (wysiwyg)}` — `role_override`/`description_override` only show in wp-admin (via sub-field `conditional_logic`) when that row's `override` is checked, and only take effect in rendering when checked *and* non-empty; otherwise the project's own `preview_role`/`preview_body` is used. The non-game-work repeater's row shape is the same minus `role_override` — that section never shows a role at all, so there's no override field for it (not just an unrendered one). See `template-parts/selected-projects.php` (full-row "game work" style) and `template-parts/selected-projects-grid.php` (3-column "non-game work" style, override affects `description_override`/`preview_desc` only) for the fallback logic, both shared verbatim between `front-page.php` and `page-templates/role-landing-template.php`.

The "Project Showcase" group's fields are split into two ACF Tab fields — "Game work" and "Non-game work" — purely for wp-admin organization: a Tab field doesn't change how `get_field()` resolves anything, it just makes every field after it (until the next tab) render in that tab in the UI. Each tab holds everything that section needs, top to bottom: its own editable heading, its repeater, and (game work only) its button toggle — so the whole section reads as one grouped thing in wp-admin instead of a repeater with unrelated-looking fields floating elsewhere. "Game work" tab: `selected_projects_title` (text, default "Selected game work") → `game_work_projects` → `show_more_projects_button` ("Show 'More game projects' button", default on). "Non-game work" tab: `selected_projects_other_title` (text, default "Selected non-game work") → `non_game_work_projects` — deliberately **no** button toggle here; that section is meant to stay a handful of rows (~3) that always render in full, with no "more" link at all. Both title fields used to live on each page's own group (front page) or not exist at all (Role Landing's game-work heading was hardcoded text) — moved/added here for the same reason as the repeaters: one definition, independently populated per page. Each section — title, rows, and (game work) button — is wrapped in a single `if ( ! empty( $..._rows ) )` guard in both templates, so an empty repeater hides the whole section, title included, not just the rows. A third, independently optional section follows both: `game_jams` (group field — heading, subheading, `projects` repeater of `{image, title, link}` — same shape as the Role Landing template's own `game_jams`, see below, but **not** in the shared group — each page's `game_jams` is its own independently-duplicated field, unlike the title/repeater/toggle fields above), for small itch.io entries that aren't `project` posts at all; skipped entirely when `game_jams.projects` has no rows.

### Front-page project grids

The front page's "Selected game work" section (and Role Landing's identical one) is **not** a shortcode — `front-page.php`/`page-templates/role-landing-template.php` read `game_work_projects` directly and `include template-parts/selected-projects.php` (reads `$rows`, the repeater array, and `$show_more_button`). Renders curated projects in the picked order, one full-width row per project — title, then one line of role/tech/`preview_tags` text ("|"-separated, role bold+italic, rest plain — deliberately not pills, which would read the same as the button below), then any `preview_accolades` with a Text value as glowing award badges (`.award-badge` — a pure-CSS rotating `conic-gradient` ring in gold tones, `@property --glow-angle` animated, no JS, no separate blur/glow layer; a deliberate exception to the "no gradients/glows" rule below, scoped to this one element only), then the rich-text body (`description_override` when that row's `override` is on and non-empty, else the project's own `preview_body` — paragraph + bullets either way), then a "Read more" button. `preview_accolades` with an Image also overlay the media's bottom-left corner (`.showcase-media-awards`, desktop-only, flex row capped at 150px/image, shrinks to fit rather than wrapping — note these images sit inside `.showcase-media`, so they need `position: static` to escape that container's `img { position: absolute; inset: 0; }` rule, which otherwise takes them out of flow and collapses them). The whole block ends with an optional "More game projects" button, inlined directly in `selected-projects.php` (not a separate shared partial — it's the only caller now), toggled per-page via `$show_more_button`, which each page sets from `show_more_projects_button` (lives in the shared "Project Showcase" group's "Game work" tab, see above) before the include. When shown, its href is `jrsp_get_projects_page_url()` (`functions.php`) — it finds whichever published page has the "All Projects" template assigned (see below) rather than a hardcoded `/projects`, falling back to `/projects` if no page has that template yet. Shares the `.projects-rows` media markup (image + optional hover video + optional trailer play button) with `[projects_grid]` so the same JS/CSS apply. The whole section (title included) only renders if `game_work_projects` has rows.

The "Selected non-game work" section (front page and Role Landing, same field/template) reads `non_game_work_projects` and `include`s `template-parts/selected-projects-grid.php` instead: a simpler 3-column grid — media, title, then a short description only (override's `description_override` if set, else `preview_desc`) — deliberately no role/tech/tags/accolades/button, and no trailing "more" button either: this section is meant to stay a short, always-fully-shown list (~3 rows). Same as game work, the whole section (title included) only renders if `non_game_work_projects` has rows.

`[projects_grid]` (tag-driven, not curated) renders `template-parts/projects-bento.php`: the same row shape as the game-work rows but with `preview_desc` (one short paragraph, no bullets) and a "View project" button instead. `[projects_grid_small]` renders `template-parts/projects-list.php` ("More projects", Bulma `.columns`) — still available as a shortcode, just no longer called from the front page. `[projects_showcase]` renders `template-parts/projects-showcase.php` (used on the About page), pulling posts tagged `featured`; falls back to `template-parts/projects-empty.php` if none. All server-rendered; there is no JS layout.

### /projects page

`page-templates/projects-template.php` ("All Projects" — selectable in wp-admin > Page Attributes > Template, same pattern as `blog-template.php`; pick it for whatever page is meant to be `/projects`) is deliberately minimal: page title, a one-line "Interested? Contact me at …" prompt (only shown if `jrsp_get_contact_email()` — the About page's `contact_email` ACF field, read from wherever it's needed rather than duplicated — returns something; the address is run through core's `antispambot()`, not hardcoded or linked, so it still displays normally but isn't plain-text in the HTML source for scrapers), the page's own editor content if any, then three sections (`section-title` class, same bottom-divider style as the front page's "Selected work" heading), each only rendering if it has something to show:
- **"Shipped games"** — `[all_projects exclude_tag="coursework,other"]`, every `project` post *not* tagged `coursework` or `other`, so an untagged project defaults here rather than disappearing. `[all_projects]` also takes a plain `tag` attribute (same `get_posts()` `tag` arg as `[projects_grid]`/`[projects_grid_small]`); `exclude_tag` instead builds a `tax_query` with `operator: NOT IN` (core's `get_posts()` has no built-in "tag slug not in" query var) — comma-separate more than one tag to exclude (`all_projects_shortcode()` explodes it into an array). With neither `tag` nor `exclude_tag` it queries *every* published project in menu_order (the same manual drag-order used for single-project prev/next — not date). A filtered call with zero matches returns an empty string, not the "No projects found" placeholder (that's only for the unfiltered, whole-site-empty case), so an empty section just doesn't appear. Renders `template-parts/projects-all.php`: simple Bulma `.columns` cards, 3-up by default — media only (image, or its hover-preview video) is a link, title and the `.selected-project-tags` role/tech/tags line (same treatment/CSS as the "Selected game work" rows) are plain text. No description, accolades or button.
- **"Other projects"** — `[all_projects tag="other" columns="2"]`, projects explicitly tagged `other` (currently just ARKDE — tag it yourself in wp-admin, same as `coursework`/`shipped`). The `columns` attribute (2 or 3, default 3) sets `projects-all.php`'s desktop column span (`is-4-desktop` vs `is-6-desktop`) — 2-up here since this is a small, single-project category for now and a 3-up grid would leave obvious empty space.
- **"Course and learning"** — `[coursework_items]`, which does **not** query `project` posts at all. School/coursework work doesn't get its own `project` post per assignment (that CPT's fields — video trailer, platform links, accolades, prev/next ordering — are built for one shipped project and would mostly sit empty for a pile of small schoolwork). Instead there's one page on `page-templates/coursework-template.php` ("Coursework" in Page Attributes > Template) with its own `coursework_items` repeater (`title`, `image`, `section_id`; `acf-json/group_6f1a2b3c4d5e6.json`, scoped via `post_template` location rule to that template — same pattern as the Blog template's own field group). That page's own content is a single write-up with one HTML-anchored block (Gutenberg: Advanced > HTML anchor) per item; each repeater row's `section_id` matches one of those anchors. `coursework_items_shortcode()` (`functions.php`) finds the one published page using that template, reads its repeater, and renders `template-parts/coursework-items.php`: the same `.showcase-card`/`.showcase-media` card markup as Shipped games' cards but image + title only (no tags line — a coursework item isn't a project with its own credits), each card linking to `{that page's permalink}#{section_id}` instead of to its own post.

**Coursework page's own sidebar nav**: `page-templates/coursework-template.php` itself lays out content in a real two-column grid — content column, then a sticky "On this page" nav column (desktop only), auto-built from the *same* `coursework_items` repeater (title → link label, section_id → anchor) rather than a separate nav field, so there's one data source to keep in sync, not two. Positioning is deliberately **not** single-project.php's `.project-sidebar` mechanism (which floats in the left margin outside its container via JS-computed `left`/`top`, for a page that has margin room to float into) — the Coursework page is a normal two-column layout, so its `.coursework-sidebar-col` (`src/sass/index.scss`) uses plain CSS `position: sticky` with `align-self: flex-start` on the column (Bulma's `.columns` stretches columns to equal height by default, which breaks sticky without it). Active-link highlighting reuses `initSectionScrollSpy()` (`src/js/app.js`), generalized to take a sidebar element id (defaults to `project-sidebar`) so it can also run against `coursework-sidebar` without touching single-project.php's behavior.

**"On this page" markup is Bulma's own `menu` component** (`@forward "bulma/sass/components/menu"`, added specifically for this — not in the Bulma module table below until this note is folded in there): `<aside class="menu project-sidebar is-hidden-touch">`/`<aside class="menu coursework-sidebar">`, each `<p class="menu-label">On this page</p>` + `<ul class="menu-list">` with a nested `<ul>` per `page_sections` child (single-project.php only — Coursework's nav is always flat). Bulma's own `.is-active` class marks the current link (set by `initSectionScrollSpy()`); a custom `.has-active-child` (not a Bulma class) marks a parent whose nested child is active. Colors are overridden in `_theme-dark.scss` under `.menu-label`/`.menu-list a` (muted label, `$dk-ink` text, transparent background, a sand-tinted pill on hover/active) rather than through Bulma's own HSL-derived menu variables (`--bulma-scheme-h/s`, `--bulma-text-l`) — this theme never sets those decomposed inputs (it sets final hex properties like `--bulma-text` directly instead, same as everywhere else), so unstyled menu items fell back to Bulma's own light-scheme defaults (near-white pills, faint text) rather than anything in this theme's actual palette; setting the real `color`/`background-color` properties, per the Bulma gotchas note below, was simpler than reverse-engineering the HSL inputs to match.

### Role landing pages

`page-templates/role-landing-template.php` ("Role Landing" in Page Attributes > Template) — for a job-specific landing page pitched at one audience (e.g. "as a game designer" vs. "as an engineer"). Deliberately a near-exact copy of `front-page.php`: same hero (`hero_name`, `hero_tagline`, `hero_intro`, `cv`, `reel_video` — identical field *names* to the front page's own "Pag principal" group, but each page's own ACF values, since ACF fields don't fall back across posts; set the CV/tagline/reel again here even if it's the same reel), same page-content section at the bottom (neither page has an image fallback for the hero's right-hand column — see the front page's own field note above).

The projects sections are not just visually identical to the front page's — they're the **exact same fields and templates**. Nothing for either section — not `selected_projects_title`/`game_work_projects`/`show_more_projects_button` nor `selected_projects_other_title`/`non_game_work_projects` — is defined in this template's own group (`acf-json/group_7a1e2d3c4b5a6.json`) at all; all of it lives in the separate "Project Showcase" group (see the front page's own field note above), whose location rule shows it on this template too, so the same metabox/fields appear here independently populated, no duplicated definition. This template used to have its own `role_landing_grid_heading` field for the non-game-work title (and no field at all for the game-work title, which was hardcoded "Selected game work" text) — both replaced by the shared `selected_projects_other_title`/`selected_projects_title` fields once those moved into the shared group too, so this page's own custom non-game-work heading was migrated across rather than lost. `game_work_projects` renders via `template-parts/selected-projects.php` (full-row style); `non_game_work_projects` renders via `template-parts/selected-projects-grid.php` (3-column style). Either section — title included — renders only if its own repeater has rows.

A third, independently optional section follows: `game_jams` (ACF group field — heading, subheading, and a `projects` repeater of `{image, title, link}`), for small itch.io entries that aren't `project` posts at all. Rendered via `template-parts/game-jam-projects.php`: whole-card links (image + title, no tags/description/button), reusing `.showcase-card`/`.showcase-media` markup the same way `projects-list.php` does for its own `<a class="showcase-card is-block">` cards. Heading/subheading are grouped with the repeater (not separate top-level fields) so they travel together; skipped entirely when `game_jams.projects` has no rows. The front page has its own separate `game_jams` instance too (acf-json/group_639acad741940.json) — same field shape, independently curated, defined twice (unlike `game_work_projects`/`non_game_work_projects`, which live once in the shared "Project Showcase" group). The hero's grain-blob texture (`_theme-dark.scss`, see below) is scoped to `body.home`, which WP never adds outside the real front page — extended with `body.page-template-role-landing-template` (WP's own `body_class()` slug for this template's basename) so this page's hero looks the same, not flat.

### Shortcodes

| Shortcode | Key attributes | Renders |
|---|---|---|
| `[projects_grid]` | `tag`, `posts_per_page` | `template-parts/projects-bento.php` |
| `[projects_grid_small]` | `tag`, `posts_per_page` | `template-parts/projects-list.php` |
| `[all_projects]` | `tag`, `exclude_tag` (comma-separated for more than one), `columns` (2 or 3, default 3) | `template-parts/projects-all.php` |
| `[coursework_items]` | none (reads the Coursework-template page's `coursework_items` ACF field) | `template-parts/coursework-items.php` |
| `[projects_showcase]` | `posts_per_page` (fixed to `tag=featured`) | `template-parts/projects-showcase.php` |
| `[blog_posts]` | `posts_per_page`, `orderby`, `order`, `category` | `template-parts/blog-posts.php` |

**Rule for new shortcodes**: the function only queries data and `include`s a `template-parts/*.php` file — no markup/logic inline in `functions.php`. Not every template reused across pages is a shortcode, though — "Selected game/non-game work" (see "Role landing pages" above) is reused between `front-page.php` and `page-templates/role-landing-template.php` via a plain `get_field()` + `include`, not a shortcode, since both call sites are PHP templates, not post content that needs a `[tag]`.

### Tracking

`header.php` injects the Microsoft Clarity tag, gated by:
```php
if ( !current_user_can('administrator') && wp_get_environment_type() === 'production' ) { ... }
```
Both conditions matter: the admin check keeps Jose's own browsing out of heatmaps regardless of IP; the environment check (`WP_ENVIRONMENT_TYPE` in `wp-config.php`, set to `'local'` on this machine) keeps local/dev browsing from ever reaching the production Clarity project. Don't relax either without a reason — this is deliberate self-exclusion, not boilerplate.

**Click events** go to GA4 via `gtag()` (already on `window` from the "Google Analytics for WordPress"/MonsterInsights plugin — no separate setup). Deliberately narrow: only interactions that aren't already answered by a page visit. "Did they reach the About page / the projects page / a given project's page" are plain pageview-by-path questions GA4 answers on its own, no event needed — so there's no tracking on "About me", "More projects", or a project card on `/proyectos`. Two mechanisms, both in `src/js/app.js`:
- `initAnalyticsClicks()` — generic: any element with `data-track="<event name>"` (optionally `data-label="…"`, reported as the `label` event parameter) fires one event on click. Currently just the hero's "Download CV" and "View project"/"Read more" (which project gets immediate interest straight from the landing page) — since these unload the page immediately, it holds navigation for the event via `event_callback`/`event_timeout`, capped at 300ms either way, rather than firing-and-hoping.
- `.trailer-play` buttons (reel + project trailers) fire their own event inside `initVideoModal()` instead (using `data-label` or, failing that, `data-title`, so most don't need a separate `data-label`) — `initAnalyticsClicks()` explicitly skips `.trailer-play` to avoid double-counting.

Current event names: `reel_watch`, `project_trailer_click`, `project_view_click`, `cv_download_click`. A GA4 custom dimension (scope: Event, parameter `label`) needs registering once in GA4 Admin for the `label` value to be reportable/breakable-out by in the GA4 UI or Looker Studio — it's captured either way, but won't show as its own column until that's done.

### Legacy / unwired code

Present in the repo but not reachable from current live markup — don't assume it's load-bearing, and don't be surprised it does nothing when triggered:
- `initReelModal()` / `initReelVideo()` in `app.js` — no `.reel-box` element exists in any template anymore.
- `src/sass/_elements.scss` — comment-only, no actual rules (stripped when the front page was rewritten; re-add per-selector with Bulma first if a template needing it comes back).

The old `getProjects()` AJAX fetch + `#projects-grid` rendering path in `app.js`, and the `get_projects` AJAX action/`grid_dir` ACF field it read in `functions.php`, were removed outright (not just left unwired) once an audit confirmed nothing on the live site calls `get_projects` and no template has a `#projects-grid` element — the server-rendered shortcodes replaced it entirely. `wp_localize_script('jrsp-js', 'jrsp_ajax', ...)` stays, since it still carries `track_enabled` for the GA4 click tracking below; only the `ajaxurl`/`nonce` keys that handler needed were dropped.

## JS architecture (`src/js/app.js`)

Single entry file, no bundler code-splitting — small `initXxx()` functions, each guarded by an early-return if its target element isn't on the page (`if (!el) return`), called from one of two places:

- **`DOMContentLoaded`**: `initProjectTabs()`, `initEmailReveal()`, `initVideoModal()`, `initHeroReel()`, `initLoadingScreen()` — things that must exist/run before the loading screen lifts (e.g. the active tab must be set before its panel could flash unstyled).
- **`startMainAnimations()`** (called once the loading screen fades): `initHeroIntro()`, the bottom-up/whole-section reveal timelines, then `initVideoHover()`, `initReelModal()`, `initReelVideo()`, `initSidebarSticky()`, `initSectionScrollSpy()`, `initSectionScrollSpy('coursework-sidebar')` (same function, second sidebar id — see Coursework page's own sidebar nav above).

### Animation conventions (GSAP)

- **`autoAlpha`, not `opacity`** for show/hide tweens — it also toggles `visibility`, so a hidden element doesn't intercept clicks/taps.
- **Pre-hide with `gsap.set(..., {autoAlpha: 0})` at module load**, before any animation runs, so nothing flashes visible while the loading overlay is still up (see the top of `app.js`).
- **Easing**: `power2.out` / `power3.out` almost everywhere — a soft deceleration, nothing bouncy or elastic. Matches the CSS-side hover easing (`cubic-bezier(0.22, 0.61, 0.36, 1)` on media hover-scale in `index.scss`) — if a new GSAP tween needs a feel to match CSS transitions already on the page, reach for one of these two first rather than picking a new curve.
- **Distances are short and durations modest** — intro slides move 8–32px, durations 0.8–2s, nothing longer. The hero intro's own comment states the rule: "kept subtle — short distances, one soft ease."
- **Stagger** for any group reveal (nav items, hero buttons, grid cards): `stagger: 0.06`–`0.2` depending on how many items.
- **`prefers-reduced-motion` is checked once** (`heroReducedMotion`) and respected by skipping the hero intro outright, not by shortening it.
- **No GSAP ScrollTrigger** — scroll-driven behavior (`initSidebarSticky`, `initSectionScrollSpy`) is hand-rolled with plain `scroll`/`resize` listeners and `IntersectionObserver`, not a GSAP plugin. Keep new scroll-tied behavior consistent with that (don't introduce ScrollTrigger for one feature only).
- **One shared timeline (`tl`) plus one-off timelines**: `startMainAnimations` reuses the top-level `tl` for the page's reveal sequence (and clears it first to avoid duplicates on re-entry); `initHeroIntro`, `initLoadingScreen`, etc. build their own local `gsap.timeline()` for a self-contained sequence. Use a local timeline for anything that isn't part of the main page-reveal sequence.

## SCSS structure

- `src/sass/index.scss` — main entry. Palette variables, Bulma `@forward` list (see Bulma section below), Font Awesome, then local partials, then the light-theme `html{}` CSS-variable block, then component styles (showcase cards, loading screen, project sidebar), then `@import "theme-dark"` last so it wins the cascade.
- `src/sass/_theme-dark.scss` — the dark theme, **site-wide default**. Opt a template out with `body.theme-light` (`body:not(.theme-light)` selector, chosen to match a `(0,1,1)` specificity it needs to beat the light rules without `!important`). Tokens at the top: navy background scale, sand accent, grain strength.
- `src/sass/_tipography.scss` — custom font faces (Canela, LDW)
- `src/sass/_elements.scss` — component styles
- `src/sass/_base.scss` — base/reset overrides
- ~~`src/sass/_variables.scss`~~ — dead, not imported anywhere (the file itself says so: "This file is now unused — all variables moved to index.scss"). Safe to delete; don't add to it.

## Aesthetic direction

The dark theme (`_theme-dark.scss`) is the real default look, not an alternate mode:

- **Palette**: navy ground (`$dk-bg-0: #0b1124`, raised/card surfaces one and two steps lighter), warm sand accent (`$dk-accent: #e8dcc8`) used sparingly — primary buttons, links, active tab, hover underlines.
- **No gradients or glows on UI chrome** — stated explicitly in the code: "Solid only: no gradients or glows (that blue-violet look reads as AI-made)." The one exception is the hero's background grain blob, which *is* a blurred radial-gradient shape — that's deliberate texture, not UI chrome.
- **Grain**, not flat color, for the hero/background texture (`$dk-grain`, `grain-blob` mixin) — subtle, not a stylistic centerpiece.
- **Typography**: Canela for display/headings (hero name, loading text, nav brand), Open Sans for body text (`$family-primary` override in the Bulma utilities forward).
- **Light variant exists but is the exception** (`body.theme-light`, bone-white ground) — don't design a new page against the light palette unless it already opts out.
- When building anything new (a landing page, a new section), match this: solid navy/sand, restrained motion (see GSAP conventions above), no AI-generic gradient/glow/badge-chip look.

## Bulma

Bulma ships far more than this theme uses — a class existing in Bulma's docs does not mean it's styled here. **Source of truth is the `@forward "bulma/...` list in `src/sass/index.scss`** — re-check it before trusting this table if the theme has moved on since this was last updated.

### Active (forwarded, safe to use right now)

- **utilities** — full variable/mixin layer (`mixins.desktop`, `mixins.tablet`, `mixins.widescreen`, etc.), with local overrides (`$family-primary`, `$link`)
- **base/** — resets, generic tag styling, skeleton, animations
- **layout/_index** → **container, footer, hero, level, media, section** all at once (`$container-max-width: 1600px` override)
- **helpers/_index** → **all** helper categories: spacing (`p-*`/`m-*`/`gap-*`), typography (`has-text-*`, `is-size-*`), color, border, float, gap, overflow, position, aspect-ratio (`.is-aspect-ratio-16by9`, `-3by4`, `-1by1`, etc.). Reach here first for any one-off layout tweak.
- **flex properties** (`helpers/flexbox.scss`): `is-justify-content-*`, `is-align-items-*`, `is-align-content-*`, `is-align-self-*`, `is-flex-direction-*`, `is-flex-wrap-*`, `is-flex-grow-0..5`, `is-flex-shrink-0..5`. These only set the flex *property*, not `display: flex` — the element needs `.is-flex`/`.is-flex-*` (below) or another rule making it a flex container first.
- **display toggle** (lives in `helpers/visibility.scss`, **not** a `display.scss`/`flexbox.scss` — grep the whole `helpers/` folder, not a filename guess): `is-block`, `is-flex`, `is-inline`, `is-inline-block`, `is-inline-flex`, `is-grid`, plus `is-hidden`. **All carry full responsive suffixes**: `-mobile`, `-tablet`, `-tablet-only`, `-touch`, `-desktop`, `-desktop-only`, `-widescreen`, `-widescreen-only`, `-fullhd` (e.g. `is-flex-desktop` sets `display:flex` only from the desktop breakpoint up).
- **elements**: `title`, `content`, `button`, `box` (`$box-padding: 1.2rem`), `tag` — individually forwarded
- **components**: `navbar`, `tabs` (single-project Engineering/Design tabs), `modal` (front-page trailer modal), `menu` (the "On this page" sidebar nav — see single-project.php / Coursework page sections above)
- **grid**: `columns` (classic flexbox `.columns`/`.column`) and `grid` (real CSS Grid: `.grid`/`.cell` + `is-col-span-N[-breakpoint]`/`is-row-span-N[-breakpoint]` — use for any bento/masonry/span-based layout instead of inventing `--span` custom properties)
- **themes** — light/dark CSS custom property scaffolding (`--bulma-*` tokens)

### NOT active — using these classes does nothing until forwarded

- **components**: `panel`, `breadcrumb`, `card`, `dropdown` (navbar's own dropdown styling is part of `navbar`), `message`, `pagination`
- **elements**: `image`, `block`, `delete`, `icon` (standalone — but `.icon` sizing *inside* `.button` still works, defined in `button.scss` itself), `loader`, `notification`, `progress`, `table`
- **form/_index** — no form components forwarded at all (input, textarea, select, checkbox/radio, file, tools)

If a task needs one of these: add the matching `@forward "bulma/sass/elements/X";` or `@forward "bulma/sass/components/X";` line in `index.scss` (with a `with (...)` block if a variable needs overriding), following the existing pattern. **Don't hand-roll a replacement and don't assume the class already does something** — and update this list when you do.

### Quick task → tool map

- Horizontal icon/button row, vertically aligned → `.buttons` or `.level`/`.level-item` (both active)
- Circular icon-only button → `.button.is-rounded` + `.icon` child, fixed to a square box with `margin:0 !important` on the icon (see `_theme-dark.scss`) — Bulma's own padding math makes a bare icon-only button oval otherwise
- Bento/spanning grid → `.grid` + `.cell.is-col-span-N-widescreen` (see `projects_grid_masonry_shortcode` in `functions.php`)
- Card/panel background → `.box` (active) — its background reads `--bulma-scheme-main` (repointed to the page background), so it needs an explicit `--bulma-box-background-color` to stay visible as a distinct surface; its default dark-mode shadow is killed with `box-shadow: none !important` (Bulma's own dark theme gives it a white glow by design — reads as a mismatched halo on this palette)
- Responsive multi-column layout → `.columns`/`.column` (classic) for simple splits; `.grid`/`.cell` for anything needing per-item spans
- Fixed aspect-ratio media box → helpers/aspect-ratio (`.is-aspect-ratio-16by9`, `-4by3`, etc.) before reaching for manual `aspect-ratio:`

### Gotchas

- **A Bulma component often re-declares its own `--bulma-*` CSS variable locally** (e.g. `.box { --bulma-box-shadow: ...; }` in `elements/box.scss`), at higher specificity than a theme-wide `html { --bulma-box-shadow: ... }` override — `.box` (0-1-0) beats `html` (0-0-1) regardless of source order. Fix: nest the override under the same block targeting the component directly (`html { .box { ... } }` → `html .box`, 0-2-0), or set the real CSS property instead of the variable.
- **Don't assume a helper is missing because its "obvious" filename doesn't have it.** The display toggles (`is-flex`, `is-block`, etc.) live in `helpers/visibility.scss`, not `flexbox.scss` or a `display.scss`. Before writing custom CSS to replace a suspected-missing Bulma helper, grep the vendor source directly (`grep -rn "is-flex\b" node_modules/bulma/sass/helpers/`) and check for breakpoint-suffixed siblings — most helpers in this Bulma version have `-mobile/-tablet/-desktop/-widescreen/-fullhd` variants.
