<?php
/**
 * Startseiten-Einstellungen wie bei HybridMag: Design → Customizer → Startseite.
 *
 * Pro Bereich wählbar: Kategorie, Anzahl Beiträge, Überschrift, ein-/ausblenden.
 * Die Auswahl wirkt beim Ausgeben auf die markierten Blöcke (CSS-Klassen rv-sec-*, rv-q-*, rv-h-*),
 * bleibt also auch erhalten, wenn die Startseite im Website-Editor bearbeitet wurde.
 *
 * @package rv-sulz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kategorie-ID über den Slug finden (Vorgabe: Kunstrad / Radball), sonst Ersatz-ID.
 *
 * @param string $slug     Kategorie-Slug.
 * @param int    $fallback Ersatz-ID.
 * @return int
 */
function rv_sulz_cat_by_slug( $slug, $fallback ) {
	$term = get_term_by( 'slug', $slug, 'category' );
	return $term ? (int) $term->term_id : (int) $fallback;
}

/**
 * Vorgabewerte.
 *
 * @return array
 */
function rv_sulz_fp_defaults() {
	return array(
		'rv_fp_show_hero'   => true,
		'rv_fp_slider_cats' => '',
		'rv_fp_slider_count' => 5,
		'rv_fp_slider_auto' => true,
		'rv_fp_slider_speed' => 6,
		'rv_fp_hero_cat'    => 0,
		'rv_fp_show_news'   => true,
		'rv_fp_col1_cat'    => rv_sulz_cat_by_slug( 'kunstrad', 3 ),
		'rv_fp_col1_title'  => '',
		'rv_fp_col1_count'  => 4,
		'rv_fp_col2_cat'    => rv_sulz_cat_by_slug( 'radball', 4 ),
		'rv_fp_col2_title'  => '',
		'rv_fp_col2_count'  => 4,
		'rv_fp_show_col3'   => true,
		'rv_fp_col3_cat'    => rv_sulz_cat_by_slug( 'allgemein', 1 ),
		'rv_fp_col3_title'  => 'Verein aktuell',
		'rv_fp_col3_count'  => 4,
		'rv_fp_col3_maxage' => 12,
		'rv_fp_show_band'   => true,
		'rv_fp_show_grid'   => true,
		'rv_fp_grid_title'  => 'Neuigkeiten',
		'rv_fp_grid_cat'    => 0,
		'rv_fp_grid_count'  => 6,
		'rv_fp_show_cta'    => true,
	);
}

/**
 * Einstellung lesen.
 *
 * @param string $key Schlüssel.
 * @return mixed
 */
function rv_sulz_fp( $key ) {
	$d = rv_sulz_fp_defaults();
	return get_theme_mod( $key, isset( $d[ $key ] ) ? $d[ $key ] : null );
}

/**
 * Kategorien des Karussells (leer = alle).
 *
 * @return int[]
 */
function rv_sulz_fp_slider_cats() {
	return rv_sulz_sanitize_id_list_array( rv_sulz_fp( 'rv_fp_slider_cats' ) );
}

/**
 * Kommagetrennte ID-Liste in Zahlen umwandeln.
 *
 * @param mixed $v Wert.
 * @return int[]
 */
function rv_sulz_sanitize_id_list_array( $v ) {
	$ids = is_array( $v ) ? $v : explode( ',', (string) $v );
	return array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
}

/**
 * Kommagetrennte ID-Liste bereinigen (für den Customizer).
 *
 * @param mixed $v Wert.
 * @return string
 */
function rv_sulz_sanitize_id_list( $v ) {
	return implode( ',', rv_sulz_sanitize_id_list_array( $v ) );
}

/**
 * Anzahl der Karussell-Beiträge (1–10).
 *
 * @return int
 */
function rv_sulz_fp_slider_count() {
	return min( 10, max( 1, (int) rv_sulz_fp( 'rv_fp_slider_count' ) ) );
}

/**
 * Überschrift einer News-Spalte (leer = "<Kategorie> aktuell").
 *
 * @param int $n Spalte 1 oder 2.
 * @return string
 */
