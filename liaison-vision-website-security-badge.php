<?php
/**
 * Plugin Name:       Liaison.vision Website Security Badge
 * Plugin URI:        https://liaison.vision/en/badge
 * Description:       Shows your free Liaison badge: your website is checked from outside every week, and visitors can click the badge to see what passed.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Liaison
 * Author URI:        https://liaison.vision/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       liaison-vision-website-security-badge
 *
 * @package LiaisonBadge
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LIAISON_BADGE_OPTION = 'liaison_badge';
const LIAISON_BADGE_HOST   = 'https://liaison.vision';
const LIAISON_BADGE_PAGE   = 'liaison-badge';

/**
 * The saved settings. Nothing is shown on the site until a domain is saved, and nothing is added to
 * the footer until the owner chooses it.
 *
 * @return array{domain:string,code:string,shape:string,theme:string,place:string,align:string}
 */
function liaison_badge_settings() {
	$defaults = array(
		'domain' => '',
		'code'   => '',
		'shape'  => 'wide',
		'theme'  => 'dark',
		'place'  => 'manual',
		'align'  => 'center',
	);
	$saved    = get_option( LIAISON_BADGE_OPTION, array() );
	return array_merge( $defaults, array_intersect_key( is_array( $saved ) ? $saved : array(), $defaults ) );
}

/**
 * A domain the way Liaison stores it (lower case, no scheme, path or port), or '' if it isn't one.
 *
 * @param mixed $raw What was typed.
 * @return string
 */
