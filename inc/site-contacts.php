<?php
/**
 * "Site contacts": one settings page for data shown across the whole site —
 * phones, email, address, opening hours, map link, social networks.
 *
 * Sections never ask for these: the theme's header, footer and contacts
 * sections read seckit_site_contacts(), so one edit updates every place at
 * once. Editors (capability `edit_pages`) can change it.
 *
 * The field group is registered here in PHP, not as Local JSON: it belongs to
 * the plugin, so it changes in the plugin's repository, never in one site's
 * admin. The markup is the theme's business — this file only returns data.
 *
 * A project whose design needs other contact fields (several branches, say)
 * switches all of this off and keeps its own in the theme:
 *
 *   add_filter( 'seckit_site_contacts_enabled', '__return_false' );
 *
 * Then there is no options page and no field group, and
 * seckit_site_contacts() returns the empty set. Values saved earlier stay in
 * the database (`options_seckit_*`) and come back if it is switched on again.
 *
 * @package Section_Kit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Social networks offered in the form: value => label.
 *
 * @return array<string, string>
 */
function seckit_social_networks() {
	return (array) apply_filters(
		'seckit_social_networks',
		array(
			'instagram' => 'Instagram',
			'facebook'  => 'Facebook',
			'telegram'  => 'Telegram',
			'viber'     => 'Viber',
			'whatsapp'  => 'WhatsApp',
			'youtube'   => 'YouTube',
			'tiktok'    => 'TikTok',
			'linkedin'  => 'LinkedIn',
			'x'         => 'X',
		)
	);
}

/**
 * Whether the "Site contacts" page is on (filter `seckit_site_contacts_enabled`,
 * default true). Add the filter in the theme's functions.php or a plugin —
 * anywhere that loads before `init`.
 *
 * @return bool
 */
function seckit_site_contacts_enabled() {
	return (bool) apply_filters( 'seckit_site_contacts_enabled', true );
}

/**
 * Site contacts with nothing filled in.
 *
 * @return array{phones: array, email: string, address: string, hours: string, map_url: string, socials: array}
 */
function seckit_site_contacts_empty() {
	return array(
		'phones'  => array(),
		'email'   => '',
		'address' => '',
		'hours'   => '',
		'map_url' => '',
		'socials' => array(),
	);
}

/**
 * Registers the options page and its fields.
 *
 * @return void
 */
function seckit_register_site_contacts() {
	if ( ! seckit_site_contacts_enabled() || ! function_exists( 'acf_add_options_page' ) || ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	acf_add_options_page(
		array(
			'page_title' => __( 'Site contacts', 'section-kit' ),
			'menu_title' => __( 'Site contacts', 'section-kit' ),
			'menu_slug'  => 'seckit-site-contacts',
			'capability' => 'edit_pages',
			'icon_url'   => 'dashicons-phone',
			'position'   => 21,
			'redirect'   => false,
		)
	);

	$text = static function ( $key, $name, $label, $maxlength ) {
		return array(
			'key'       => $key,
			'name'      => $name,
			'label'     => $label,
			'type'      => 'text',
			'maxlength' => $maxlength,
		);
	};

	acf_add_local_field_group(
		array(
			'key'      => 'group_seckit_site_contacts',
			'title'    => __( 'Site contacts', 'section-kit' ),
			'fields'   => array(
				array(
					'key'          => 'field_seckit_phones',
					'name'         => 'seckit_phones',
					'label'        => __( 'Phones', 'section-kit' ),
					'instructions' => __( 'The first phone is the main one: it is shown in the header.', 'section-kit' ),
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Add phone', 'section-kit' ),
					'collapsed'    => 'field_seckit_phones__number',
					'sub_fields'   => array(
						$text( 'field_seckit_phones__number', 'number', __( 'Number', 'section-kit' ), 30 ),
						$text( 'field_seckit_phones__label', 'label', __( 'Caption (optional)', 'section-kit' ), 40 ),
					),
				),
				array(
					'key'   => 'field_seckit_email',
					'name'  => 'seckit_email',
					'label' => __( 'Email', 'section-kit' ),
					'type'  => 'email',
				),
				array(
					'key'       => 'field_seckit_address',
					'name'      => 'seckit_address',
					'label'     => __( 'Address', 'section-kit' ),
					'type'      => 'textarea',
					'rows'      => 2,
					'maxlength' => 200,
					'new_lines' => '',
				),
				array(
					'key'       => 'field_seckit_hours',
					'name'      => 'seckit_hours',
					'label'     => __( 'Opening hours', 'section-kit' ),
					'type'      => 'textarea',
					'rows'      => 2,
					'maxlength' => 200,
					'new_lines' => '',
				),
				array(
					'key'          => 'field_seckit_map_url',
					'name'         => 'seckit_map_url',
					'label'        => __( 'Map link', 'section-kit' ),
					'instructions' => __( 'A link to the place in Google Maps.', 'section-kit' ),
					'type'         => 'url',
				),
				array(
					'key'          => 'field_seckit_socials',
					'name'         => 'seckit_socials',
					'label'        => __( 'Social networks', 'section-kit' ),
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Add social network', 'section-kit' ),
					'collapsed'    => 'field_seckit_socials__url',
					'sub_fields'   => array(
						array(
							'key'           => 'field_seckit_socials__network',
							'name'          => 'network',
							'label'         => __( 'Network', 'section-kit' ),
							'type'          => 'select',
							'choices'       => seckit_social_networks(),
							'return_format' => 'value',
						),
						$text( 'field_seckit_socials__url', 'url', __( 'Link', 'section-kit' ), 120 ),
					),
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'options_page',
						'operator' => '==',
						'value'    => 'seckit-site-contacts',
					),
				),
			),
		)
	);
}
add_action( 'acf/init', 'seckit_register_site_contacts' );

