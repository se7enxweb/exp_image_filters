<?php
/**
 * exp_image_filters tests that need no kernel and no database: the size arithmetic every converter and the on-demand
 * size calculation share, the data parsing and the focal point in a cut image.
 * Run: php tests/run.php (exit 1 on a failure). The conversion test with both converters: tests/convert.php.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

$root = dirname( __DIR__ );
require $root . '/classes/expimagefiltersgeometry.php';
require $root . '/classes/expimagefilterssettings.php';
require $root . '/classes/expimagefiltersfocus.php';

$fail = 0;
$n = 0;
function check( $name, $ok )
{
    global $fail, $n;
    $n++;
    if ( !$ok )
    {
        $fail++;
        echo "FAIL: $name\n";
    }
}
function f( $name, $data )
{
    return array( 'name' => $name, 'data' => $data === false ? false : explode( ';', $data ) );
}
$G = 'expImageFiltersGeometry';

// fill: always exactly the target, whatever the source shape
foreach ( array( array( 4000, 3000 ), array( 3000, 4000 ), array( 200, 100 ), array( 1, 1 ), array( 1601, 899 ) ) as $s )
{
    check( "fill size {$s[0]}x{$s[1]}", $G::resultSize( f( 'geometry/fill', '800;450' ), $s[0], $s[1] ) === array( 800, 450 ) );
    $plan = $G::fillPlan( $s[0], $s[1], array( 800, 450 ), array( 'x' => 0.5, 'y' => 0.5 ) );
    check( "fill covers {$s[0]}x{$s[1]}", $plan['scaled_width'] >= 800 && $plan['scaled_height'] >= 450 );
    check( "fill window inside {$s[0]}x{$s[1]}", $plan['x'] >= 0 && $plan['y'] >= 0 &&
           $plan['x'] + 800 <= $plan['scaled_width'] && $plan['y'] + 450 <= $plan['scaled_height'] );
}
// 4000x3000 -> 800x600, window 800x450 centered: y = 75
$plan = $G::fillPlan( 4000, 3000, array( 800, 450 ), array( 'x' => 0.5, 'y' => 0.5 ) );
check( 'fill center plan', $plan['scaled_width'] === 800 && $plan['scaled_height'] === 600 && $plan['x'] === 0 && $plan['y'] === 75 );
// focus at the top keeps the window at the top; at the bottom at the bottom edge
$plan = $G::fillPlan( 4000, 3000, array( 800, 450 ), array( 'x' => 0.5, 'y' => 0.0 ) );
check( 'fill focus top', $plan['y'] === 0 );
$plan = $G::fillPlan( 4000, 3000, array( 800, 450 ), array( 'x' => 0.5, 'y' => 1.0 ) );
check( 'fill focus bottom', $plan['y'] === 150 );
// portrait into landscape, focus on the left third
$plan = $G::fillPlan( 3000, 2000, array( 300, 300 ), array( 'x' => 0.2, 'y' => 0.5 ) );
check( 'fill focus left', $plan['scaled_width'] === 450 && $plan['x'] === 0 );
$plan = $G::fillPlan( 3000, 2000, array( 300, 300 ), array( 'x' => 0.6, 'y' => 0.5 ) );
check( 'fill focus 0.6', $plan['x'] === 120 );

// scalemin
check( 'scalemin landscape', $G::resultSize( f( 'geometry/scalemin', '600;600' ), 4000, 3000 ) === array( 800, 600 ) );
check( 'scalemin portrait', $G::resultSize( f( 'geometry/scalemin', '600;600' ), 3000, 4000 ) === array( 600, 800 ) );
check( 'scalemin enlarges', $G::resultSize( f( 'geometry/scalemin', '600;600' ), 300, 200 ) === array( 900, 600 ) );
check( 'scalemindownonly keeps small', $G::resultSize( f( 'geometry/scalemindownonly', '600;600' ), 300, 200 ) === array( 300, 200 ) );
check( 'scalemindownonly shrinks', $G::resultSize( f( 'geometry/scalemindownonly', '600;600' ), 1200, 900 ) === array( 800, 600 ) );

// pad
check( 'pad size', $G::resultSize( f( 'geometry/pad', '240;160;255;255;255' ), 1000, 1000 ) === array( 240, 160 ) );
$plan = $G::padPlan( 1000, 1000, array( 240, 160 ), true );
check( 'pad plan square', $plan['width'] === 160 && $plan['height'] === 160 && $plan['x'] === 40 && $plan['y'] === 0 );
$plan = $G::padPlan( 100, 50, array( 240, 160 ), false );
check( 'paddownonly keeps small', $plan['width'] === 100 && $plan['height'] === 50 && $plan['x'] === 70 && $plan['y'] === 55 );
$plan = $G::padPlan( 100, 50, array( 240, 160 ), true );
check( 'pad enlarges', $plan['width'] === 240 && $plan['height'] === 120 && $plan['y'] === 20 );

// borders
check( 'frame grows', $G::resultSize( f( 'border/frame', '12;255;255;255' ), 336, 216 ) === array( 360, 240 ) );
check( 'inset keeps', $G::resultSize( f( 'border/inset', '6' ), 360, 240 ) === array( 360, 240 ) );
check( 'inset width capped', $G::insetWidth( 50, 30, 90 ) === 10 );
check( 'frame invalid', $G::resultSize( f( 'border/frame', 'x' ), 10, 10 ) === null );

// sizes of filters that keep the size, unknown and invalid data
check( 'sharpen keeps', $G::resultSize( f( 'filter/sharpen', false ), 10, 20 ) === array( 10, 20 ) );
check( 'strip keeps', $G::resultSize( f( 'filter/strip', false ), 10, 20 ) === array( 10, 20 ) );
check( 'foreign filter', $G::resultSize( f( 'geometry/scale', '10;10' ), 10, 20 ) === null );
check( 'fill zero', $G::resultSize( f( 'geometry/fill', '0;10' ), 10, 20 ) === null );
check( 'fill too big', $G::resultSize( f( 'geometry/fill', '10001;10' ), 10, 20 ) === null );
check( 'fill text', $G::resultSize( f( 'geometry/fill', 'a;10' ), 10, 20 ) === null );
check( 'fill no data', $G::resultSize( f( 'geometry/fill', false ), 10, 20 ) === null );

// data parsing
check( 'color rgb', $G::color( array( 1, 2, 10, 20, 30 ), 2, 'x' ) === array( 10, 20, 30 ) );
check( 'color transparent', $G::color( array( 1, 2, 'Transparent' ), 2, 'x' ) === 'transparent' );
check( 'color default', $G::color( array( 1, 2 ), 2, array( 1, 1, 1 ) ) === array( 1, 1, 1 ) );
check( 'color out of range', $G::color( array( 300, 0, 0 ), 0, 'd' ) === 'd' );
check( 'alias focus', $G::aliasFocus( array( 1, 1, '0.5', '0.35' ) ) === array( 'x' => 0.5, 'y' => 0.35 ) );
check( 'alias focus out of range', $G::aliasFocus( array( 1, 1, '1.5', '0.35' ) ) === null );
check( 'sharpen strength', $G::sharpenStrength( array( '1.2' ), 0.6 ) === 1.2 && $G::sharpenStrength( array( '9' ), 0.6 ) === 0.6 );
check( 'sharpen always', $G::sharpenAlways( array( '1', 'always' ) ) && !$G::sharpenAlways( array( '1' ) ) );
check( 'own filters', count( $G::filterNames() ) === 9 && $G::isOwnFilter( 'geometry/fill' ) && !$G::isOwnFilter( 'geometry/crop' ) );

// focus: the focal point moved into the cut image, the order image > alias > default
$focus = expImageFiltersFocus::inCutImage( array( 'x' => 0.5, 'y' => 0.5 ), array( 'x' => 0.25, 'y' => 0.0, 'width' => 0.5, 'height' => 1.0 ) );
check( 'focus in cut image', abs( $focus['x'] - 0.5 ) < 1e-9 && abs( $focus['y'] - 0.5 ) < 1e-9 );
$focus = expImageFiltersFocus::inCutImage( array( 'x' => 0.1, 'y' => 0.9 ), array( 'x' => 0.25, 'y' => 0.0, 'width' => 0.5, 'height' => 1.0 ) );
check( 'focus clamped', $focus['x'] === 0.0 && abs( $focus['y'] - 0.9 ) < 1e-9 );
check( 'no focal', expImageFiltersFocus::inCutImage( null, null ) === null );
$focus = expImageFiltersFocus::forFill( 'x.jpg', array( 1, 1 ), array( 'x' => 0.2, 'y' => 0.3 ) );
check( 'image focus first', $focus['source'] === 'image' && $focus['x'] === 0.2 );
$focus = expImageFiltersFocus::forFill( 'x.jpg', array( 1, 1, '0.5', '0.35' ), null );
check( 'alias focus second', $focus['source'] === 'alias' && $focus['y'] === 0.35 );
$focus = expImageFiltersFocus::forFill( 'x.jpg', array( 1, 1 ), null );
check( 'default focus last', $focus['source'] === 'default' && $focus['x'] === 0.5 );
check( 'path normalized', expImageFiltersFocus::normalizePath( './var/a.jpg' ) === 'var/a.jpg' );

// a PHP Error while looking up the editor's focal point falls back to the alias or default focus
class eZImageFile { public static function fetchListByFilePath( $path ) { throw new TypeError( 'stand-in error' ); } }
class expImageFocalPoint {}
class eZContentObjectAttribute {}
check( 'image focus after a PHP error', expImageFiltersFocus::imageFocus( 'var/a.jpg' ) === null );
$focus = expImageFiltersFocus::forFill( 'var/a.jpg', array( 1, 1, '0.5', '0.35' ) );
check( 'alias focus after a PHP error', $focus['source'] === 'alias' && $focus['y'] === 0.35 );

echo ( $fail ? "FAIL" : "PASS" ) . ": $n checks, $fail failed\n";
exit( $fail ? 1 : 0 );
