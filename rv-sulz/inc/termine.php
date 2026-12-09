<?php
/**
 * Startseite: Leiste „Nächste Termine“ unter dem Karussell.
 *
 * Quelle ist derselbe Simple-Calendar-Kalender wie auf der Seite „Termine“
 * (Kalender-ID wird aus dem Shortcode der Seite /termine/ gelesen oder im Customizer gesetzt).
 * Ohne kommende Termine erscheint die Leiste nicht.
 *
 * @package rv-sulz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Customizer: ein-/ausblenden und Kalender-ID (Abschnitt „Startseite“).
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function rv_sulz_termine_customize( $wp_customize ) {
	$wp_customize->add_setting(
		'rv_fp_show_termine',
		array(
			'default'           => true,
			'sanitize_callback' => 'rv_sulz_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'rv_fp_show_termine',
		array(
			'label'    => __( '„Nächste Termine“ unter dem Karussell anzeigen', 'rv-sulz' ),
			'section'  => 'rv_sulz_frontpage',
			'type'     => 'checkbox',
			'priority' => 5,
		)
	);
	$wp_customize->add_setting(
		'rv_fp_termine_cal',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'rv_fp_termine_cal',
		array(
			'label'       => __( 'Termine: Simple-Calendar-ID', 'rv-sulz' ),
			'description' => __( '0 = automatisch vom Kalender auf der Seite „Termine“.', 'rv-sulz' ),
			'section'     => 'rv_sulz_frontpage',
			'type'        => 'number',
			'priority'    => 6,
		)
	);
}
add_action( 'customize_register', 'rv_sulz_termine_customize', 20 );

/**
 * Kalender-ID ermitteln.
 *
 * @return int
 */
function rv_sulz_termine_cal_id() {
	$id = absint( get_theme_mod( 'rv_fp_termine_cal', 0 ) );
	if ( $id ) {
		return $id;
	}
	$page = get_page_by_path( 'termine' );
	if ( $page && preg_match( '/\[calendar[^\]]*\bid=["\']?(\d+)/', (string) $page->post_content, $m ) ) {
		return (int) $m[1];
	}
	return 0;
}

/**
 * Kommende Termine (aus der Simple-Calendar-Ausgabe gelesen, 30 Minuten zwischengespeichert).
 *
 * @param int $limit Anzahl.
 * @return array Liste aus array( start, title, time, place ).
 */
function rv_sulz_termine_upcoming( $limit = 3 ) {
	$cal = rv_sulz_termine_cal_id();
	if ( ! $cal || ! shortcode_exists( 'calendar' ) || ! class_exists( 'DOMDocument' ) ) {
		return array();
	}
	$key    = 'rv_sulz_termine_' . $cal;
	$events = get_transient( $key );
	if ( ! is_array( $events ) ) {
		$events = array();
		$html   = do_shortcode( '[calendar id="' . $cal . '"]' );
		if ( false !== strpos( $html, 'simcal-event' ) ) {
			$doc  = new DOMDocument();
			$prev = libxml_use_internal_errors( true );
			$doc->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>' );
			libxml_clear_errors();
			libxml_use_internal_errors( $prev );
			$xp = new DOMXPath( $doc );
			foreach ( $xp->query( '//li[contains(concat(" ", normalize-space(@class), " "), " simcal-event ")]' ) as $li ) {
				$start = (int) $li->getAttribute( 'data-start' );
				$title = $xp->query( './/*[contains(@class,"simcal-event-title")]', $li )->item( 0 );
				if ( ! $start || ! $title ) {
					continue;
				}
				$time  = $xp->query( './/*[contains(@class,"simcal-event-start-time")]', $li )->item( 0 );
				$place = $xp->query( './/*[contains(@class,"simcal-event-start-location")]//meta[@itemprop="name"]', $li )->item( 0 );
				$events[ $start . '-' . count( $events ) ] = array(
					'start' => $start,
					'title' => trim( $title->textContent ),
					'time'  => $time ? trim( $time->textContent ) : '',
					'place' => $place ? trim( $place->getAttribute( 'content' ) ) : '',
				);
			}
		}
		ksort( $events, SORT_NATURAL );
		$events = array_values( $events );
		set_transient( $key, $events, 30 * MINUTE_IN_SECONDS );
	}
	// Vergangene Termine aussortieren (Zwischenspeicher kann älter sein); laufende Tagestermine bleiben.
	$today  = strtotime( wp_date( 'Y-m-d' ) . ' 00:00:00 ' . wp_timezone_string() );
	$events = array_filter(
		$events,
		static function ( $e ) use ( $today ) {
			return $e['start'] >= $today;
		}
	);
	return array_slice( array_values( $events ), 0, $limit );
}

