<?php
/**
 * Page sections: an ACF Flexible Content form instead of the block editor.
 *
 * All content — the post types named in the field group's location rules
 * (pages and posts by default) — is edited through one field, `sections`:
 * collapsed sections that the client expands, reorders by drag and drop, and
 * adds from a fixed list. The database only holds field values (postmeta) —
 * every bit of markup lives in the active theme, one folder per section:
 *
 *   sections/<slug>/view.php    renders it; gets $section (the row) and $index
 *
 * The fields themselves are the theme's field group, stored as Local JSON in
 * the theme's acf-json/; the theme names it with the `seckit_sections_group`
 * filter (default `group_seckit_sections`). It is visible and editable in the
 * fields plugin's admin (Field Groups → Page sections), and every save there
 * rewrites the JSON file, so the fields stay in the theme's git. Labels are written in the admin's language
 * (they are not run through the text domain: a save in the admin would write
 * the translated labels back into the JSON anyway). A layout named `text_media` renders through
 * sections/text-media/view.php; a layout without a view is skipped on render.
 * On a fresh install the JSON groups work right away; seckit_sync_field_groups()
 * (run by the setup script) also imports them into the database, so they show
 * up as ordinary field groups rather than "sync available".
 *
 * Needs Secure Custom Fields (or ACF PRO — same API): flexible content,
 * repeaters and options pages. Without it the site keeps working, pages show
 * their ordinary content, the block editor comes back (otherwise nothing
 * could be edited at all) and an admin notice says what is missing.
 *
 * The block editor is off for content everywhere; the Site Editor (header,
 * footer, templates) stays — the frame of the site is still block-based.
 *
 * Field keys can be anything (the admin gives new fields random keys) — the
 * views read fields by name. Saved data points at the keys, so after launch
 * never change a key or rename a layout — add a new one instead.
 *
 * @package Section_Kit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Key of the theme's "Page sections" field group (the one holding the
 * `sections` flexible content field).
 *
 * @return string
 */
function seckit_sections_group() {
	return (string) apply_filters( 'seckit_sections_group', 'group_seckit_sections' );
}

/**
 * Post types that are NOT edited with sections. Filterable per project.
 *
 * WooCommerce products keep their own product form; attachments and the
 * Site Editor's internal types (wp_template, wp_navigation, ...) aren't
 * public, so they never match anyway.
 *
 * @return string[]
 */
function seckit_sections_excluded_post_types() {
	return (array) apply_filters( 'seckit_sections_excluded_post_types', array( 'attachment', 'product' ) );
}

/**
 * Post types edited with sections: the `post_type ==` rules of the
 * "Page sections" field group (edited in the fields plugin's admin), minus
 * the excluded ones. One list for both the form and the block editor switch.
 *
 * @return string[]
 */
function seckit_sections_post_types() {
	if ( ! seckit_sections_available() ) {
		return array();
	}

	$group = acf_get_field_group( seckit_sections_group() );
	$types = array();

	foreach ( (array) ( $group['location'] ?? array() ) as $rules ) {
		foreach ( (array) $rules as $rule ) {
			if ( 'post_type' === ( $rule['param'] ?? '' ) && '==' === ( $rule['operator'] ?? '' ) ) {
				$types[] = (string) $rule['value'];
			}
		}
	}

	return array_values( array_diff( array_unique( $types ), seckit_sections_excluded_post_types() ) );
}

/**
 * Whether a post is edited with the sections form instead of the block editor.
 *
 * @param int|WP_Post|null $post Post.
 * @return bool
 */
function seckit_uses_sections( $post = null ) {
	$post = get_post( $post );

	if ( ! $post || in_array( (int) $post->ID, seckit_sections_excluded_post_ids(), true ) ) {
		return false;
	}

	return in_array( $post->post_type, seckit_sections_post_types(), true );
}

/**
 * Single posts that keep the block editor even though their post type uses
 * sections — pages whose content is a plugin's block or shortcode (the
 * WooCommerce cart, checkout and account pages, see inc/woocommerce.php).
 * Sections there would hide that content in the admin, and saving one would
 * overwrite it in post_content with the rendered copy.
 *
 * @return int[]
 */
function seckit_sections_excluded_post_ids() {
	return array_values( array_filter( array_map( 'intval', (array) apply_filters( 'seckit_sections_excluded_post_ids', array() ) ) ) );
}

