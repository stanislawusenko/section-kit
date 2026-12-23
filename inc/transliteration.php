<?php
/**
 * Latin addresses for Cyrillic titles: «Про нас» → /pro-nas/.
 *
 * Without this WordPress keeps Cyrillic in slugs, which turns into
 * /%d0%bf%d1%80%d0%be-…/ whenever a link is copied. Applies to every new
 * slug (pages, posts, products, categories, tags — anything that goes
 * through sanitize_title() on save) and to uploaded file names; existing
 * slugs are left alone.
 *
 * Ukrainian follows the official transliteration (Cabinet of Ministers
 * resolution No. 55, 2010): є, ї, й, ю, я are ye, yi, y, yu, ya at the start
 * of a word and ie, i, i, iu, ia elsewhere; зг is zgh; the apostrophe and ь
 * are dropped. A few Russian letters are covered for pasted text.
 *
 * @package Section_Kit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Transliterates Cyrillic letters to Latin; any other text is unchanged.
 *
 * @param string $text Text.
 * @return string
 */
function seckit_transliterate( $text ) {
	if ( ! preg_match( '/\p{Cyrillic}/u', $text ) ) {
		return $text;
	}

	$text = mb_strtolower( $text, 'UTF-8' );

	// Apostrophes inside a word (п'ять, м’ята) disappear.
	$text = preg_replace( "/(?<=\\p{Cyrillic})['’ʼ`](?=\\p{Cyrillic})/u", '', $text );

	// Start-of-word forms first.
	$text = preg_replace_callback(
		'/(?<!\p{L})[єїйюя]/u',
		static function ( $m ) {
			return array(
				'є' => 'ye',
				'ї' => 'yi',
				'й' => 'y',
				'ю' => 'yu',
				'я' => 'ya',
			)[ $m[0] ];
		},
		$text
	);

	return strtr(
		$text,
		array(
			'зг' => 'zgh',
			'а'  => 'a',
			'б'  => 'b',
			'в'  => 'v',
			'г'  => 'h',
			'ґ'  => 'g',
			'д'  => 'd',
			'е'  => 'e',
			'є'  => 'ie',
			'ж'  => 'zh',
			'з'  => 'z',
			'и'  => 'y',
			'і'  => 'i',
			'ї'  => 'i',
			'й'  => 'i',
			'к'  => 'k',
			'л'  => 'l',
			'м'  => 'm',
			'н'  => 'n',
			'о'  => 'o',
			'п'  => 'p',
			'р'  => 'r',
			'с'  => 's',
			'т'  => 't',
			'у'  => 'u',
			'ф'  => 'f',
			'х'  => 'kh',
			'ц'  => 'ts',
			'ч'  => 'ch',
			'ш'  => 'sh',
			'щ'  => 'shch',
			'ь'  => '',
			'ю'  => 'iu',
			'я'  => 'ia',
			'ё'  => 'io',
			'ы'  => 'y',
			'э'  => 'e',
			'ъ'  => '',
		)
	);
}

/**
 * Transliterates a title before WordPress turns it into a slug.
 *
 * @param string $title     Sanitized title so far.
 * @param string $raw_title Title as given.
 * @param string $context   'save' when a slug is being made.
 * @return string
 */
function seckit_transliterate_slug( $title, $raw_title = '', $context = 'display' ) {
	return 'save' === $context ? seckit_transliterate( $title ) : $title;
}
add_filter( 'sanitize_title', 'seckit_transliterate_slug', 9, 3 );

/**
 * Transliterates uploaded file names.
 *
 * @param string $filename File name.
 * @return string
 */
function seckit_transliterate_file_name( $filename ) {
	return seckit_transliterate( $filename );
}
add_filter( 'sanitize_file_name', 'seckit_transliterate_file_name', 9 );