function rv_sulz_fp_col_title( $n ) {
	$title = trim( (string) rv_sulz_fp( "rv_fp_col{$n}_title" ) );
	if ( '' !== $title ) {
		return $title;
	}
	$cat = (int) rv_sulz_fp( "rv_fp_col{$n}_cat" );
	$term = $cat ? get_term( $cat, 'category' ) : null;
	return ( $term && ! is_wp_error( $term ) ) ? $term->name . ' aktuell' : 'Aktuell';
}

/**
 * Link "Alle →" einer News-Spalte.
 *
 * @param int $n Spalte 1 oder 2.
 * @return string
 */
function rv_sulz_fp_col_link( $n ) {
	$cat  = (int) rv_sulz_fp( "rv_fp_col{$n}_cat" );
	$link = $cat ? get_category_link( $cat ) : '';
	if ( ! $link || is_wp_error( $link ) ) {
		$page = get_option( 'page_for_posts' );
		$link = $page ? get_permalink( $page ) : home_url( '/' );
	}
	return $link;
}

/**
 * Customizer-Bereich "Startseite".
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function rv_sulz_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'rv_sulz_frontpage',
		array(
			'title'       => __( 'Startseite', 'rv-sulz' ),
			'description' => __( 'Welche Kategorien in welchem Bereich der Startseite erscheinen.', 'rv-sulz' ),
			'priority'    => 30,
		)
	);

	$cats = array( 0 => __( '– Alle Kategorien –', 'rv-sulz' ) );
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $c ) {
		$cats[ $c->term_id ] = $c->name;
	}

	$d   = rv_sulz_fp_defaults();
	$add = function ( $id, $label, $type, $extra = array() ) use ( $wp_customize, $d ) {
		$sanitize = array(
			'checkbox' => 'rv_sulz_sanitize_checkbox',
			'select'   => 'absint',
			'number'   => 'absint',
			'text'     => 'sanitize_text_field',
		);
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $d[ $id ],
				'sanitize_callback' => $sanitize[ $type ],
			)
		);
		$wp_customize->add_control(
			$id,
			array_merge(
				array(
					'label'   => $label,
					'section' => 'rv_sulz_frontpage',
					'type'    => $type,
				),
				$extra
			)
		);
	};
	$num = array( 'input_attrs' => array( 'min' => 1, 'max' => 12, 'step' => 1 ) );

	$add( 'rv_fp_show_hero', __( 'Top-Beiträge (Karussell und Kacheln) anzeigen', 'rv-sulz' ), 'checkbox' );

	// Karussell: mehrere Kategorien wählbar (keine gewählt = alle Kategorien).
	if ( ! class_exists( 'RV_Sulz_Category_Checklist_Control' ) ) {
		require_once get_template_directory() . '/inc/customize-category-checklist.php';
	}
	$wp_customize->add_setting(
		'rv_fp_slider_cats',
		array(
			'default'           => $d['rv_fp_slider_cats'],
			'sanitize_callback' => 'rv_sulz_sanitize_id_list',
		)
	);
	$wp_customize->add_control(
		new RV_Sulz_Category_Checklist_Control(
			$wp_customize,
			'rv_fp_slider_cats',
			array(
				'label'       => __( 'Karussell: Kategorien', 'rv-sulz' ),
				'description' => __( 'Aus welchen Kategorien das große Karussell seine Beiträge holt. Nichts angehakt = alle Kategorien.', 'rv-sulz' ),
				'section'     => 'rv_sulz_frontpage',
			)
		)
	);
	$add( 'rv_fp_slider_count', __( 'Karussell: Anzahl Beiträge', 'rv-sulz' ), 'number', array( 'input_attrs' => array( 'min' => 1, 'max' => 10, 'step' => 1 ) ) );
	$add( 'rv_fp_slider_auto', __( 'Karussell: automatisch weiterblättern', 'rv-sulz' ), 'checkbox' );
	$add( 'rv_fp_slider_speed', __( 'Karussell: Sekunden pro Beitrag', 'rv-sulz' ), 'number', array( 'input_attrs' => array( 'min' => 3, 'max' => 20, 'step' => 1 ) ) );
	$add(
		'rv_fp_hero_cat',
		__( 'Kleine Kacheln rechts: Kategorie', 'rv-sulz' ),
		'select',
		array(
			'choices'     => $cats,
			'description' => __( 'Die neuesten Beiträge dieser Kategorie (z. B. Ankündigungen) stehen rechts neben dem Karussell und laufen nicht im Karussell mit. Gibt es weniger als zwei, wird mit den neuesten anderen Beiträgen aufgefüllt.', 'rv-sulz' ),
		)
	);

	$add( 'rv_fp_show_news', __( 'News-Spalten anzeigen', 'rv-sulz' ), 'checkbox' );
	$add( 'rv_fp_col1_cat', __( 'Linke Spalte: Kategorie', 'rv-sulz' ), 'select', array( 'choices' => $cats ) );
	$add( 'rv_fp_col1_title', __( 'Linke Spalte: Überschrift (leer = „Kategorie aktuell“)', 'rv-sulz' ), 'text' );
	$add( 'rv_fp_col1_count', __( 'Linke Spalte: Anzahl Beiträge', 'rv-sulz' ), 'number', $num );
	$add( 'rv_fp_col2_cat', __( 'Rechte Spalte: Kategorie', 'rv-sulz' ), 'select', array( 'choices' => $cats ) );
	$add( 'rv_fp_col2_title', __( 'Rechte Spalte: Überschrift (leer = „Kategorie aktuell“)', 'rv-sulz' ), 'text' );
	$add( 'rv_fp_col2_count', __( 'Rechte Spalte: Anzahl Beiträge', 'rv-sulz' ), 'number', $num );
	$add( 'rv_fp_show_col3', __( 'Dritte Spalte („Verein aktuell“) anzeigen', 'rv-sulz' ), 'checkbox' );
	$add( 'rv_fp_col3_cat', __( 'Dritte Spalte: Kategorie', 'rv-sulz' ), 'select', array( 'choices' => $cats ) );
	$add( 'rv_fp_col3_title', __( 'Dritte Spalte: Überschrift (leer = „Kategorie aktuell“)', 'rv-sulz' ), 'text' );
	$add( 'rv_fp_col3_count', __( 'Dritte Spalte: Anzahl Beiträge', 'rv-sulz' ), 'number', $num );
	$add( 'rv_fp_col3_maxage', __( 'Dritte Spalte: nur Beiträge der letzten … Monate (0 = alle)', 'rv-sulz' ), 'number', array( 'input_attrs' => array( 'min' => 0, 'max' => 120, 'step' => 1 ) ) );

	$add( 'rv_fp_show_band', __( 'Blaues Sparten-Band anzeigen', 'rv-sulz' ), 'checkbox' );

	$add( 'rv_fp_show_grid', __( 'Neuigkeiten-Raster anzeigen (nur ältere Startseiten-Vorlage)', 'rv-sulz' ), 'checkbox' );
	$add( 'rv_fp_grid_title', __( 'Neuigkeiten: Überschrift', 'rv-sulz' ), 'text' );
	$add( 'rv_fp_grid_cat', __( 'Neuigkeiten: Kategorie', 'rv-sulz' ), 'select', array( 'choices' => $cats ) );
	$add( 'rv_fp_grid_count', __( 'Neuigkeiten: Anzahl Beiträge pro Seite', 'rv-sulz' ), 'number', $num );

	$add( 'rv_fp_show_cta', __( '„Komm ins Training!“ anzeigen (nur ältere Startseiten-Vorlage)', 'rv-sulz' ), 'checkbox' );
}
add_action( 'customize_register', 'rv_sulz_customize_register' );

/**
 * Checkbox bereinigen.
 *
 * @param mixed $v Wert.
 * @return bool
 */