/**
 * Whether the fields plugin (Secure Custom Fields / ACF PRO) is active.
 *
 * @return bool
 */
function seckit_sections_available() {
	return function_exists( 'acf_add_local_field_group' ) && function_exists( 'get_field' );
}

/**
 * Imports the Local JSON field groups (acf-json/) into the database: new
 * ones, and ones whose file is newer than the database copy. The same thing
 * the fields plugin's "Sync" action does, for scripts:
 *
 *   wp eval 'seckit_sync_field_groups();'
 *
 * @return string[] Keys of the imported field groups.
 */
function seckit_sync_field_groups() {
	if ( ! seckit_sections_available() || ! function_exists( 'acf_get_local_json_files' ) ) {
		return array();
	}

	$files    = acf_get_local_json_files();
	$imported = array();

	foreach ( acf_get_field_groups() as $group ) {
		$key = $group['key'];

		if ( empty( $files[ $key ] ) || 'json' !== ( $group['local'] ?? '' ) ) {
			continue;
		}

		$in_db = (int) ( $group['ID'] ?? 0 );

		if ( $in_db && (int) ( $group['modified'] ?? 0 ) <= (int) get_post_modified_time( 'U', true, $in_db ) ) {
			continue;
		}

		$json = json_decode( (string) file_get_contents( $files[ $key ] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local JSON file.

		if ( ! is_array( $json ) ) {
			continue;
		}

		/*
		 * Importing saves the group, and saving writes the JSON file back with
		 * "modified" set to the import time — a diff in git after every sync.
		 * Put the file back as it was; the database copy is still newer, so
		 * the group doesn't come back as "sync available".
		 */
		$original = (string) file_get_contents( $files[ $key ] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local JSON file.

		$json['ID'] = $in_db;
		acf_import_field_group( $json );
		$imported[] = $key;

		clearstatcache( true, $files[ $key ] );

		if ( is_writable( $files[ $key ] ) && file_get_contents( $files[ $key ] ) !== $original ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- local JSON file.
			file_put_contents( $files[ $key ], $original ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- restoring the file the import just rewrote.
		}
	}

	return $imported;
}


/**
 * No block editor for content: every post type is edited with sections.
 *
 * Only while the fields plugin is active — without it the sections form
 * doesn't exist, and switching the block editor off as well would leave no
 * way to edit content at all.
 *
 * @param bool   $use_block_editor Whether to use the block editor.
 * @param string $post_type        Post type.
 * @return bool
 */
function seckit_sections_disable_block_editor( $use_block_editor, $post_type ) {
	if ( ! seckit_sections_available() || ! in_array( $post_type, seckit_sections_post_types(), true ) ) {
		return $use_block_editor;
	}

	return false;
}
add_filter( 'use_block_editor_for_post_type', 'seckit_sections_disable_block_editor', 10, 2 );

/**
 * The block editor back for the excluded posts (the post-type switch above
 * turned it off for their whole type).
 *
 * @param bool    $use_block_editor Whether to use the block editor.
 * @param WP_Post $post             Post.
 * @return bool
 */
function seckit_sections_excluded_post_block_editor( $use_block_editor, $post ) {
	if ( $post && in_array( (int) $post->ID, seckit_sections_excluded_post_ids(), true ) ) {
		return true;
	}

	return $use_block_editor;
}
add_filter( 'use_block_editor_for_post', 'seckit_sections_excluded_post_block_editor', 10, 2 );

/**
 * No sections form on the excluded posts: the field group's location rules
 * match their post type, so for them no rule of this group matches.
 *
 * @param bool  $result      Whether the rule matches.
 * @param array $rule        Location rule.
 * @param array $screen      Edit screen, with the post being edited in post_id.
 * @param array $field_group Field group.
 * @return bool
 */
function seckit_sections_hide_on_excluded_posts( $result, $rule, $screen, $field_group ) {
	if ( ! $result || seckit_sections_group() !== ( $field_group['key'] ?? '' ) ) {
		return $result;
	}

	$post_id = (int) ( $screen['post_id'] ?? 0 );

	return ! ( $post_id && in_array( $post_id, seckit_sections_excluded_post_ids(), true ) );
}
add_filter( 'acf/location/match_rule', 'seckit_sections_hide_on_excluded_posts', 10, 4 );

/**
 * Keeps post-type templates out of the page "Template" picker.
 *
 * WordPress treats any templates/ file it doesn't know from the core
 * hierarchy as a custom template, so a project's single-service.html would
 * show up as a choice for pages — picking it would render a page through the
 * Services template. Only templates/single-*.html and archive-*.html are
 * affected.
 *
 * @param string[] $templates Template slug => title.
 * @return string[]
 */
function seckit_hide_post_type_templates( $templates ) {
	foreach ( array_keys( $templates ) as $slug ) {
		if ( preg_match( '/^(single|archive)-/', (string) $slug ) ) {
			unset( $templates[ $slug ] );
		}
	}

	return $templates;
}
add_filter( 'theme_page_templates', 'seckit_hide_post_type_templates' );

/**
 * Whether the template already prints the page title (h1), so no section
 * may use h1. Set by seckit_render_sections() for the duration of one render.
 *
 * @param bool|null $set New value, or null to read.
 * @return bool
 */
function seckit_sections_template_has_title( $set = null ) {
	static $has_title = false;

	if ( null !== $set ) {
		$has_title = (bool) $set;
	}

	return $has_title;
}

/**
 * Renders the saved sections of a post.
 *
 * @param int  $post_id            Post ID.
 * @param bool $template_has_title Whether the template prints the h1 itself
 *                                 (single posts: title, date, author above the sections).
 * @return string Markup, or '' when the post has no (renderable) sections.
 */
function seckit_render_sections( $post_id, $template_has_title = false ) {
	if ( ! seckit_sections_available() || ! $post_id || ! seckit_uses_sections( $post_id ) ) {
		return '';
	}

	$rows = get_field( 'sections', $post_id );
	$html = '';

	seckit_sections_template_has_title( $template_has_title );

	foreach ( is_array( $rows ) ? $rows : array() as $index => $row ) {
		$slug = str_replace( '_', '-', sanitize_key( $row['acf_fc_layout'] ?? '' ) );
		$view = '' !== $slug ? seckit_section_view_path( $slug ) : '';

		if ( '' === $view || ! is_readable( $view ) ) {
			continue;
		}

		$html .= seckit_render_section_view( $view, $row, (int) $index );
	}

	seckit_sections_template_has_title( false );

	return $html;
}

/**
 * Keeps a rendered copy of the sections in post_content.
 *
 * The sections live in postmeta, so without this every feature that reads
 * post_content sees an empty post: WordPress search, automatic excerpts
 * (archives, link previews), RSS feeds, SEO plugins' content analysis.
 * The site itself never displays this copy while the post has sections.
 *
 * A post that never had sections keeps its original content (e.g. a page
 * written before the theme was switched); a generated copy is cleared when
 * all sections are removed, so the fallback doesn't show stale text.
 *
 * @param int|string $post_id Post ID ("options" etc. for non-post screens).
 * @return void
 */
function seckit_sections_sync_post_content( $post_id ) {
	if ( ! is_numeric( $post_id ) || wp_is_post_revision( (int) $post_id ) || wp_is_post_autosave( (int) $post_id ) ) {
		return;
	}

	$post_id = (int) $post_id;

	if ( ! seckit_uses_sections( $post_id ) ) {
		return;
	}

	$html      = trim( seckit_render_sections( $post_id ) );
	$generated = (bool) get_post_meta( $post_id, '_seckit_sections_content', true );

	if ( '' === $html && ! $generated ) {
		return;
	}

	if ( '' === $html ) {
		delete_post_meta( $post_id, '_seckit_sections_content' );
	} else {
		update_post_meta( $post_id, '_seckit_sections_content', 1 );
	}

	// Same copy already there: no update, no new revision, no new modified date.
	if ( get_post_field( 'post_content', $post_id, 'raw' ) === $html ) {
		return;
	}

	// wp_update_post() fires save_post again — don't come back here.
	remove_action( 'acf/save_post', 'seckit_sections_sync_post_content', 20 );
	wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => $html,
			)
		)
	);
	add_action( 'acf/save_post', 'seckit_sections_sync_post_content', 20 );
}
add_action( 'acf/save_post', 'seckit_sections_sync_post_content', 20 );

/**
 * Rebuilds the post_content copy of every post with sections — after a
 * deploy that changed a view.php (new markup or text in a section), since a
 * copy is otherwise only refreshed when its post is saved:
 *
 *   wp eval 'seckit_rebuild_sections_content();'
 *
 * Posts whose copy is already current are left untouched (no revision, no
 * new modified date). Covers posts that still have a copy but no sections
 * any more, so a stale copy gets cleared.
 *
 * @return array{checked: int, updated: int}
 */
function seckit_rebuild_sections_content() {
	$result = array(
		'checked' => 0,
		'updated' => 0,
	);

	if ( ! seckit_sections_available() || ! seckit_sections_post_types() ) {
		return $result;
	}

	$ids = get_posts(
		array(
			'post_type'      => seckit_sections_post_types(),
			'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one-off maintenance command.
				'relation' => 'OR',
				array(
					'key'     => 'sections',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => '_seckit_sections_content',
					'compare' => 'EXISTS',
				),
			),
		)
	);

	foreach ( $ids as $post_id ) {
		$before = get_post_field( 'post_content', $post_id, 'raw' );
		seckit_sections_sync_post_content( $post_id );
		clean_post_cache( $post_id );

		++$result['checked'];

		if ( get_post_field( 'post_content', $post_id, 'raw' ) !== $before ) {
			++$result['updated'];
		}
	}

	return $result;
}