function liaison_badge_domain( $raw ) {
	if ( ! is_string( $raw ) ) {
		return '';
	}
	$host = preg_replace( '#^https?://#', '', strtolower( trim( $raw ) ) );
	$host = preg_replace( '#[/?\#].*$#s', '', $host );
	$host = preg_replace( '#\.$#', '', $host );
	if ( preg_match( '/[^\x20-\x7e]/', $host ) && function_exists( 'idn_to_ascii' ) ) {
		$host = (string) idn_to_ascii( $host );
	}
	if ( strlen( $host ) > 253 || preg_match( '/^[0-9.]+$/', $host ) ) {
		return '';
	}
	return preg_match( '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $host ) ? $host : '';
}

/**
 * Reads what the owner pasted: the whole line of code from Liaison's email, the link to the install
 * page, or only the 32-character owner code. Only known values are taken; the HTML is never kept.
 *
 * @param string $pasted The pasted text.
 * @return array<string,string> Any of domain, code, shape and theme.
 */
function liaison_badge_read_paste( $pasted ) {
	$text  = str_ireplace( array( '&amp;', '&#038;' ), '&', $pasted );
	$found = array();
	if ( preg_match( '#[?&]k=([0-9a-f]{32})(?![0-9a-f])#i', $text, $m ) || preg_match( '#^\s*([0-9a-f]{32})\s*$#i', $text, $m ) ) {
		$found['code'] = strtolower( $m[1] );
	}
	if ( preg_match( '#https://liaison\.vision/badge/([^"\'\s?]+)\.svg(\?[^"\'\s>]*)?#i', $text, $m ) ) {
		$found['domain'] = liaison_badge_domain( $m[1] );
		$query           = isset( $m[2] ) ? $m[2] : '';
		$found['shape']  = false !== strpos( $query, 'shape=wide' ) ? 'wide' : 'stamp';
		$found['theme']  = false !== strpos( $query, 'theme=light' ) ? 'light' : 'dark';
	} elseif ( preg_match( '#https://liaison\.vision/[a-z/-]+\?(?:[^"\'\s]*&)?d=([^"\'\s&]+)#i', $text, $m ) ) {
		$found['domain'] = liaison_badge_domain( rawurldecode( $m[1] ) );
	}
	return array_filter( $found );
}

/**
 * True when the badge's domain is this WordPress site, with or without www.
 *
 * @param string $domain The badge's domain.
 * @return bool
 */
function liaison_badge_is_this_site( $domain ) {
	$bare = static function ( $host ) {
		return preg_replace( '/^www\./', '', $host );
	};
	return $bare( $domain ) === $bare( liaison_badge_domain( home_url() ) );
}

/**
 * Shows a message after saving, once: WordPress runs the check twice on the very first save.
 *
 * @param string $code    Which message.
 * @param string $message The text.
 * @param string $type    'error' or 'warning'.
 */
function liaison_badge_notice( $code, $message, $type = 'error' ) {
	if ( ! in_array( $code, wp_list_pluck( get_settings_errors( LIAISON_BADGE_OPTION ), 'code' ), true ) ) {
		add_settings_error( LIAISON_BADGE_OPTION, $code, $message, $type );
	}
}

/**
 * Checks the settings form before it is saved. Every value is matched against what is allowed.
 *
 * @param mixed $input The submitted values.
 * @return array<string,string>
 */
function liaison_badge_sanitize( $input ) {
	$old   = liaison_badge_settings();
	$input = is_array( $input ) ? $input : array();
	$pick  = static function ( $key, $allowed ) use ( $input, $old ) {
		return isset( $input[ $key ] ) && in_array( $input[ $key ], $allowed, true ) ? $input[ $key ] : $old[ $key ];
	};

	$new = array(
		'domain' => '',
		'code'   => '',
		'shape'  => $pick( 'shape', array( 'wide', 'stamp' ) ),
		'theme'  => $pick( 'theme', array( 'dark', 'light' ) ),
		'place'  => $pick( 'place', array( 'manual', 'footer' ) ),
		'align'  => $pick( 'align', array( 'left', 'center', 'right' ) ),
	);

	$typed = isset( $input['domain'] ) && is_string( $input['domain'] ) ? trim( $input['domain'] ) : '';
	if ( '' !== $typed ) {
		$new['domain'] = liaison_badge_domain( $typed );
		if ( '' === $new['domain'] ) {
			$new['domain'] = $old['domain'];
			liaison_badge_notice( 'domain', __( 'That domain doesn’t look right. Write it like example.com.', 'liaison-vision-website-security-badge' ) );
		}
	}

	$pasted = isset( $input['code'] ) && is_string( $input['code'] ) ? trim( $input['code'] ) : '';
	if ( '' !== $pasted ) {
		$found = liaison_badge_read_paste( $pasted );
		if ( ! $found ) {
			$new['code'] = $old['code'];
			liaison_badge_notice( 'code', __( 'No badge code found in what you pasted. Copy the whole line from Liaison’s email and try again.', 'liaison-vision-website-security-badge' ) );
		}
		// The emailed line is wide and dark. It doesn't undo a look picked in the same save.
		foreach ( array( 'shape', 'theme' ) as $key ) {
			if ( $new[ $key ] !== $old[ $key ] ) {
				unset( $found[ $key ] );
			}
		}
		$new = array_merge( $new, $found );
	}

	if ( '' !== $new['domain'] && ! liaison_badge_is_this_site( $new['domain'] ) ) {
		liaison_badge_notice(
			'other-site',
			/* translators: %s: a domain name. */
			sprintf( __( 'Saved, but this badge is for %s, which isn’t this website’s address. A badge may only be shown on the website it names.', 'liaison-vision-website-security-badge' ), $new['domain'] ),
			'warning'
		);
	}
	return $new;
}

/**
 * True for French sites and French dashboards: Liaison has every page in English and French.
 *
 * @param string $locale A WordPress locale.
 * @return bool
 */
function liaison_badge_is_french( $locale ) {
	return 0 === strpos( $locale, 'fr' );
}

/**
 * The badge: a picture served by liaison.vision, linked to the page listing what was checked.
 *
 * @param array<string,string> $s Settings, as returned by liaison_badge_settings().
 * @return string HTML, or '' when no domain is saved.
 */
function liaison_badge_html( $s ) {
	if ( '' === $s['domain'] ) {
		return '';
	}
	// The same address as the code Liaison emails. The owner code is how Liaison recognises the site.
	$query = array();
	if ( 'wide' === $s['shape'] ) {
		$query[] = 'shape=wide';
	}
	if ( '' !== $s['code'] ) {
		$query[] = 'k=' . $s['code'];
	}
	if ( 'light' === $s['theme'] ) {
		$query[] = 'theme=light';
	}
	$src  = LIAISON_BADGE_HOST . '/badge/' . $s['domain'] . '.svg' . ( $query ? '?' . implode( '&', $query ) : '' );
	$wide = 'wide' === $s['shape'];
	// Never says "passed": the text stays in the page when the badge lapses.
	$alt  = liaison_badge_is_french( get_locale() )
		? 'Contrôle de sécurité Liaison : voir le résultat'
		: __( 'Liaison security check: see the result', 'liaison-vision-website-security-badge' );
	return sprintf(
		'<a class="liaison-badge" href="%1$s"><img src="%2$s" alt="%3$s" width="%4$d" height="%5$d"></a>',
		esc_url( LIAISON_BADGE_HOST . '/verify/' . $s['domain'] ),
		esc_url( $src ),
		esc_attr( $alt ),
		$wide ? 264 : 160,
		$wide ? 64 : 216
	);
}

/**
 * [liaison_badge], with optional shape="wide|stamp" and theme="dark|light".
 *
 * @param mixed $atts Shortcode attributes.
 * @return string
 */
function liaison_badge_shortcode( $atts ) {
	$s    = liaison_badge_settings();
	$atts = shortcode_atts(
		array(
			'shape' => $s['shape'],
			'theme' => $s['theme'],
		),
		$atts,
		'liaison_badge'
	);

	$s['shape'] = 'stamp' === $atts['shape'] ? 'stamp' : 'wide';
	$s['theme'] = 'light' === $atts['theme'] ? 'light' : 'dark';
	return liaison_badge_html( $s );
}
add_shortcode( 'liaison_badge', 'liaison_badge_shortcode' );

/**
 * Adds the badge at the bottom of every page, only when the owner chose that.
 */
function liaison_badge_footer() {
	$s = liaison_badge_settings();
	if ( 'footer' !== $s['place'] || '' === $s['domain'] ) {
		return;
	}
	printf( '<div style="padding:16px;text-align:%s">', esc_attr( $s['align'] ) );
	echo wp_kses(
		liaison_badge_html( $s ),
		array(
			'a'   => array(
				'class' => true,
				'href'  => true,
			),
			'img' => array(
				'src'    => true,
				'alt'    => true,
				'width'  => true,
				'height' => true,
			),
		)
	);
	echo '</div>';
}
add_action( 'wp_footer', 'liaison_badge_footer' );

if ( is_admin() ) {
	require_once __DIR__ . '/admin.php';
}
