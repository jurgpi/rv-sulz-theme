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
 * HTML zu reinem Text: Zeilenumbrüche bleiben, ein „<10“ im Text wird nicht als Tag verstanden.
 *
 * @param string $html HTML.
 * @return string
 */
function rv_sulz_html_to_text( $html ) {
	$text = preg_replace( '#<!--.*?-->|<(script|style)\b[^>]*>.*?</\1>#is', '', (string) $html );
	$text = preg_replace( '#<br\s*/?>\s*|</?(?:p|div|li|ul|ol|h[1-6])\b[^<>]*>\s*#i', "\n", $text );
	$text = preg_replace( '#</?[a-z][^<>]*>#i', '', $text );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( array( '/[^\S\n]+/u', '/ ?\n[\n ]*/' ), array( ' ', "\n" ), $text ) );
}

/**
 * Termine direkt aus den Daten von Simple Calendar lesen – unabhängig von Ansicht, Blättern und
 * der Einstellung, mehrtägige Termine auf jeden Tag aufzuteilen.
 *
 * @param int $cal Kalender-ID.
 * @return array|null Termine (Schlüssel = Kennung) oder null, wenn der Abruf fehlgeschlagen ist.
 */
function rv_sulz_termine_fetch( $cal ) {
	// Im Admin-Bereich lädt Simple Calendar keine Termine.
	if ( ! function_exists( 'simcal_get_calendar' ) || ( is_admin() && ! wp_doing_ajax() ) ) {
		return null;
	}
	try {
		$calendar = simcal_get_calendar( $cal );
		if ( is_object( $calendar ) && ! $calendar->events ) {
			// Leer: nur glauben, wenn die Quelle keinen Fehler (Text statt Liste) meldet.
			$feed = simcal_get_feed( $calendar );
			if ( ! is_object( $feed ) || ! is_array( $feed->events ) ) {
				return null;
			}
		}
	} catch ( Throwable $e ) {
		return null;
	}
	if ( ! is_object( $calendar ) || ! is_array( $calendar->events ) ) {
		return null;
	}
	// Beschreibung nur übernehmen, wenn sie auch auf der Website angezeigt wird.
	$with_desc = false !== strpos( (string) get_post_field( 'post_content', $cal ), '[description' );
	$events    = array();
	foreach ( $calendar->events as $group ) {
		foreach ( (array) $group as $ev ) {
			$title = rv_sulz_html_to_text( $ev->title );
			if ( ! $ev->start || '' === $title ) {
				continue;
			}
			$e = array(
				'start' => (int) $ev->start,
				'end'   => (int) $ev->end,
				'title' => $title,
				'time'  => $ev->whole_day ? '' : wp_date( 'G:i', (int) $ev->start ),
				'place' => rv_sulz_html_to_text( $ev->start_location['name'] ?? '' ),
				'desc'  => $with_desc ? rv_sulz_html_to_text( $ev->description ) : '',
			);
			$events[ rv_sulz_termine_key( $e ) ] = $e;
		}
	}
	return $events;
}

/**
 * Alle bekannten Termine, auch vergangene (bis ein Jahr zurück), damit sie in abonnierten Kalendern
 * stehen bleiben. 30 Minuten zwischengespeichert. Schlägt der Abruf fehl, gilt die letzte gute Liste.
 *
 * @return array|null Nach Startzeit sortiert (Schlüssel = Kennung), null = noch nie erfolgreich geladen.
 */
function rv_sulz_termine_all() {
	$cal = rv_sulz_termine_cal_id();
	if ( ! $cal ) {
		return null;
	}
	$key    = 'rv_sulz_termine4_' . $cal;
	$events = get_transient( $key );
	if ( is_array( $events ) ) {
		return $events;
	}
	$store = get_option( 'rv_sulz_termine_last' );
	$last  = is_array( $store ) && (int) ( $store['cal'] ?? 0 ) === $cal ? (array) $store['events'] : null;
	$fresh = rv_sulz_termine_fetch( $cal );
	if ( null === $fresh ) {
		if ( null !== $last ) {
			set_transient( $key, $last, 5 * MINUTE_IN_SECONDS );
		}
		return $last;
	}
	$today = rv_sulz_termine_today();
	foreach ( (array) $last as $k => $e ) {
		if ( max( $e['start'], $e['end'] - 1 ) < $today && $e['start'] > $today - YEAR_IN_SECONDS ) {
			$fresh += array( $k => $e );
		}
	}
	uasort(
		$fresh,
		static function ( $a, $b ) {
			return $a['start'] <=> $b['start'];
		}
	);
	if ( $fresh !== $last ) {
		update_option( 'rv_sulz_termine_last', array( 'cal' => $cal, 'events' => $fresh ), false );
	}
	set_transient( $key, $fresh, 30 * MINUTE_IN_SECONDS );
	return $fresh;
}

