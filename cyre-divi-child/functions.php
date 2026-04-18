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

    $css_dir = get_stylesheet_directory_uri() . '/assets/css';

    wp_enqueue_style( 'cyre-tokens',      $css_dir . '/variables.css',  array( $parent ),        CYRE_CHILD_VERSION );
    wp_enqueue_style( 'cyre-typography',  $css_dir . '/typography.css', array( 'cyre-tokens' ),  CYRE_CHILD_VERSION );
    wp_enqueue_style( 'cyre-layout',      $css_dir . '/layout.css',     array( 'cyre-tokens' ),  CYRE_CHILD_VERSION );
    wp_enqueue_style( 'cyre-components',  $css_dir . '/components.css', array( 'cyre-tokens' ),  CYRE_CHILD_VERSION );
    wp_enqueue_style( 'cyre-logo',        $css_dir . '/logo.css',       array( 'cyre-tokens' ),  CYRE_CHILD_VERSION );
    wp_enqueue_style( 'cyre-industry',    $css_dir . '/industry.css',   array( 'cyre-components' ), CYRE_CHILD_VERSION );

    wp_enqueue_style(
        'cyre-child-style',
        get_stylesheet_uri(),
        array( 'cyre-industry' ),
        CYRE_CHILD_VERSION
    );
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