/**
 * Path of a section's view in the active theme (child theme first).
 *
 * @param string $slug Layout name with `-` instead of `_`.
 * @return string
 */
function seckit_section_view_path( $slug ) {
	return (string) apply_filters( 'seckit_section_view_path', get_theme_file_path( "sections/{$slug}/view.php" ), $slug );
}

/**
 * Includes one section view in its own scope.
 *
 * @param string $view    Absolute path to view.php.
 * @param array  $section Row values (formatted by the fields plugin).
 * @param int    $index   Position on the page, 0-based.
 * @return string
 */
function seckit_render_section_view( $view, array $section, $index ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $section and $index are read by the included view.
	ob_start();
	include $view;
	return (string) ob_get_clean();
}

/**
 * Collapsed section title: "Cards — Our services…".
 *
 * Runs inside the fields plugin's row loop, so get_sub_field() reads the
 * row being titled.
 *
 * @param string $title Layout label.
 * @return string
 */
function seckit_sections_layout_title( $title ) {
	foreach ( array( 'title', 'question' ) as $name ) {
		$value = get_sub_field( $name );

		if ( is_string( $value ) && '' !== trim( $value ) ) {
			return $title . ' <span class="seckit-section-hint">— ' . esc_html( wp_trim_words( wp_strip_all_tags( $value ), 8 ) ) . '</span>';
		}
	}

	return $title;
}
add_filter( 'acf/fields/flexible_content/layout_title/name=sections', 'seckit_sections_layout_title' );

