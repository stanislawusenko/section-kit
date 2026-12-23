<?php
/**
 * Field groups are changed on the local project only.
 *
 * They live in the theme's acf-json/ (Local JSON) and reach a server with
 * the theme. On any other environment (staging, production) the fields
 * plugin's admin still shows them, but read-only: no saving, creating,
 * trashing, duplicating, syncing or importing from the browser — such a
 * change would never reach git and the next deploy would silently undo it.
 * WP-CLI is not affected, so the deploy step that imports the JSON into the
 * database (`seckit_sync_field_groups()`) keeps working.
 *
 * @package Section_Kit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether field groups are read-only in this request.
 *
 * @return bool
 */
function seckit_field_groups_read_only() {
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		return false;
	}

	return ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true );
}

/**
 * Post types the fields plugin keeps field groups and fields in.
 *
 * @return string[]
 */
function seckit_field_group_post_types() {
	return array( 'acf-field-group', 'acf-field' );
}

/**
 * Refuses to write a field group or a field to the database.
 *
 * Every admin route (saving, trashing, duplicating, activating, syncing,
 * importing, moving a field) ends in wp_insert_post()/wp_update_post(), so
 * this one check covers them all.
 *
 * @param bool  $maybe_empty Whether WordPress considers the post empty.
 * @param array $postarr     Post data.
 * @return bool
 */
function seckit_field_groups_block_insert( $maybe_empty, $postarr ) {
	$type = $postarr['post_type'] ?? '';

	if ( ! empty( $postarr['ID'] ) ) {
		$type = get_post_type( (int) $postarr['ID'] );
	}

	if ( in_array( $type, seckit_field_group_post_types(), true ) && seckit_field_groups_read_only() ) {
		return true;
	}

	return $maybe_empty;
}
add_filter( 'wp_insert_post_empty_content', 'seckit_field_groups_block_insert', 10, 2 );

/**
 * Refuses to delete a field group or a field.
 *
 * @param WP_Post|false|null $delete Whether to go ahead with deletion.
 * @param WP_Post            $post   Post being deleted.
 * @return WP_Post|false|null
 */
function seckit_field_groups_block_delete( $delete, $post ) {
	if ( in_array( $post->post_type, seckit_field_group_post_types(), true ) && seckit_field_groups_read_only() ) {
		return false;
	}

	return $delete;
}
add_filter( 'pre_delete_post', 'seckit_field_groups_block_delete', 10, 2 );

/**
 * No JSON is written into the deployed theme either.
 *
 * @param string[] $paths Save paths.
 * @return string[]
 */
function seckit_field_groups_save_paths( $paths ) {
	return seckit_field_groups_read_only() ? array() : $paths;
}
add_filter( 'acf/json/save_paths', 'seckit_field_groups_save_paths' );

/**
 * A clear message instead of a half-done save when the form is submitted.
 *
 * @return void
 */
function seckit_field_groups_block_form() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nothing is processed, the request is refused.
	if ( ! seckit_field_groups_read_only() || empty( $_POST ) ) {
		return;
	}

	$id   = isset( $_POST['post_ID'] ) ? (int) $_POST['post_ID'] : 0;
	$type = $id ? get_post_type( $id ) : sanitize_key( wp_unslash( $_POST['post_type'] ?? '' ) );
	// phpcs:enable

	if ( in_array( $type, seckit_field_group_post_types(), true ) ) {
		wp_die(
			esc_html__( 'Fields are changed on the local project only; on this site they can only be viewed.', 'section-kit' ),
			'',
			array(
				'response'  => 403,
				'back_link' => true,
			)
		);
	}
}
add_action( 'load-post.php', 'seckit_field_groups_block_form' );
add_action( 'load-post-new.php', 'seckit_field_groups_block_form' );

/**
 * Says so on the fields plugin's screens and hides the buttons that would
 * only end in a refusal.
 *
 * @return void
 */
function seckit_field_groups_read_only_notice() {
	$screen = get_current_screen();

	if ( ! seckit_field_groups_read_only() || ! $screen || ! in_array( $screen->post_type, seckit_field_group_post_types(), true ) ) {
		return;
	}

	printf(
		'<div class="notice notice-info"><p>%s</p></div>',
		esc_html__( 'Fields are changed on the local project only; on this site they can only be viewed.', 'section-kit' )
	);
	echo '<style>.acf-headerbar-actions,.page-title-action,#submitdiv,.row-actions .trash,.row-actions .duplicate,.row-actions .acfduplicate,.row-actions .acfsync,.subsubsub .sync,.bulkactions{display:none!important}</style>';
}
add_action( 'admin_notices', 'seckit_field_groups_read_only_notice' );