/** Zeitstempel des heutigen Tagesbeginns. */
function rv_sulz_termine_today() {
	return ( new DateTimeImmutable( 'today', wp_timezone() ) )->getTimestamp();
}

/**
 * Kommende und noch laufende Termine.
 *
 * @param int $limit Anzahl.
 * @return array Liste aus array( start, end, title, time, place, desc ).
 */
function rv_sulz_termine_upcoming( $limit = 3 ) {
	$today  = rv_sulz_termine_today();
	$events = array_filter(
		(array) rv_sulz_termine_all(),
		static function ( $e ) use ( $today ) {
			// end - 1: ein Ende um 0:00 Uhr zählt noch zum Vortag.
			return max( $e['start'], $e['end'] - 1 ) >= $today;
		}
	);
	return array_slice( array_values( $events ), 0, $limit );
}

/**
 * „läuft gerade“, „heute“, „morgen“, „in 5 Tagen“ – nur bis 60 Tage.
 *
 * @param int $start Zeitstempel.
 * @return string
 */
function rv_sulz_termine_countdown( $start ) {
	$tz   = wp_timezone();
	$from = new DateTimeImmutable( 'today', $tz );
	$to   = ( new DateTimeImmutable( '@' . $start ) )->setTimezone( $tz )->setTime( 0, 0 );
	$days = (int) $from->diff( $to )->format( '%r%a' );
	if ( $days < 0 ) {
		return __( 'läuft gerade', 'rv-sulz' );
	}
	if ( $days > 60 ) {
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
		$out .= '</div>' . rv_sulz_termine_ics_link( $e ) . '</li>';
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

/*
 * ---------------------------------------------------------------------------
 * Termine in den eigenen Kalender übernehmen (iCalendar / .ics)
 *
 * - Einzeltermin:  /?rv_ics=<Startzeit>-<Kennung>  → Datei mit einem Termin (Handy/PC öffnet den Kalender).
 * - Alle Termine:  /?rv_ics=alle                    → Kalender-Abo (webcal://) oder Datei zum Importieren.
 * Quelle sind dieselben Daten wie in der Leiste „Nächste Termine“.
 * ---------------------------------------------------------------------------
 */

/** Kennung eines Termins (stabil, solange Startzeit und Titel gleich bleiben). */
function rv_sulz_termine_key( $e ) {
	return $e['start'] . '-' . substr( md5( $e['title'] ), 0, 8 );
}

/** Adresse der .ics-Datei: ein Termin oder 'alle'. */
function rv_sulz_termine_ics_url( $which = 'alle' ) {
	return add_query_arg( 'rv_ics', $which, home_url( '/' ) );
}

/** Link „In Kalender“ für die Leiste. */
function rv_sulz_termine_ics_link( $e ) {
	return sprintf(
		'<a class="rv-termine__ics" href="%1$s" download="%2$s" aria-label="%3$s" title="%4$s"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><rect x="3.5" y="5" width="17" height="15" rx="2.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3.5 10h17M8 3v4M16 3v4M12 13v5M9.5 15.5h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><span aria-hidden="true">%4$s</span></a>',
		esc_url( rv_sulz_termine_ics_url( rv_sulz_termine_key( $e ) ) ),
		esc_attr( sanitize_title( $e['title'] ) . '.ics' ),
		/* translators: %s: Termin */
		esc_attr( sprintf( __( '„%s“ in den eigenen Kalender übernehmen', 'rv-sulz' ), $e['title'] ) ),
		esc_html__( 'In Kalender', 'rv-sulz' )
	);
}

/** Reinen Text für iCalendar maskieren (Tags sind schon entfernt, siehe rv_sulz_html_to_text()). */
function rv_sulz_ics_text( $s ) {
	return str_replace( array( '\\', ';', ',', "\r\n", "\n", "\r" ), array( '\\\\', '\;', '\,', '\n', '\n', '' ), trim( (string) $s ) );
}

/** Zeile nach 75 Byte falten (RFC 5545), ohne UTF-8-Zeichen zu zerteilen. */
function rv_sulz_ics_fold( $line ) {
	$out = '';
	while ( strlen( $line ) > 75 ) {
		$cut = 75;
		while ( $cut > 0 && ( ord( $line[ $cut ] ) & 0xC0 ) === 0x80 ) {
			--$cut;
		}
		$out  .= substr( $line, 0, $cut ) . "\r\n ";
		$line  = substr( $line, $cut );
	}
	return $out . $line . "\r\n";
}

/** VEVENT-Zeilen eines Termins. */
function rv_sulz_ics_event( $e ) {
	$host    = wp_parse_url( home_url(), PHP_URL_HOST );
	$allday  = '' === $e['time'];
	$lines   = array( 'BEGIN:VEVENT' );
	$lines[] = 'UID:' . rv_sulz_termine_key( $e ) . '@' . $host;
	$lines[] = 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' );
	if ( $allday ) {
		$tz      = wp_timezone();
		$day     = ( new DateTimeImmutable( '@' . $e['start'] ) )->setTimezone( $tz );
		$last    = $e['end'] > $e['start'] ? ( new DateTimeImmutable( '@' . ( $e['end'] - 1 ) ) )->setTimezone( $tz ) : $day;
		$lines[] = 'DTSTART;VALUE=DATE:' . $day->format( 'Ymd' );
		$lines[] = 'DTEND;VALUE=DATE:' . $last->modify( '+1 day' )->format( 'Ymd' );
	} else {
		$end     = $e['end'] > $e['start'] ? $e['end'] : $e['start'] + 2 * HOUR_IN_SECONDS;
		$lines[] = 'DTSTART:' . gmdate( 'Ymd\THis\Z', $e['start'] );
		$lines[] = 'DTEND:' . gmdate( 'Ymd\THis\Z', $end );
	}
	$lines[] = 'SUMMARY:' . rv_sulz_ics_text( $e['title'] );
	if ( '' !== $e['place'] ) {
		$lines[] = 'LOCATION:' . rv_sulz_ics_text( $e['place'] );
	}
	if ( ! empty( $e['desc'] ) ) {
		$lines[] = 'DESCRIPTION:' . rv_sulz_ics_text( $e['desc'] );
	}
	$page    = get_page_by_path( 'termine' );
	$lines[] = 'URL:' . ( $page ? get_permalink( $page ) : home_url( '/termine/' ) );
	$lines[] = 'END:VEVENT';
	return $lines;
}

/** .ics ausliefern, wenn ?rv_ics= gesetzt ist. */
function rv_sulz_termine_ics_serve() {
	if ( ! isset( $_GET['rv_ics'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$which  = sanitize_text_field( wp_unslash( $_GET['rv_ics'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$events = rv_sulz_termine_all();
	$site   = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
	if ( null === $events ) {
		// Nie einen leeren Kalender ausliefern: Abos würden sonst alle Termine löschen.
		status_header( 503 );
		nocache_headers();
		header( 'Retry-After: 900' );
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo esc_html__( 'Die Termine können gerade nicht geladen werden. Bitte später noch einmal versuchen.', 'rv-sulz' );
		exit;
	}
	if ( 'alle' !== $which ) {
		$events = isset( $events[ $which ] ) ? array( $events[ $which ] ) : array();
		if ( ! $events ) {
			status_header( 404 );
			nocache_headers();
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo esc_html__( 'Dieser Termin ist nicht mehr im Kalender.', 'rv-sulz' );
			exit;
		}
	}
	$lines = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//' . rv_sulz_ics_text( $site ) . '//Termine//DE', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH' );
	if ( 'alle' === $which ) {
		$lines[] = 'X-WR-CALNAME:' . rv_sulz_ics_text( $site );
		$lines[] = 'X-WR-TIMEZONE:' . wp_timezone_string();
		$lines[] = 'REFRESH-INTERVAL;VALUE=DURATION:PT6H';
		$lines[] = 'X-PUBLISHED-TTL:PT6H';
	}
	foreach ( $events as $e ) {
		$lines = array_merge( $lines, rv_sulz_ics_event( $e ) );
	}
	$lines[] = 'END:VCALENDAR';

	$file = 'alle' === $which ? sanitize_title( $site ) . '-termine.ics' : sanitize_title( $events[0]['title'] ) . '.ics';
	status_header( 200 );
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: ' . ( 'alle' === $which ? 'inline' : 'attachment' ) . '; filename="' . $file . '"' );
	header( 'Cache-Control: public, max-age=1800' );
	header( 'X-Robots-Tag: noindex' );
	echo implode( '', array_map( 'rv_sulz_ics_fold', $lines ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}
add_action( 'template_redirect', 'rv_sulz_termine_ics_serve', 1 );

/**
 * Seite „Termine“: unter dem Kalender zwei Links – abonnieren (aktualisiert sich selbst)
 * und als Datei laden (z. B. für Android/Google-Kalender zum Importieren).
 */
function rv_sulz_termine_page_links( $content ) {
	if ( ! is_page( 'termine' ) || ! in_the_loop() || ! is_main_query() || ! rv_sulz_termine_cal_id() ) {
		return $content;
	}
	$ics    = rv_sulz_termine_ics_url( 'alle' );
	$webcal = preg_replace( '#^https?://#', 'webcal://', $ics );
	$gcal   = 'https://calendar.google.com/calendar/r?cid=' . rawurlencode( $webcal );
	$out    = '<div class="rv-termine-abo">';
	$out   .= '<p class="rv-termine-abo__text">' . esc_html__( 'Alle Termine im eigenen Kalender – neue und geänderte Termine kommen automatisch dazu:', 'rv-sulz' ) . '</p>';
	$out   .= '<p class="rv-termine-abo__links">';
	$out   .= '<a class="rv-termine-abo__btn" href="' . esc_url( $webcal, array( 'webcal', 'https', 'http' ) ) . '">' . esc_html__( 'iPhone, Mac & Outlook', 'rv-sulz' ) . '</a>';
	$out   .= '<a class="rv-termine-abo__btn" href="' . esc_url( $gcal ) . '" target="_blank" rel="noopener">' . esc_html__( 'Google Kalender', 'rv-sulz' ) . '</a>';
	$out   .= '<a class="rv-termine-abo__file" href="' . esc_url( $ics ) . '" download>' . esc_html__( 'oder als Datei laden (.ics)', 'rv-sulz' ) . '</a>';
	$out   .= '</p></div>';
	return $content . $out;
}
add_filter( 'the_content', 'rv_sulz_termine_page_links', 50 );

/**
 * Seite „Termine“: unter jedem kommenden Termin im Simple-Calendar-Kalender einen Link
 * „In Kalender übernehmen“ (dieselbe .ics-Adresse wie in der Leiste der Startseite).
 * Per Skript, damit auch Termine einen Link bekommen, die erst beim Blättern geladen werden.
 */
function rv_sulz_termine_page_event_links() {
	if ( ! is_page( 'termine' ) ) {
		return;
	}
	$map = array();
	foreach ( rv_sulz_termine_upcoming( 1000 ) as $e ) {
		$map[ $e['start'] . '|' . $e['title'] ] = array(
			'url'  => rv_sulz_termine_ics_url( rv_sulz_termine_key( $e ) ),
			'file' => sanitize_title( $e['title'] ) . '.ics',
		);
	}
	if ( ! $map ) {
		return;
	}
	$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
	$js    = '(function(){var map=' . wp_json_encode( $map, $flags ) . ',label=' . wp_json_encode( __( 'In Kalender übernehmen', 'rv-sulz' ), $flags ) . ';' . <<<'JS'

function add(){
	document.querySelectorAll('.simcal-calendar li.simcal-event[data-start]').forEach(function(li){
		if(li.querySelector('.rv-termine-ics'))return;
		var t=li.querySelector('.simcal-event-title');
		var e=t&&map[li.getAttribute('data-start')+'|'+t.textContent.replace(/\s+/g,' ').trim()];
		if(!e)return;
		var p=document.createElement('p'),a=document.createElement('a'),s=document.createElement('span');
		p.className='rv-termine-ics';
		a.href=e.url;a.setAttribute('download',e.file);
		a.innerHTML='<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><rect x="3.5" y="5" width="17" height="15" rx="2.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3.5 10h17M8 3v4M16 3v4M12 13v5M9.5 15.5h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
		s.className='screen-reader-text';s.textContent=': '+t.textContent.trim();
		a.append(label,s);p.append(a);li.append(p);
	});
}
add();
document.querySelectorAll('.simcal-calendar').forEach(function(c){new MutationObserver(add).observe(c,{childList:true,subtree:true});});
})();
JS;
	wp_print_inline_script_tag( $js, array( 'id' => 'rv-sulz-termine-ics' ) );
}
add_action( 'wp_footer', 'rv_sulz_termine_page_event_links', 20 );
