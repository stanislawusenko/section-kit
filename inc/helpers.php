<?php
/**
 * Helpers for the theme's sections/<slug>/view.php: every value that came
 * from a field goes through one of these, so escaping is never left to each view.
 *
 * All functions return escaped, echo-ready HTML (or '' for an empty value).
 *
 * @package Section_Kit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plain string from a field value, trimmed.
 *
 * @param mixed $value Field value.
 * @return string Unescaped — pass it through esc_html()/esc_attr().
 */
function seckit_field_text( $value ) {
	return is_scalar( $value ) ? trim( (string) $value ) : '';
}

/**
 * Multi-line text (textarea with `new_lines: ''`) with line breaks kept.
 *
 * @param mixed $value Field value.
 * @return string
 */
function seckit_field_lines( $value ) {
	return nl2br( esc_html( seckit_field_text( $value ) ), false );
}

/**
 * Tags and attributes rich text may keep: structure only. No `style`,
 * `class` or `id` anywhere, so text pasted from Word or another site (fonts,
 * colours, sizes, alignment) renders in the site's own design. No h1 — the
 * page has one already.
 *
 * @return array<string, array<string, bool>> wp_kses() allowed HTML.
 */
function seckit_rich_allowed_html() {
	$plain = array();

	return array(
		'p'          => $plain,
		'br'         => $plain,
		'h2'         => $plain,
		'h3'         => $plain,
		'h4'         => $plain,
		'strong'     => $plain,
		'b'          => $plain,
		'em'         => $plain,
		'i'          => $plain,
		'ul'         => $plain,
		'ol'         => $plain,
		'li'         => $plain,
		'blockquote' => $plain,
		'figure'     => $plain,
		'figcaption' => $plain,
		'a'          => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
		'img'        => array(
			'src'      => true,
			'alt'      => true,
			'width'    => true,
			'height'   => true,
			'srcset'   => true,
			'sizes'    => true,
			'loading'  => true,
			'decoding' => true,
		),
	);
}

/**
 * Rich text (wysiwyg) — already formatted by the fields plugin, reduced here
 * to seckit_rich_allowed_html().
 *
 * @param mixed $value Field value.
 * @return string
 */
function seckit_field_rich( $value ) {
	// Script and style elements go with their contents, as in wp_strip_all_tags().
	$html = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', seckit_field_text( $value ) );

	return wp_kses( (string) $html, seckit_rich_allowed_html() );
}

/**
 * Non-empty repeater rows.
 *
 * @param mixed $value Repeater value.
 * @return array[]
 */
function seckit_field_rows( $value ) {
	return is_array( $value ) ? array_values( array_filter( $value, 'is_array' ) ) : array();
}

/**
 * A link field (`return_format: array`) as an <a> element.
 *
 * @param mixed  $link      Link field value: url, title, target.
 * @param string $css_class CSS classes for the <a>.
 * @param string $fallback  Text when the editor left the title empty.
 * @return string
 */
function seckit_field_link( $link, $css_class = '', $fallback = '' ) {
	if ( ! is_array( $link ) || empty( $link['url'] ) ) {
		return '';
	}

	$title = seckit_field_text( $link['title'] ?? '' );
	$title = '' !== $title ? $title : $fallback;

	if ( '' === $title ) {
		return '';
	}

	$blank = '_blank' === ( $link['target'] ?? '' );

	return sprintf(
		'<a href="%1$s" class="%2$s"%3$s>%4$s</a>',
		esc_url( $link['url'] ),
		esc_attr( $css_class ),
		$blank ? ' target="_blank" rel="noopener"' : '',
		esc_html( $title )
	);
}

/**
 * An image field (`return_format: id`) as a responsive <img>.
 *
 * @param mixed  $id        Attachment ID.
 * @param string $size      Image size.
 * @param string $css_class CSS classes.
 * @param array  $attr      Extra attributes (loading, fetchpriority, ...).
 * @return string
 */
function seckit_field_image( $id, $size = 'large', $css_class = '', array $attr = array() ) {
	$id = (int) $id;

	if ( ! $id ) {
		return '';
	}

	return wp_get_attachment_image( $id, $size, false, array( 'class' => $css_class ) + $attr );
}

/**
 * Heading tag for a section title: h1 for the first section on the page,
 * h2 everywhere else — exactly one h1 whatever order the client picks.
 * Always h2 when the template prints the title itself (single posts).
 *
 * @param int $index Section position, 0-based.
 * @return string `h1` or `h2`.
 */
function seckit_section_heading_tag( $index ) {
	return 0 === (int) $index && ! seckit_sections_template_has_title() ? 'h1' : 'h2';
}
