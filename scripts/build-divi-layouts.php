<?php
/**
 * Build Divi Library layout JSON files from content/*.html.
 *
 * Each page's HTML is wrapped in a single Divi Code module inside a
 * Section → Row → Column structure. Importing the resulting JSON via
 * Divi Library → Import gives you a layout per page, ready to drop
 * into the matching WordPress page with two clicks.
 *
 * Run from the repo root:
 *     php scripts/build-divi-layouts.php
 */

$root    = dirname( __DIR__ );
$in_dir  = $root . '/content';
$out_dir = $root . '/divi-layouts';

if ( ! is_dir( $out_dir ) ) {
    mkdir( $out_dir, 0755, true );
}

/**
 * Pages to export. Key = slug used as the filename and post title;
 * value = source HTML file relative to /content.
 */
$pages = array(
    'home'                             => 'home.html',
    'about-us'                         => 'about.html',
    'matthew-sweeney'                  => 'matthew-sweeney.html',
    'services'                         => 'services.html',
    'contact-us'                       => 'contact.html',
    'faq'                              => 'faq.html',
    'blog'                             => 'blog.html',
    'industries-agriculture'           => 'industries/agriculture.html',
    'industries-manufacturing'         => 'industries/manufacturing.html',
    'industries-building-construction' => 'industries/building-construction.html',
    'industries-professional-services' => 'industries/professional-services.html',
    'industries-real-estate-property'  => 'industries/real-estate-property.html',
    'industries-retail-hospitality'    => 'industries/retail-hospitality.html',
    'industries-transport-logistics'   => 'industries/transport-logistics.html',
);

/**
 * Wrap raw HTML in a Divi Section → Row → Column → Code shortcode chain.
 * We escape the HTML for the shortcode attribute-safe character set Divi uses.
 */
function cyre_wrap_as_divi_shortcode( string $html ) : string {
    // Divi encodes inner HTML with @ET-DC@ wrappers for some blocks but raw
    // content inside et_pb_code is fine. We just need to keep shortcode
    // delimiters out of the HTML.
    $html = str_replace( '[', '&#91;', $html );
    $html = str_replace( ']', '&#93;', $html );

    return <<<SHORTCODE
[et_pb_section fb_built="1" admin_label="Cyre content" _builder_version="4.27.0"][et_pb_row _builder_version="4.27.0"][et_pb_column type="4_4" _builder_version="4.27.0"][et_pb_code _builder_version="4.27.0"]
{$html}
[/et_pb_code][/et_pb_column][/et_pb_row][/et_pb_section]
SHORTCODE;
}

$index = 1;
$bulk  = array(
    'context'       => 'et_builder',
    'data'          => array(),
    'post_title'    => array(),
    'post_type'     => array(),
    'presets'       => array(),
    'global_colors' => array(),
    'images'        => new stdClass(),
);

foreach ( $pages as $slug => $source ) {
    $src = $in_dir . '/' . $source;
    if ( ! file_exists( $src ) ) {
        fwrite( STDERR, "Missing: {$src}\n" );
        continue;
    }

    $html     = file_get_contents( $src );
    $shortcode = cyre_wrap_as_divi_shortcode( $html );

    // Per-page JSON — importable on its own.
    $single = array(
        'context'       => 'et_builder',
        'data'          => array( '1' => $shortcode ),
        'post_title'    => array( '1' => 'Cyre — ' . $slug ),
        'post_type'     => array( '1' => 'et_pb_layout' ),
        'presets'       => array(),
        'global_colors' => array(),
        'images'        => new stdClass(),
    );

    $out = $out_dir . '/' . $slug . '.json';
    file_put_contents( $out, json_encode( $single, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
    echo "Wrote {$out}\n";

    // Also stash it in the bulk file so you can import everything at once.
    $bulk['data'][ (string) $index ]       = $shortcode;
    $bulk['post_title'][ (string) $index ] = 'Cyre — ' . $slug;
    $bulk['post_type'][ (string) $index ]  = 'et_pb_layout';
    $index++;
}

$bulk_path = $out_dir . '/cyre-all-layouts.json';
file_put_contents( $bulk_path, json_encode( $bulk, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
echo "Wrote {$bulk_path} (bundle of " . ( $index - 1 ) . " layouts)\n";
