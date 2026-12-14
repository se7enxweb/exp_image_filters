<?php
/**
 * exp_image_filters conversion test: every extra filter through BOTH converters (GD and ImageMagick), checking the
 * exact size of each result (getimagesize, and identify for ImageMagick), where a fill keeps its window, the pad and
 * border colors, and that strip drops metadata. Also checks that each converter's on-demand size calculation
 * (filterResultSize) gives the size the file really has.
 *
 * Run from the installation root:
 *   php bin/php/ezexec.php extension/exp_image_filters/tests/convert.php
 * The test images are written to var/<site>/cache/exp_image_filters_test/ (EXP_IMAGE_FILTERS_TEST_DIR overrides it)
 * and kept there for inspection. Exit code 1 on a failure.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 */
foreach ( array( 'expimagefiltersgeometry', 'expimagefilterssettings', 'expimagefiltersfocus',
                 'expimagefiltersgdhandler', 'expimagefiltersshellhandler' ) as $file )
{
    $class = str_replace( 'expimagefilters', 'expImageFilters', $file );
    $class = str_replace( array( 'geometry', 'settings', 'focus', 'gdhandler', 'shellhandler' ),
                          array( 'Geometry', 'Settings', 'Focus', 'GDHandler', 'ShellHandler' ), $class );
    if ( !class_exists( $class ) )
        require_once dirname( __DIR__ ) . '/classes/' . $file . '.php';
}

$cli = eZCLI::instance();
$dir = getenv( 'EXP_IMAGE_FILTERS_TEST_DIR' ) ?: eZSys::cacheDirectory() . '/exp_image_filters_test';
if ( !is_dir( $dir ) )
    mkdir( $dir, 0775, true );

// Counters in $GLOBALS: ezexec.php runs this file inside a function, so plain globals would not be shared
$GLOBALS['expifFail'] = 0;
$GLOBALS['expifChecks'] = 0;
$report = array();
function expifCheck( $name, $ok, $detail = '' )
{
    $GLOBALS['expifChecks']++;
    if ( !$ok )
    {
        $GLOBALS['expifFail']++;
        eZCLI::instance()->output( "FAIL: $name $detail" );
    }
}

// Test sources: a landscape split red | blue, a portrait split green over yellow, a small logo
function expifSource( $path, $width, $height, $vertical, array $first, array $second )
{
    $image = imagecreatetruecolor( $width, $height );
    $a = imagecolorallocate( $image, $first[0], $first[1], $first[2] );
    $b = imagecolorallocate( $image, $second[0], $second[1], $second[2] );
    if ( $vertical )
    {
        imagefilledrectangle( $image, 0, 0, $width - 1, (int)( $height / 2 ) - 1, $a );
        imagefilledrectangle( $image, 0, (int)( $height / 2 ), $width - 1, $height - 1, $b );
    }
    else
    {
        imagefilledrectangle( $image, 0, 0, (int)( $width / 2 ) - 1, $height - 1, $a );
        imagefilledrectangle( $image, (int)( $width / 2 ), 0, $width - 1, $height - 1, $b );
    }
    imagejpeg( $image, $path, 92 );
}
$landscape = $dir . '/source-landscape-1600x800.jpg';
$portrait = $dir . '/source-portrait-900x1600.jpg';
$logo = $dir . '/source-logo-120x60.jpg';
expifSource( $landscape, 1600, 800, false, array( 220, 30, 30 ), array( 30, 30, 220 ) );
expifSource( $portrait, 900, 1600, true, array( 30, 200, 30 ), array( 230, 220, 30 ) );
expifSource( $logo, 120, 60, false, array( 10, 10, 10 ), array( 200, 200, 200 ) );

$manager = eZImageManager::factory();
$handlers = array( 'GD' => expImageFiltersGDHandler::createFromINI( 'GD' ),
                   'ImageMagick' => expImageFiltersShellHandler::createFromINI( 'ImageMagick' ) );