/**
 * Key of the field group a field belongs to, however deep it is nested
 * (layout → repeater → field). Field keys themselves can be anything — the
 * admin gives new fields random keys — so the theme recognises its fields by
 * their group, never by a key pattern.
 *
 * @param array $field Field.
 * @return string Field group key, or '' if it can't be found.
 */
function seckit_field_group_key( array $field ) {
	$parent = $field['parent'] ?? 0;

	for ( $depth = 0; $parent && $depth < 10; $depth++ ) {
		$ancestor = acf_get_field( $parent );

		if ( ! $ancestor ) {
			break;
		}

		$parent = $ancestor['parent'] ?? 0;
	}

	$group = $parent ? acf_get_field_group( $parent ) : false;

	return is_array( $group ) ? (string) $group['key'] : '';
}

/**
 * Button text has no length limit in a link field — cap it, so a long label
 * can't break a section layout.
 *
 * @param bool|string $valid Validation result.
 * @param mixed       $value Field value.
 * @param array       $field Field.
 * @return bool|string
 */
function seckit_sections_validate_link_title( $valid, $value, $field ) {
	if ( true !== $valid || ! in_array( seckit_field_group_key( $field ), (array) apply_filters( 'seckit_link_title_groups', array( seckit_sections_group() ) ), true ) ) {
		return $valid;
	}

	$length = is_array( $value ) ? mb_strlen( (string) ( $value['title'] ?? '' ) ) : 0;

	if ( $length > 40 ) {
		/* translators: %d: current number of characters. */
		return sprintf( __( 'Button text: up to 40 characters (now %d).', 'section-kit' ), $length );
	}

	return $valid;
}
add_filter( 'acf/validate_value/type=link', 'seckit_sections_validate_link_title', 10, 3 );