function rv_sulz_sanitize_checkbox( $v ) {
	return (bool) $v;
}

/**
 * Hat der Block eine bestimmte Klasse?
 *
 * @param array  $attrs Block-Attribute.
 * @param string $cls   Klasse.
 * @return bool
 */
function rv_sulz_has_class( $attrs, $cls ) {
	return isset( $attrs['className'] ) && in_array( $cls, preg_split( '/\s+/', $attrs['className'] ), true );
}

/**
 * Abfrage eines Query-Blocks setzen.
 *
 * @param array $parsed_block Block.
 * @param mixed $cat          Kategorie-ID oder Liste von IDs (0/leer = alle).
 * @param int   $count        Anzahl.
 * @param int   $offset       Versatz.
 * @return array
 */
function rv_sulz_set_query( $parsed_block, $cat, $count, $offset ) {
	$q = isset( $parsed_block['attrs']['query'] ) ? $parsed_block['attrs']['query'] : array();
	$q['perPage'] = max( 1, (int) $count );
	$q['offset']  = max( 0, (int) $offset );
	$cats         = rv_sulz_sanitize_id_list_array( $cat );
	if ( $cats ) {
		$q['taxQuery'] = array( 'category' => $cats );
	} else {
		unset( $q['taxQuery'] );
	}
	$parsed_block['attrs']['query'] = $q;
	return $parsed_block;
}