/**
 * Site contacts, normalized. Empty values are '' / [] — never null; all of
 * them empty while the page is switched off.
 *
 * @return array{
 *     phones: array<int, array{number: string, label: string, href: string}>,
 *     email: string,
 *     address: string,
 *     hours: string,
 *     map_url: string,
 *     socials: array<int, array{network: string, label: string, url: string}>
 * }
 */
function seckit_site_contacts() {
	static $contacts = null;

	if ( null !== $contacts ) {
		return $contacts;
	}

	if ( ! seckit_site_contacts_enabled() ) {
		$contacts = seckit_site_contacts_empty();
		return $contacts;
	}

	$get = static function ( $name ) {
		return function_exists( 'get_field' ) ? get_field( $name, 'option' ) : null;
	};

	$phones = array();
	foreach ( seckit_field_rows( $get( 'seckit_phones' ) ) as $row ) {
		$number = seckit_field_text( $row['number'] ?? '' );
		$digits = preg_replace( '/[^\d+]/', '', $number );

		if ( '' !== $digits ) {
			$phones[] = array(
				'number' => $number,
				'label'  => seckit_field_text( $row['label'] ?? '' ),
				'href'   => 'tel:' . $digits,
			);
		}
	}

	$networks = seckit_social_networks();
	$socials  = array();
	foreach ( seckit_field_rows( $get( 'seckit_socials' ) ) as $row ) {
		$network = seckit_field_text( $row['network'] ?? '' );
		$url     = seckit_field_text( $row['url'] ?? '' );

		if ( '' !== $url && isset( $networks[ $network ] ) ) {
			$socials[] = array(
				'network' => $network,
				'label'   => $networks[ $network ],
				'url'     => $url,
			);
		}
	}

	$contacts = array(
		'phones'  => $phones,
		'email'   => sanitize_email( seckit_field_text( $get( 'seckit_email' ) ) ),
		'address' => seckit_field_text( $get( 'seckit_address' ) ),
		'hours'   => seckit_field_text( $get( 'seckit_hours' ) ),
		'map_url' => seckit_field_text( $get( 'seckit_map_url' ) ),
		'socials' => $socials,
	);

	return $contacts;
}

/**
 * Lets Viber and Telegram app links (viber://, tg://) survive esc_url().
 *
 * @param string[] $protocols Allowed protocols.
 * @return string[]
 */
function seckit_allow_messenger_protocols( $protocols ) {
	return array_merge( $protocols, array( 'viber', 'tg' ) );
}
add_filter( 'kses_allowed_protocols', 'seckit_allow_messenger_protocols' );