/**
 * „heute“, „morgen“, „in 5 Tagen“ – nur bis 60 Tage.
 *
 * @param int $start Zeitstempel.
 * @return string
 */
function rv_sulz_termine_countdown( $start ) {
	$tz   = wp_timezone();
	$from = new DateTimeImmutable( 'today', $tz );
	$to   = ( new DateTimeImmutable( '@' . $start ) )->setTimezone( $tz )->setTime( 0, 0 );
	$days = (int) $from->diff( $to )->format( '%r%a' );
	if ( $days < 0 || $days > 60 ) {
		return '';
	}
	if ( 0 === $days ) {
		return __( 'heute', 'rv-sulz' );
	}
	if ( 1 === $days ) {
		return __( 'morgen', 'rv-sulz' );
	}
	/* translators: %d: Anzahl Tage */
	return sprintf( __( 'in %d Tagen', 'rv-sulz' ), $days );
}

/**
 * HTML der Leiste.
 *
 * @return string
 */
function rv_sulz_termine_bar() {
	$events = rv_sulz_termine_upcoming( 3 );
	if ( ! $events ) {
		return '';
	}
	$page = get_page_by_path( 'termine' );
	$all  = $page ? get_permalink( $page ) : home_url( '/termine/' );
	$out  = '<section class="rv-termine alignwide" aria-labelledby="rv-termine-h">';
	$out .= '<div class="rv-termine__head"><h2 id="rv-termine-h" class="rv-termine__title">' . esc_html__( 'Nächste Termine', 'rv-sulz' ) . '</h2>';
	$out .= '<a class="rv-termine__all" href="' . esc_url( $all ) . '">' . esc_html__( 'Alle Termine', 'rv-sulz' ) . ' <span aria-hidden="true">→</span></a></div>';
	$out .= '<ol class="rv-termine__list">';
	foreach ( $events as $i => $e ) {
		$tag = '';
		if ( 0 === $i ) {
			$tag = rv_sulz_termine_countdown( $e['start'] );
		}
		$cls = 'rv-termine__tag';
		if ( '' !== $tag ) {
			$cls .= ' is-soon';
		} elseif ( preg_match( '/\bRadball\b/u', $e['title'] ) ) {
			$tag = 'Radball';
		} elseif ( preg_match( '/\bKunstrad/u', $e['title'] ) ) {
			$tag = 'Kunstrad';
		}
		$meta = array_filter( array( $e['time'], $e['place'] ) );
		$out .= '<li class="rv-termine__item' . ( 0 === $i ? ' is-next' : '' ) . '">';
		$out .= '<time class="rv-termine__date" datetime="' . esc_attr( wp_date( 'Y-m-d', $e['start'] ) ) . '"><b>' . esc_html( wp_date( 'j', $e['start'] ) ) . '</b><span>' . esc_html( rtrim( wp_date( 'M', $e['start'] ), '.' ) ) . '</span></time>';
		$out .= '<div class="rv-termine__text">';
		if ( '' !== $tag ) {
			$out .= '<span class="' . esc_attr( $cls ) . '">' . esc_html( $tag ) . '</span>';
		}
		$out .= '<span class="rv-termine__name">' . esc_html( $e['title'] ) . '</span>';
		if ( $meta ) {
			$out .= '<span class="rv-termine__meta">' . esc_html( implode( ' · ', $meta ) ) . '</span>';
		}
		$out .= '</div></li>';
	}
	$out .= '</ol></section>';
	return $out;
}

/**
 * Leiste als letzten Teil in das Karussell-Band (Gruppe „rv-sec-hero“) einsetzen – nur auf der Startseite.
 *
 * @param string $html  Block-HTML.
 * @param array  $block Block.
 * @return string
 */
function rv_sulz_termine_insert( $html, $block ) {
	if ( 'core/group' !== ( $block['blockName'] ?? '' ) || '' === $html || ! is_front_page() ) {
		return $html;
	}
	$class = ' ' . ( $block['attrs']['className'] ?? '' ) . ' ';
	if ( false === strpos( $class, ' rv-sec-hero ' ) || ! get_theme_mod( 'rv_fp_show_termine', true ) ) {
		return $html;
	}
	$bar = rv_sulz_termine_bar();
	if ( '' === $bar ) {
		return $html;
	}
	$pos = strrpos( $html, '</div>' );
	return false === $pos ? $html . $bar : substr( $html, 0, $pos ) . $bar . substr( $html, $pos );
}
add_filter( 'render_block', 'rv_sulz_termine_insert', 20, 2 );