/**
 * Vor dem Ausgeben: Abfragen der Startseite anpassen.
 *
 * @param array $parsed_block Block.
 * @return array
 */
function rv_sulz_fp_query_data( $parsed_block ) {
	if ( empty( $parsed_block['blockName'] ) || 'core/query' !== $parsed_block['blockName'] || empty( $parsed_block['attrs']['className'] ) ) {
		return $parsed_block;
	}
	$a = $parsed_block['attrs'];

	// Großes Karussell: mehrere Beiträge aus den gewählten Kategorien –
	// ohne die Beiträge, die rechts fest als Kachel stehen (z. B. Ankündigungen).
	if ( rv_sulz_has_class( $a, 'rv-q-hero-main' ) ) {
		$parsed_block = rv_sulz_set_query( $parsed_block, rv_sulz_fp_slider_cats(), rv_sulz_fp_slider_count(), 0 );
		$parsed_block['attrs']['query']['rvExclude'] = rv_sulz_fp_side_cat_ids();
		return $parsed_block;
	}
	// Zwei kleine Kacheln rechts: feste Liste (Kategorie zuerst, Rest mit den neuesten Beiträgen aufgefüllt).
	if ( rv_sulz_has_class( $a, 'rv-q-hero-side' ) ) {
		$parsed_block = rv_sulz_set_query( $parsed_block, 0, 2, 0 );
		$parsed_block['attrs']['query']['rvInclude'] = rv_sulz_fp_side_ids();
		return $parsed_block;
	}
	foreach ( array( 1, 2, 3 ) as $n ) {
		if ( rv_sulz_has_class( $a, "rv-q-col-$n" ) ) {
			$parsed_block = rv_sulz_set_query( $parsed_block, (int) rv_sulz_fp( "rv_fp_col{$n}_cat" ), (int) rv_sulz_fp( "rv_fp_col{$n}_count" ), 0 );
			// Beiträge, die oben oder in einer Spalte links davon schon stehen, nicht noch einmal zeigen.
			$parsed_block['attrs']['query']['rvExclude'] = rv_sulz_fp_col_exclude( $n );
			// „Verein aktuell“: keine veralteten Beiträge (z. B. Corona 2020) – Höchstalter im Customizer.
			if ( 3 === $n && (int) rv_sulz_fp( 'rv_fp_col3_maxage' ) > 0 ) {
				$parsed_block['attrs']['query']['rvMaxAge'] = (int) rv_sulz_fp( 'rv_fp_col3_maxage' );
			}
			return $parsed_block;
		}
	}
	// Beitragsseite: „Weitere Neuigkeiten“ ohne den gerade gelesenen Beitrag.
	if ( rv_sulz_has_class( $a, 'rv-q-related' ) ) {
		$current = is_singular() ? (int) get_queried_object_id() : 0;
		if ( $current ) {
			$parsed_block['attrs']['query']['rvExclude'] = array( $current );
		}
		return $parsed_block;
	}
	if ( rv_sulz_has_class( $a, 'rv-q-grid' ) ) {
		// Beiträge, die oben schon im Karussell oder als Kachel stehen, überspringen.
		$parsed_block = rv_sulz_set_query( $parsed_block, (int) rv_sulz_fp( 'rv_fp_grid_cat' ), (int) rv_sulz_fp( 'rv_fp_grid_count' ), 0 );
		$parsed_block['attrs']['query']['rvExclude'] = rv_sulz_fp_hero_ids();
		return $parsed_block;
	}
	return $parsed_block;
}
add_filter( 'render_block_data', 'rv_sulz_fp_query_data' );