$identify = trim( (string)shell_exec( 'command -v identify 2>/dev/null' ) );
// Metadata to strip: a comment written into a copy of the landscape source
$commented = $dir . '/source-landscape-commented.jpg';
if ( $identify !== '' )
    exec( 'convert ' . escapeshellarg( $landscape ) . ' -set comment exp-image-filters-test ' . escapeshellarg( $commented ) . ' 2>/dev/null' );

function expifFilters( array $texts )
{
    $filters = array();
    foreach ( $texts as $text )
    {
        $parts = explode( '=', $text, 2 );
        $filters[] = array( 'name' => $parts[0], 'data' => isset( $parts[1] ) ? explode( ';', $parts[1] ) : false );
    }
    return $filters;
}
function expifPixel( $path, $x, $y )
{
    $image = imagecreatefromstring( file_get_contents( $path ) );
    $rgb = imagecolorat( $image, $x, $y );
    return array( ( $rgb >> 16 ) & 255, ( $rgb >> 8 ) & 255, $rgb & 255 );
}
function expifNear( array $a, array $b, $tolerance = 40 )
{
    return abs( $a[0] - $b[0] ) <= $tolerance && abs( $a[1] - $b[1] ) <= $tolerance && abs( $a[2] - $b[2] ) <= $tolerance;
}

// name => source, filters, expected size, pixel checks (x, y, rgb)
$cases = array(
    'fill-center' => array( $landscape, array( 'geometry/fill=400;300' ), array( 400, 300 ), array() ),
    'fill-focus-left' => array( $landscape, array( 'geometry/fill=300;300;0.1;0.5' ), array( 300, 300 ), array( array( 150, 150, array( 220, 30, 30 ) ) ) ),
    'fill-focus-right' => array( $landscape, array( 'geometry/fill=300;300;0.9;0.5' ), array( 300, 300 ), array( array( 150, 150, array( 30, 30, 220 ) ) ) ),
    'fill-portrait-top' => array( $portrait, array( 'geometry/fill=600;200;0.5;0.0' ), array( 600, 200 ), array( array( 300, 100, array( 30, 200, 30 ) ) ) ),
    'fill-upscale' => array( $logo, array( 'geometry/fill=300;300' ), array( 300, 300 ), array() ),
    'scalemin' => array( $landscape, array( 'geometry/scalemin=600;600' ), array( 1200, 600 ), array() ),
    'scalemindownonly' => array( $logo, array( 'geometry/scalemindownonly=600;600' ), array( 120, 60 ), array() ),
    'scalemindownonly-shrink' => array( $portrait, array( 'geometry/scalemindownonly=450;450' ), array( 450, 800 ), array() ),
    'pad' => array( $portrait, array( 'geometry/pad=400;300;255;0;255' ), array( 400, 300 ), array( array( 2, 150, array( 255, 0, 255 ) ) ) ),
    'paddownonly-logo' => array( $logo, array( 'geometry/paddownonly=240;160;255;255;255' ), array( 240, 160 ), array( array( 5, 5, array( 255, 255, 255 ) ), array( 70, 80, array( 10, 10, 10 ) ) ) ),
    'frame' => array( $landscape, array( 'geometry/fill=336;216', 'border/frame=12;255;255;255' ), array( 360, 240 ), array( array( 3, 3, array( 255, 255, 255 ) ), array( 30, 120, array( 220, 30, 30 ) ) ) ),
    'inset' => array( $landscape, array( 'geometry/fill=360;240', 'border/inset=6;0;200;0' ), array( 360, 240 ), array( array( 2, 120, array( 0, 200, 0 ) ), array( 30, 120, array( 220, 30, 30 ) ) ) ),
    'fill-sharpen-strip' => array( $commented, array( 'geometry/fill=400;300', 'filter/sharpen', 'filter/strip' ), array( 400, 300 ), array() ),
    'builtin-then-fill' => array( $landscape, array( 'geometry/scaledownonly=800;800', 'geometry/fill=200;100' ), array( 200, 100 ), array() ),
);

