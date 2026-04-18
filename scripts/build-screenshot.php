<?php
/**
 * Build the child theme's screenshot.png (1200x900) using GD.
 * Minimal, brand-aligned thumbnail for the Appearance → Themes card.
 */

$out = dirname( __DIR__ ) . '/cyre-divi-child/screenshot.png';

$w = 1200;
$h = 900;

$im = imagecreatetruecolor( $w, $h );

// Brand palette (keep in sync with assets/css/variables.css)
$cream    = imagecolorallocate( $im, 0xFA, 0xF7, 0xF2 );
$navy     = imagecolorallocate( $im, 0x1A, 0x3C, 0x6E );
$burgundy = imagecolorallocate( $im, 0xA6, 0x31, 0x0B );
$gold     = imagecolorallocate( $im, 0xC8, 0x9B, 0x3C );
$ink      = imagecolorallocate( $im, 0x1a, 0x1a, 0x1a );
$muted    = imagecolorallocate( $im, 0x66, 0x66, 0x66 );
$line     = imagecolorallocate( $im, 0xe5, 0xe1, 0xd8 );

// Background
imagefilledrectangle( $im, 0, 0, $w, $h, $cream );

// Navy top band
imagefilledrectangle( $im, 0, 0, $w, 120, $navy );

// Burgundy rule
imagefilledrectangle( $im, 0, 120, $w, 126, $burgundy );

// Gold dot
imagefilledellipse( $im, 80, 60, 16, 16, $gold );

// Workaround for no custom font: use built-in GD fonts (1..5) and stacked lines.
// Big title in GD font 5 (scaled up via imagestringscaled not available —
// emulate by drawing multiple times offset).
$title = 'CYRE PARTNERS';
$subtitle = 'Divi child theme — clean CSS, tokens, and layout';

// Title (built-in GD font 5 is 9x15 per glyph)
imagestring( $im, 5, 110, 45, $title, $cream );

// Big "mark" block
imagefilledrectangle( $im, 100, 240, 220, 360, $navy );
imagefilledrectangle( $im, 220, 240, 340, 360, $burgundy );
imagefilledrectangle( $im, 340, 240, 460, 360, $gold );

// Tagline strip
imagestring( $im, 5, 100, 400, 'COMPLY   .   GROW   .   LEGACY', $burgundy );

// Card row (three boxes)
$card_y = 480;
$card_h = 260;
$pad = 40;
$card_w = ( $w - ( 4 * $pad ) ) / 3;

for ( $i = 0; $i < 3; $i++ ) {
    $x1 = $pad + $i * ( $card_w + $pad );
    $x2 = $x1 + $card_w;
    imagefilledrectangle( $im, $x1, $card_y, $x2, $card_y + $card_h, 0xFFFFFF );
    imagerectangle( $im, $x1, $card_y, $x2, $card_y + $card_h, $line );
    imagefilledrectangle( $im, $x1, $card_y, $x1 + 6, $card_y + $card_h, $burgundy );

    $labels = array(
        array( 'NAVIGATOR',       'Seasons 1-5' ),
        array( 'PLATEAU BREAKER', 'Growth' ),
        array( 'LEGACY ARCHITECT','Exit' ),
    );
    imagestring( $im, 4, $x1 + 20, $card_y + 24, $labels[$i][1], $muted );
    imagestring( $im, 5, $x1 + 20, $card_y + 56, $labels[$i][0], $navy );

    // fake body copy lines
    for ( $l = 0; $l < 4; $l++ ) {
        $ly = $card_y + 110 + $l * 22;
        imagefilledrectangle( $im, $x1 + 20, $ly, $x2 - ( 20 + $l * 12 ), $ly + 8, $line );
    }
}

// Footer strip
imagefilledrectangle( $im, 0, $h - 80, $w, $h, $navy );
imagestring( $im, 3, 40, $h - 52, 'cyrepartners.com.au  .  Tamworth NSW', $cream );

imagepng( $im, $out );
imagedestroy( $im );
echo "Wrote {$out} (" . filesize( $out ) . " bytes)\n";