/**
 * Beitrags-IDs wie im Query-Block abfragen (neueste zuerst, ohne „oben halten“).
 *
 * @param int[] $cats    Kategorien (leer = alle).
 * @param int   $count   Anzahl.
 * @param int[] $exclude Auszuschließende IDs.
 * @return int[]
 */
function rv_sulz_fp_post_ids( $cats, $count, $exclude = array() ) {
	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => $count,
		'orderby'             => 'date',
		'order'               => 'DESC',
		'fields'              => 'ids',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( $cats ) {
		$args['category__in'] = $cats;
	}
	if ( $exclude ) {
		$args['post__not_in'] = $exclude;
	}
	return array_map( 'intval', get_posts( $args ) );
}

/**
 * IDs der Beiträge im großen Karussell.
 *
 * @return int[]
 */
function rv_sulz_fp_slider_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = rv_sulz_fp( 'rv_fp_show_hero' ) ? rv_sulz_fp_post_ids( rv_sulz_fp_slider_cats(), rv_sulz_fp_slider_count(), rv_sulz_fp_side_cat_ids() ) : array();
	}
	return $ids;
}

/**
 * Neueste Beiträge der Kategorie für die Kacheln rechts (z. B. Ankündigungen), höchstens zwei.
 * Ohne gewählte Kategorie leer – dann gilt die alte Reihenfolge (Karussell zuerst).
 *
 * @return int[]
 */
function rv_sulz_fp_side_cat_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$cats = rv_sulz_sanitize_id_list_array( rv_sulz_fp( 'rv_fp_hero_cat' ) );
		$ids  = ( $cats && rv_sulz_fp( 'rv_fp_show_hero' ) ) ? rv_sulz_fp_post_ids( $cats, 2 ) : array();
	}
	return $ids;
}

/**
 * Beiträge der zwei Kacheln rechts: erst die der gewählten Kategorie,
 * dann mit den neuesten übrigen Beiträgen aufgefüllt (nie doppelt mit dem Karussell).
 *
 * @return int[]
 */
function rv_sulz_fp_side_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$ids = array();
	if ( ! rv_sulz_fp( 'rv_fp_show_hero' ) ) {
		return $ids;
	}
	$ids  = rv_sulz_fp_side_cat_ids();
	$need = 2 - count( $ids );
	if ( $need > 0 ) {
		$ids = array_merge( $ids, rv_sulz_fp_post_ids( array(), $need, array_merge( $ids, rv_sulz_fp_slider_ids() ) ) );
	}
	return $ids;
}

/**
 * IDs aller Beiträge im oberen Bereich (Karussell + zwei Kacheln rechts).
 *
 * @return int[]
 */
function rv_sulz_fp_hero_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$ids = array();
	if ( ! rv_sulz_fp( 'rv_fp_show_hero' ) ) {
		return $ids;
	}
	$ids = array_values( array_unique( array_merge( rv_sulz_fp_slider_ids(), rv_sulz_fp_side_ids() ) ) );
	return $ids;
}

/**
 * Auszuschließende Beiträge für News-Spalte $n: alles aus dem oberen Bereich
 * plus die Beiträge der Spalten links davon (ein Beitrag in Radball + Allgemein erscheint nur einmal).
 *
 * @param int $n Spalte 1–3.
 * @return int[]
 */
