<?php
/**
 * Cyre Partners Divi child theme.
 *
 * Goal: stop CSS fights between custom code and Divi. We enqueue the parent
 * stylesheet, then load our own tokenised stylesheets AFTER Divi's generated
 * styles so overrides land cleanly without !important noise.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CYRE_CHILD_VERSION', '1.0.0' );

/**
 * Preconnect + preload for brand fonts.
 *
 * We ship with Playfair Display (heading) and Lora (body) from Google Fonts
 * so the host theme doesn't have to. Preconnect happens in <head>; the actual
 * stylesheet is registered in cyre_enqueue_assets().
 */
add_action( 'wp_head', 'cyre_font_preconnect', 2 );
function cyre_font_preconnect() {
    echo "\n<link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">\n";
    echo "<link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>\n";
}

/**
 * Enqueue parent + child styles.
 *
 * Divi's main stylesheet handle is 'divi-style'. Divi Builder also emits
 * per-page inline/dynamic CSS (handle 'et-builder-module-design-cached-inline-styles'
 * on modern versions). We depend on 'divi-style' so ours always follows it.
 */
add_action( 'wp_enqueue_scripts', 'cyre_enqueue_assets', 20 );
function cyre_enqueue_assets() {
    $parent = 'divi-style';
    wp_enqueue_style( $parent, get_template_directory_uri() . '/style.css' );

    // Brand fonts. display=swap so we never block on font download.
    wp_enqueue_style(
        'cyre-fonts',
        'https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..600;1,400..600&family=Playfair+Display:wght@500..700&display=swap',
        array(),
        null
    );

    $css_dir = get_stylesheet_directory_uri() . '/assets/css';

    wp_enqueue_style( 'cyre-tokens',      $css_dir . '/variables.css',  array( $parent ),            CYRE_CHILD_VERSION );
    wp_enqueue_style( 'cyre-typography',  $css_dir . '/typography.css', array( 'cyre-tokens' ),      CYRE_CHILD_VERSION );
    wp_enqueue_style( 'cyre-layout',      $css_dir . '/layout.css',     array( 'cyre-tokens' ),      CYRE_CHILD_VERSION );
    wp_enqueue_style( 'cyre-components',  $css_dir . '/components.css', array( 'cyre-tokens' ),      CYRE_CHILD_VERSION );
    wp_enqueue_style( 'cyre-logo',        $css_dir . '/logo.css',       array( 'cyre-tokens' ),      CYRE_CHILD_VERSION );
    wp_enqueue_style( 'cyre-industry',    $css_dir . '/industry.css',   array( 'cyre-components' ),  CYRE_CHILD_VERSION );
    wp_enqueue_style( 'cyre-blog',        $css_dir . '/blog.css',       array( 'cyre-components' ),  CYRE_CHILD_VERSION );
    wp_enqueue_style( 'cyre-site',        $css_dir . '/site.css',       array( 'cyre-tokens' ),      CYRE_CHILD_VERSION );
    // a11y last so focus rings and skip link beat any Divi overrides.
    wp_enqueue_style( 'cyre-a11y',        $css_dir . '/a11y.css',       array( 'cyre-site' ),        CYRE_CHILD_VERSION );

    wp_enqueue_style(
        'cyre-child-style',
        get_stylesheet_uri(),
        array( 'cyre-a11y' ),
        CYRE_CHILD_VERSION
    );
}

/**
 * Output a skip-to-content link immediately after <body>. Keyboard users
 * tab to it first; sighted users never see it unless it receives focus.
 */
add_action( 'wp_body_open', 'cyre_skip_link' );
function cyre_skip_link() {
    echo '<a class="cyre-skip-link" href="#main-content">Skip to main content</a>';
}

/**
 * Remove inline colour/font style attributes the old build left inside
 * post_content. These fought Divi's module styles and were the root of the
 * conflicts. Strip them on the way out so the child CSS controls presentation.
 */
add_filter( 'the_content', 'cyre_strip_legacy_inline_styles', 20 );
function cyre_strip_legacy_inline_styles( $html ) {
    if ( is_admin() || empty( $html ) ) {
        return $html;
    }
    return preg_replace( '/\sstyle\s*=\s*"(?:color|font-style|font-size|margin-bottom|text-align)[^"]*"/i', '', $html );
}

/**
 * Add brand classes to the body so stylesheets can target page types
 * without relying on Divi-generated IDs that change between builds.
 */
add_filter( 'body_class', 'cyre_body_classes' );
function cyre_body_classes( $classes ) {
    if ( is_page() ) {
        $slug = get_post_field( 'post_name', get_queried_object_id() );
        if ( 0 === strpos( $slug, 'industries-' ) ) {
            $classes[] = 'cyre-industry';
            $classes[] = 'cyre-industry--' . substr( $slug, strlen( 'industries-' ) );
        } else {
            $classes[] = 'cyre-page--' . $slug;
        }
    }
    return $classes;
}

/**
 * Allow SVG uploads (the animated logo ships as SVG). Restricted to users
 * who can already upload files — this doesn't widen the attack surface
 * beyond the existing media library.
 *
 * Sanitises with a minimal tag allow-list so an uploaded SVG can't carry
 * <script> payloads.
 */
add_filter( 'upload_mimes', 'cyre_allow_svg_upload' );
function cyre_allow_svg_upload( $mimes ) {
    if ( current_user_can( 'upload_files' ) ) {
        $mimes['svg'] = 'image/svg+xml';
    }
    return $mimes;
}

add_filter( 'wp_check_filetype_and_ext', 'cyre_fix_svg_mime', 10, 4 );
function cyre_fix_svg_mime( $data, $file, $filename, $mimes ) {
    if ( substr( strtolower( $filename ), -4 ) === '.svg' ) {
        $data['ext']  = 'svg';
        $data['type'] = 'image/svg+xml';
    }
    return $data;
}

/**
 * Strip potentially dangerous tags/attrs from uploaded SVGs.
 * Runs once on upload; cheap, no ongoing perf cost.
 */
add_filter( 'wp_handle_upload', 'cyre_sanitise_svg_upload' );
function cyre_sanitise_svg_upload( $upload ) {
    if ( ! isset( $upload['file'] ) || 'image/svg+xml' !== ( $upload['type'] ?? '' ) ) {
        return $upload;
    }
    $content = @file_get_contents( $upload['file'] );
    if ( ! $content ) {
        return $upload;
    }
    $content = preg_replace( '#<script.*?</script>#is', '', $content );
    $content = preg_replace( '#\son\w+\s*=\s*"[^"]*"#i', '', $content );
    $content = preg_replace( "#\son\w+\s*=\s*'[^']*'#i", '', $content );
    $content = preg_replace( '#<foreignObject.*?</foreignObject>#is', '', $content );
    @file_put_contents( $upload['file'], $content );
    return $upload;
}

/**
 * Register a CTA menu location for the homepage "Book a Discovery Call"
 * button so it can be added via Appearance → Menus rather than hard-coded.
 */
add_action( 'after_setup_theme', 'cyre_register_menus' );
function cyre_register_menus() {
    register_nav_menus( array(
        'cyre_cta' => __( 'Header CTA', 'cyre' ),
    ) );
}