foreach ( $handlers as $handlerName => $handler )
{
    expifCheck( "$handlerName converter available", is_object( $handler ) && $handler->isAvailable() );
    if ( !is_object( $handler ) || !$handler->isAvailable() )
        continue;
    foreach ( $cases as $caseName => $case )
    {
        list( $source, $filterTexts, $expected, $pixels ) = $case;
        if ( !is_file( $source ) )
        {
            $cli->output( "SKIP: $handlerName $caseName (no source $source)" );
            continue;
        }
        $filters = expifFilters( $filterTexts );
        foreach ( $filters as $filter )
            expifCheck( "$handlerName supports {$filter['name']}", $handler->isFilterSupported( $filter ) );
        $destination = $dir . '/' . strtolower( $handlerName ) . '-' . $caseName . '.jpg';
        @unlink( $destination );
        $sourceMime = eZMimeType::findByFileContents( $source );
        $destinationMime = eZMimeType::findByURL( $destination );
        $ok = $handler->convert( $manager, $sourceMime, $destinationMime, $filters );
        expifCheck( "$handlerName $caseName converted", $ok && is_file( $destination ) );
        if ( !is_file( $destination ) )
            continue;
        $size = getimagesize( $destination );
        $line = sprintf( '%-12s %-26s getimagesize %4dx%-4d', $handlerName, $caseName, $size[0], $size[1] );
        expifCheck( "$handlerName $caseName size", $size[0] == $expected[0] && $size[1] == $expected[1],
                    "got {$size[0]}x{$size[1]}, expected {$expected[0]}x{$expected[1]}" );
        if ( $identify !== '' )
        {
            $identified = trim( (string)shell_exec( escapeshellcmd( $identify ) . ' -format %wx%h ' . escapeshellarg( $destination ) . ' 2>/dev/null' ) );
            $line .= '  identify ' . $identified;
            expifCheck( "$handlerName $caseName identify", $identified === $expected[0] . 'x' . $expected[1], "identify $identified" );
        }
        // The on-demand size: what the converter says before converting
        $planned = array( 0 => getimagesize( $source ) );
        $width = $planned[0][0];
        $height = $planned[0][1];
        $known = true;
        foreach ( $filters as $filter )
        {
            $result = $handler->filterResultSize( $filter, $width, $height );
            if ( !is_array( $result ) )
            {
                $known = false;
                break;
            }
            list( $width, $height ) = $result;
        }
        expifCheck( "$handlerName $caseName planned size", $known && $width == $size[0] && $height == $size[1], "planned {$width}x{$height}" );
        $line .= sprintf( '  planned %dx%d', $width, $height );
        foreach ( $pixels as $pixel )
        {
            $rgb = expifPixel( $destination, $pixel[0], $pixel[1] );
            expifCheck( "$handlerName $caseName pixel {$pixel[0]},{$pixel[1]}", expifNear( $rgb, $pixel[2] ), 'got ' . implode( ',', $rgb ) );
        }
        if ( $caseName === 'fill-sharpen-strip' && $identify !== '' && $handlerName === 'ImageMagick' )
        {
            $before = trim( (string)shell_exec( escapeshellcmd( $identify ) . ' -format %c ' . escapeshellarg( $source ) . ' 2>/dev/null' ) );
            $after = trim( (string)shell_exec( escapeshellcmd( $identify ) . ' -format %c ' . escapeshellarg( $destination ) . ' 2>/dev/null' ) );
            expifCheck( 'ImageMagick strip removes the comment', $before !== '' && $after === '', "before '$before' after '$after'" );
            $line .= "  comment before '$before' after '$after'";
        }
        $report[] = $line;
    }
}

foreach ( $report as $line )
    $cli->output( $line );
$fail = $GLOBALS['expifFail'];
$cli->output( ( $fail ? 'FAIL' : 'PASS' ) . ': ' . $GLOBALS['expifChecks'] . " checks, $fail failed (files in $dir)" );
if ( $fail )
    exit( 1 );