function rv_sulz_fp_col_exclude( $n ) {
	static $cache = array();
	if ( isset( $cache[ $n ] ) ) {
		return $cache[ $n ];
	}
	$ex = rv_sulz_fp_hero_ids();
	for ( $k = 1; $k < $n; $k++ ) {
		if ( 3 === $k && ! rv_sulz_fp( 'rv_fp_show_col3' ) ) {
			continue;
		}
		$ids = rv_sulz_fp_post_ids(
			rv_sulz_sanitize_id_list_array( rv_sulz_fp( "rv_fp_col{$k}_cat" ) ),
			max( 1, (int) rv_sulz_fp( "rv_fp_col{$k}_count" ) ),
			rv_sulz_fp_col_exclude( $k )
		);
		$ex = array_merge( $ex, $ids );
	}
	$cache[ $n ] = array_values( array_unique( $ex ) );
	return $cache[ $n ];
}

/**
 * Ausschlussliste (rvExclude) aus dem Block-Kontext in die Abfrage übernehmen.
 *
 * @param array    $query Abfrage-Argumente.
 * @param WP_Block $block Block „Beitragsliste“.
 * @return array
 */
function rv_sulz_fp_query_exclude( $query, $block ) {
	// Feste Liste (rvInclude): genau diese Beiträge in dieser Reihenfolge.
	if ( isset( $block->context['query']['rvInclude'] ) && is_array( $block->context['query']['rvInclude'] ) ) {
		$ids = array_map( 'intval', $block->context['query']['rvInclude'] );
		unset( $query['tax_query'], $query['offset'], $query['post__not_in'] );
		$query['post__in']       = $ids ? $ids : array( 0 );
		$query['orderby']        = 'post__in';
		$query['posts_per_page'] = max( 1, count( $ids ) );
		return $query;
	}
	if ( ! empty( $block->context['query']['rvExclude'] ) && is_array( $block->context['query']['rvExclude'] ) ) {
		$not_in                = isset( $query['post__not_in'] ) ? (array) $query['post__not_in'] : array();
		$query['post__not_in'] = array_values( array_unique( array_merge( $not_in, array_map( 'intval', $block->context['query']['rvExclude'] ) ) ) );
	}
	if ( ! empty( $block->context['query']['rvMaxAge'] ) ) {
		$query['date_query'] = array(
			array(
				'after'     => (int) $block->context['query']['rvMaxAge'] . ' months ago',
				'inclusive' => true,
			),
		);
	}
	return $query;
}
add_filter( 'query_loop_block_query_vars', 'rv_sulz_fp_query_exclude', 10, 2 );

/**
 * Die Beitragsliste und die Seitennummerierung lesen die Abfrage aus dem Block-Kontext.
 * Neuere WordPress-Versionen übernehmen geänderte Attribute dort nicht immer –
 * deshalb die Abfrage zusätzlich direkt im Kontext der Kind-Blöcke setzen.
 *
 * @param array         $context      Kontext.
 * @param array         $parsed_block Block.
 * @param WP_Block|null $parent_block Eltern-Block.
 * @return array
 */
function rv_sulz_fp_query_context( $context, $parsed_block, $parent_block = null ) {
	if ( ! $parent_block instanceof WP_Block || 'core/query' !== $parent_block->name || empty( $parent_block->attributes['className'] ) ) {
		return $context;
	}
	$fake = rv_sulz_fp_query_data(
		array(
			'blockName' => 'core/query',
			'attrs'     => array(
				'className' => $parent_block->attributes['className'],
				'query'     => isset( $context['query'] ) ? $context['query'] : array(),
			),
		)
	);
	$context['query'] = $fake['attrs']['query'];
	return $context;
}
add_filter( 'render_block_context', 'rv_sulz_fp_query_context', 10, 3 );

/**
 * Beim Ausgeben: Bereiche ausblenden, Überschriften und Links setzen.
 *
 * @param string $html  HTML.
 * @param array  $block Block.
 * @return string
 */
