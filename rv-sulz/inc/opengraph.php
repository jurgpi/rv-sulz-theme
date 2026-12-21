<?php
/**
 * Vorschaudaten fürs Teilen (Open Graph): Facebook, WhatsApp, Signal, Telegram, LinkedIn …
 *
 * Gibt og:title/description/image/url u. a. aus. Bild: Beitragsbild in einer Größe unter
 * ca. 300 KB (WhatsApp zeigt größere Bilder oft nicht), sonst das Standard-Vorschaubild aus
 * dem Customizer (Website-Informationen), sonst das Website-Icon.
 *
 * Ist ein SEO-Plugin aktiv, das das selbst macht (Yoast, Rank Math, SEOPress, AIOSEO,
 * The SEO Framework), gibt das Theme nichts aus. Jetpack-eigene Tags werden abgeschaltet,
 * damit nichts doppelt im Kopf steht.
 *
 * @package rv-sulz
 */

defined( 'ABSPATH' ) || exit;

/** Übernimmt ein SEO-Plugin die Vorschaudaten? */
function rv_sulz_og_handled_elsewhere() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' )
		|| defined( 'AIOSEO_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
}

/** Jetpack (z. B. Jetpack Social) soll keine zweiten Tags ausgeben. */
add_filter( 'jetpack_enable_open_graph', function ( $enabled ) {
	return rv_sulz_og_handled_elsewhere() ? $enabled : false;
}, 99 );

/** Customizer: Standard-Vorschaubild für Seiten ohne Beitragsbild. */
function rv_sulz_og_customize( $wp_customize ) {
	$wp_customize->add_setting( 'rv_og_default_image', array(
		'default'           => 0,
		'sanitize_callback' => 'absint',
	) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'rv_og_default_image', array(
		'label'       => __( 'Vorschaubild beim Teilen', 'rv-sulz' ),
		'description' => __( 'Wird bei Facebook, WhatsApp & Co. gezeigt, wenn eine Seite kein Beitragsbild hat. Ideal: 1200 × 630 px, Querformat.', 'rv-sulz' ),
		'section'     => 'title_tagline',
		'mime_type'   => 'image',
		'priority'    => 90,
	) ) );
}
add_action( 'customize_register', 'rv_sulz_og_customize' );

/**
 * Bild eines Anhangs in der größten Größe unter $max_bytes.
 *
 * @return array|null [url, width, height]
 */
function rv_sulz_og_image_src( $id, $max_bytes = 300000 ) {
	$id = (int) $id;
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return null;
	}
	$file = get_attached_file( $id );
	$meta = wp_get_attachment_metadata( $id );
	$dir  = $file ? dirname( $file ) : '';
	$sizes = array( 'large', 'medium_large', 'medium' );
	foreach ( $sizes as $size ) {
		if ( empty( $meta['sizes'][ $size ]['file'] ) ) {
			continue;
		}
		$path = $dir . '/' . $meta['sizes'][ $size ]['file'];
		$src  = wp_get_attachment_image_src( $id, $size );
		if ( $src && ( ! file_exists( $path ) || filesize( $path ) <= $max_bytes ) ) {
			return array( $src[0], (int) $src[1], (int) $src[2] );
		}
	}
	// Keine Zwischengröße (kleines Original, SVG …): Original, wenn es nicht zu groß ist.
	if ( $file && file_exists( $file ) && filesize( $file ) <= $max_bytes * 2 ) {
		$src = wp_get_attachment_image_src( $id, 'full' );
		if ( $src ) {
			return array( $src[0], (int) $src[1], (int) $src[2] );
		}
	}
	// Sonst die kleinste vorhandene Zwischengröße.
	$src = wp_get_attachment_image_src( $id, 'medium' );
	return $src ? array( $src[0], (int) $src[1], (int) $src[2] ) : null;
}

/** Kurzbeschreibung aus Auszug oder Text, ohne HTML und Shortcodes. */
function rv_sulz_og_description() {
	if ( is_singular() && post_password_required( get_queried_object() ) ) {
		$text = ''; // Passwortgeschützt: nichts aus dem Inhalt verraten.
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		$text = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
		$text = rv_sulz_html_to_text( strip_shortcodes( excerpt_remove_blocks( $text ) ) );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$text = rv_sulz_html_to_text( term_description() );
	} else {
		$text = '';
	}
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	if ( '' === $text ) {
		$text = html_entity_decode( get_bloginfo( 'description' ), ENT_QUOTES, 'UTF-8' );
	}
	// Ab hier reiner Text: kein weiteres Entfernen von Tags, sonst fehlt alles nach einem „<10“.
	return mb_strlen( $text ) > 200 ? trim( mb_substr( $text, 0, 200 ) ) . '…' : $text;
}

function rv_sulz_og_tags() {
	if ( rv_sulz_og_handled_elsewhere() || is_404() || is_search() ) {
		return;
	}

	$site  = get_bloginfo( 'name' );
	$type  = 'website';
	$title = wp_get_document_title();
	$url   = home_url( add_query_arg( array() ) );
	$image = null;
	$alt   = '';

	if ( is_front_page() ) {
		$title = $site;
		$url   = home_url( '/' );
	} elseif ( is_singular() ) {
		$post  = get_queried_object();
		$title = wp_strip_all_tags( get_the_title( $post ) );
		$url   = get_permalink( $post );
		$type  = 'post' === $post->post_type ? 'article' : 'website';
		$thumb = get_post_thumbnail_id( $post );
		if ( $thumb ) {
			$image = rv_sulz_og_image_src( $thumb );
			$alt   = (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true );
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$title = single_term_title( '', false );
		$url   = get_term_link( get_queried_object() );
	}

	if ( ! $image ) {
		$image = rv_sulz_og_image_src( get_theme_mod( 'rv_og_default_image', 0 ) );
	}
	if ( ! $image && has_site_icon() ) {
		$image = array( get_site_icon_url( 512 ), 512, 512 );
	}
	if ( ! $image ) {
		$image = rv_sulz_og_image_src( get_theme_mod( 'custom_logo', 0 ) );
	}

	$tags = array(
		'og:locale'      => get_locale(),
		'og:type'        => $type,
		'og:site_name'   => $site,
		'og:title'       => $title,
		'og:description' => rv_sulz_og_description(),
		'og:url'         => is_wp_error( $url ) ? home_url( '/' ) : $url,
	);
	if ( $image ) {
		$tags['og:image']        = $image[0];
		$tags['og:image:width']  = $image[1];
		$tags['og:image:height'] = $image[2];
		if ( $alt ) {
			$tags['og:image:alt'] = $alt;
		}
	}
	if ( 'article' === $type ) {
		$tags['article:published_time'] = get_the_date( 'c', $post );
		$tags['article:modified_time']  = get_the_modified_date( 'c', $post );
	}

	echo "\n<!-- Vorschaudaten (rv-sulz) -->\n";
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( $tags['og:description'] ) );
	foreach ( $tags as $property => $content ) {
		if ( '' === (string) $content ) {
			continue;
		}
		$value = 0 === strpos( $property, 'og:image' ) && 'og:image:alt' !== $property && ! is_int( $content )
			? esc_url( $content ) : esc_attr( $content );
		printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), $value );
	}
	printf( '<meta name="twitter:card" content="%s">' . "\n", $image && $image[1] >= 600 ? 'summary_large_image' : 'summary' );
}
add_action( 'wp_head', 'rv_sulz_og_tags', 5 );