/**
 * Form usability: sections and repeater rows start collapsed, the hint is
 * dimmed, "Add section" is centred.
 *
 * @param string $hook Admin page hook.
 * @return void
 */
function seckit_sections_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! seckit_uses_sections( get_post() ) ) {
		return;
	}

	wp_add_inline_style(
		'acf-input',
		'#poststuff .acf-field-flexible-content > .acf-label{display:none}'
		. '.acf-flexible-content .layout{margin-top:12px;border-radius:6px}'
		. '.acf-flexible-content .layout .acf-fc-layout-handle{font-size:14px;font-weight:600;padding:12px 16px}'
		. '.acf-flexible-content .seckit-section-hint{font-weight:400;opacity:.7}'
		. '.acf-flexible-content > .acf-actions{text-align:center;margin-top:16px}'
	);

	wp_add_inline_script(
		'acf-input',
		'acf.addAction("ready",function(){var f=jQuery(".acf-field-flexible-content[data-name=sections]");'
		. 'f.find(".acf-flexible-content > .values > .layout").addClass("-collapsed");'
		. 'f.find(".acf-repeater.-block > table > tbody > .acf-row:not(.acf-clone)").addClass("-collapsed");});'
	);
}
add_action( 'admin_enqueue_scripts', 'seckit_sections_admin_assets', 20 );

/**
 * The fields plugin's own menu (field groups, post types) is for
 * administrators only; clients get the Editor role and only see the forms.
 *
 * @return bool
 */
function seckit_sections_show_acf_admin() {
	return current_user_can( 'manage_options' );
}
add_filter( 'acf/settings/show_admin', 'seckit_sections_show_acf_admin' );

/**
 * Tells administrators when the fields plugin is missing.
 *
 * @return void
 */
function seckit_sections_missing_plugin_notice() {
	if ( seckit_sections_available() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p></div>',
		esc_html__( 'Section Kit: page sections are off.', 'section-kit' ),
		esc_html__( 'Install and activate the Secure Custom Fields plugin (or ACF PRO) — until then pages show their ordinary content and the "Site contacts" page is hidden.', 'section-kit' )
	);
}
add_action( 'admin_notices', 'seckit_sections_missing_plugin_notice' );

/**
 * The "Text" toolbar for rich-text fields: only what the site's design has a
 * style for — paragraph and h2–h4, bold, italic, lists, quote, link. No
 * colours, alignment or indents; the output keeps none of them anyway
 * (seckit_rich_allowed_html()).
 *
 * @param array $toolbars Toolbars by label.
 * @return array
 */
function seckit_sections_wysiwyg_toolbar( $toolbars ) {
	$toolbars['Text'] = array(
		1 => array( 'formatselect', 'bold', 'italic', 'bullist', 'numlist', 'blockquote', 'link', 'unlink', 'removeformat', 'undo', 'redo', 'fullscreen' ),
	);

	return $toolbars;
}
add_filter( 'acf/fields/wysiwyg/toolbars', 'seckit_sections_wysiwyg_toolbar' );

/**
 * Editor settings shared by every rich-text field (the fields plugin builds
 * them all from its hidden `acf_content` editor): the heading list matches
 * the allowed tags, and pasting drops the source's formatting, so text from
 * Word looks in the editor the way it will on the site.
 *
 * @param array  $settings  TinyMCE settings.
 * @param string $editor_id Editor ID.
 * @return array
 */
function seckit_sections_tinymce_settings( $settings, $editor_id ) {
	if ( 'acf_content' !== $editor_id ) {
		return $settings;
	}

	$settings['block_formats'] = implode(
		';',
		array(
			__( 'Paragraph', 'section-kit' ) . '=p',
			__( 'Heading 2', 'section-kit' ) . '=h2',
			__( 'Heading 3', 'section-kit' ) . '=h3',
			__( 'Heading 4', 'section-kit' ) . '=h4',
		)
	);
	$settings['paste_as_text'] = true;

	return $settings;
}
add_filter( 'tiny_mce_before_init', 'seckit_sections_tinymce_settings', 10, 2 );