function rv_sulz_fp_render( $html, $block ) {
	if ( empty( $block['attrs']['className'] ) ) {
		return $html;
	}
	$a = $block['attrs'];

	// Großes Karussell: Einstellungen als Daten-Attribute, Skript nur hier laden.
	if ( 'core/query' === $block['blockName'] && rv_sulz_has_class( $a, 'rv-q-hero-main' ) ) {
		$auto  = rv_sulz_fp( 'rv_fp_slider_auto' ) ? '1' : '0';
		$speed = min( 20, max( 3, (int) rv_sulz_fp( 'rv_fp_slider_speed' ) ) );
		$html  = preg_replace(
			'/<div\b/',
			'<div data-rv-slider="1" data-rv-auto="' . $auto . '" data-rv-speed="' . $speed . '" role="region" aria-roledescription="Karussell" aria-label="' . esc_attr__( 'Aktuelle Beiträge', 'rv-sulz' ) . '"',
			$html,
			1
		);
		wp_enqueue_script( 'rv-sulz-hero-slider', get_template_directory_uri() . '/assets/js/hero-slider.js', array(), RV_SULZ_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		return $html;
	}

	// Dritte News-Spalte ausblenden, wenn im Customizer abgewählt.
	if ( 'core/column' === $block['blockName'] && rv_sulz_has_class( $a, 'rv-col-3' ) && ! rv_sulz_fp( 'rv_fp_show_col3' ) ) {
		return '';
	}
	// … oder wenn nach dem Höchstalter kein Beitrag übrig bleibt (sonst nur Überschrift ohne Inhalt).
	if ( 'core/column' === $block['blockName'] && rv_sulz_has_class( $a, 'rv-col-3' ) && false === strpos( $html, 'wp-block-post-template' ) ) {
		return '';
	}

	if ( 'core/group' === $block['blockName'] ) {
		$sections = array(
			'rv-sec-hero' => 'rv_fp_show_hero',
			'rv-sec-news' => 'rv_fp_show_news',
			'rv-sec-band' => 'rv_fp_show_band',
			'rv-sec-grid' => 'rv_fp_show_grid',
			'rv-sec-cta'  => 'rv_fp_show_cta',
		);
		foreach ( $sections as $cls => $key ) {
			if ( rv_sulz_has_class( $a, $cls ) && ! rv_sulz_fp( $key ) ) {
				return '';
			}
		}
		return $html;
	}

	if ( 'core/heading' === $block['blockName'] ) {
		$text = null;
		if ( rv_sulz_has_class( $a, 'rv-h-col-1' ) ) {
			$text = rv_sulz_fp_col_title( 1 );
		} elseif ( rv_sulz_has_class( $a, 'rv-h-col-2' ) ) {
			$text = rv_sulz_fp_col_title( 2 );
		} elseif ( rv_sulz_has_class( $a, 'rv-h-col-3' ) ) {
			$text = rv_sulz_fp_col_title( 3 );
		} elseif ( rv_sulz_has_class( $a, 'rv-h-grid' ) ) {
			$text = trim( (string) rv_sulz_fp( 'rv_fp_grid_title' ) );
			$text = '' === $text ? null : $text;
		}
		if ( null !== $text ) {
			$html = preg_replace( '/(<h[1-6][^>]*>)[\s\S]*?(<\/h[1-6]>)/', '$1' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), esc_html( $text ) ) . '$2', $html, 1 );
		}
		return $html;
	}

	if ( 'core/paragraph' === $block['blockName'] ) {
		foreach ( array( 1, 2, 3 ) as $n ) {
			if ( rv_sulz_has_class( $a, "rv-l-col-$n" ) ) {
				$url  = esc_url( rv_sulz_fp_col_link( $n ) );
				$html = preg_replace( '/href="[^"]*"/', 'href="' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $url ) . '"', $html, 1 );
			}
		}
	}
	return $html;
}
add_filter( 'render_block', 'rv_sulz_fp_render', 10, 2 );
