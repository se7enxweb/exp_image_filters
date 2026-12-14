<?php
/**
 * exp_image_filters: the size arithmetic of the extra image alias filters.
 *
 * Both converters (GD in process, ImageMagick on the command line) and the on-demand size calculation of the
 * kernel ask this class what a filter does to an image, so the three always agree on the exact result size.
 * Nothing here touches a file, a database or an INI file: it is plain arithmetic and is tested on its own
 * (tests/run.php).
 *
 * Filters (name=data, the data separated by ";" as every image.ini filter):
 *
 *   geometry/fill=W;H[;fx;fy]           scale to cover W x H, then cut W x H around the focus point
 *   geometry/scalemin=W;H               scale so the shorter side reaches its target, the other side overflows
 *   geometry/scalemindownonly=W;H       the same, never enlarging the image
 *   geometry/pad=W;H[;R;G;B|transparent] scale to fit inside W x H, then fill the rest up to exactly W x H
 *   geometry/paddownonly=W;H[;color]    the same, never enlarging the image (small logos keep their pixels)
 *   border/frame=N[;R;G;B]              a border of N pixels around the image (the image grows by 2N)
 *   border/inset=N[;R;G;B]              a border of N pixels drawn inside the image (the size stays as it is)
 *   filter/sharpen[=strength[;always]]  sharpen, by default only when the image was scaled down before
 *   filter/strip                        drop EXIF, IPTC, XMP, comments and color profiles from the result
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_image_filters
 */
class expImageFiltersGeometry
{
    const FILL = 'geometry/fill';
    const SCALE_MIN = 'geometry/scalemin';
    const SCALE_MIN_DOWN_ONLY = 'geometry/scalemindownonly';
    const PAD = 'geometry/pad';
    const PAD_DOWN_ONLY = 'geometry/paddownonly';
    const FRAME = 'border/frame';
    const INSET = 'border/inset';
    const SHARPEN = 'filter/sharpen';
    const STRIP = 'filter/strip';

    /** The largest width or height a filter may ask for; protects the converters from a typing error */
    const MAX_SIZE = 10000;

    /**
     * @return string[] the names of every filter this extension adds
     */
    public static function filterNames()
    {
        return array( self::FILL, self::SCALE_MIN, self::SCALE_MIN_DOWN_ONLY, self::PAD, self::PAD_DOWN_ONLY,
                      self::FRAME, self::INSET, self::SHARPEN, self::STRIP );
    }

    /**
     * @param string $name
     * @return bool the filter is one of this extension's
     */
    public static function isOwnFilter( $name )
    {
        return in_array( (string)$name, self::filterNames(), true );
    }

    /**
     * The filter data as a plain list (image.ini gives array( '800', '450' ), false without data).
     *
     * @param array $filter name, data
     * @return array
     */
    public static function data( array $filter )
    {
        if ( !isset( $filter['data'] ) || !is_array( $filter['data'] ) )
            return array();
        return array_values( $filter['data'] );
    }

    /**
     * A target size from the first two data values, or null when they are not two whole numbers from 1 to MAX_SIZE.
     *
     * @param array $data
     * @return int[]|null array( width, height )
     */
    public static function targetSize( array $data )
    {
        if ( !isset( $data[0] ) || !isset( $data[1] ) )
            return null;
        $width = self::positiveInt( $data[0] );
        $height = self::positiveInt( $data[1] );
        if ( $width === null || $height === null )
            return null;
        return array( $width, $height );
    }

    /**
     * @param mixed $value
     * @return int|null a whole number from 1 to MAX_SIZE
     */
    public static function positiveInt( $value )
    {
        if ( is_int( $value ) )
            $int = $value;
        else if ( is_string( $value ) && preg_match( '/^\s*\d+\s*$/', $value ) )
            $int = (int)trim( $value );
        else
            return null;
        if ( $int < 1 || $int > self::MAX_SIZE )
            return null;
        return $int;
    }

    /**
     * @param mixed $value
     * @return float|null a fraction from 0 to 1
     */
    public static function fraction( $value )
    {
        if ( !is_numeric( $value ) )
            return null;
        $value = (float)$value;
        if ( $value < 0 || $value > 1 )
            return null;
        return $value;
    }

    /**
     * The size an image of $width x $height gets when scaled, with the aspect ratio kept, by $ratio.
     * Never below 1 pixel.
     *
     * @param int $width
     * @param int $height
     * @param float $ratio
     * @return int[]
     */
    public static function scaled( $width, $height, $ratio )
    {
        return array( max( 1, (int)round( $width * $ratio ) ), max( 1, (int)round( $height * $ratio ) ) );
    }

    /**
     * The scaled size that covers $targetWidth x $targetHeight completely: both sides at least the target.
     *
     * @return int[] array( width, height )
     */
    public static function coverSize( $width, $height, $targetWidth, $targetHeight )
    {
        $ratio = max( $targetWidth / $width, $targetHeight / $height );
        list( $w, $h ) = self::scaled( $width, $height, $ratio );
        // Rounding may leave a side one pixel short of the target: the cut needs the full target
        return array( max( $w, $targetWidth ), max( $h, $targetHeight ) );
    }

    /**
     * The scaled size that fits inside $targetWidth x $targetHeight: both sides at most the target.
     *
     * @param bool $upscale false: an image smaller than the target keeps its size
     * @return int[] array( width, height )
     */
    public static function containSize( $width, $height, $targetWidth, $targetHeight, $upscale = true )
    {
        $ratio = min( $targetWidth / $width, $targetHeight / $height );
        if ( !$upscale )
            $ratio = min( 1.0, $ratio );
        list( $w, $h ) = self::scaled( $width, $height, $ratio );
        return array( min( $w, $targetWidth ), min( $h, $targetHeight ) );
    }

    /**
     * The size after a scale-min: the shorter side (relative to its target) reaches the target exactly.
     *
     * @param bool $upscale false: an image already smaller than the target keeps its size
     * @return int[] array( width, height )
     */
    public static function scaleMinSize( $width, $height, $targetWidth, $targetHeight, $upscale = true )
    {
        $ratio = max( $targetWidth / $width, $targetHeight / $height );
        if ( !$upscale )
            $ratio = min( 1.0, $ratio );
        return self::scaled( $width, $height, $ratio );
    }

    /**
     * Where a window of $window pixels starts on a line of $length pixels so that $focus (a fraction of the line)
     * is in its middle, as far as the line allows: the window never leaves the line.
     *
     * @param int $length
     * @param int $window
     * @param float $focus 0 to 1
     * @return int
     */
    public static function focusOffset( $length, $window, $focus )
    {
        $offset = (int)round( $focus * $length - $window / 2 );
        return max( 0, min( $offset, $length - $window ) );
    }

    /**
     * The plan of a fill: the covering size and the window cut out of it.
     *
     * @param int $width current width
     * @param int $height current height
     * @param int[] $target array( width, height )
     * @param array $focus x, y as fractions of the current image
     * @return array scaled_width, scaled_height, x, y, width, height (the window, in the scaled image)
     */
    public static function fillPlan( $width, $height, array $target, array $focus )
    {
        list( $sw, $sh ) = self::coverSize( $width, $height, $target[0], $target[1] );
        return array( 'scaled_width' => $sw, 'scaled_height' => $sh,
                      'x' => self::focusOffset( $sw, $target[0], $focus['x'] ),
                      'y' => self::focusOffset( $sh, $target[1], $focus['y'] ),
                      'width' => $target[0], 'height' => $target[1] );
    }

    /**
     * The plan of a pad: the fitted size and where it sits on the canvas (centered).
     *
     * @return array width, height (the fitted image), x, y (its place), canvas_width, canvas_height
     */
    public static function padPlan( $width, $height, array $target, $upscale )
    {
        list( $fw, $fh ) = self::containSize( $width, $height, $target[0], $target[1], $upscale );
        return array( 'width' => $fw, 'height' => $fh,
                      'x' => (int)floor( ( $target[0] - $fw ) / 2 ), 'y' => (int)floor( ( $target[1] - $fh ) / 2 ),
                      'canvas_width' => $target[0], 'canvas_height' => $target[1] );
    }

    /**
     * The focus point the alias asks for (data 3 and 4 of geometry/fill), or null when it gives none.
     *
     * @param array $data
     * @return array|null x, y
     */
    public static function aliasFocus( array $data )
    {
        if ( !isset( $data[2] ) || !isset( $data[3] ) )
            return null;
        $x = self::fraction( $data[2] );
        $y = self::fraction( $data[3] );
        if ( $x === null || $y === null )
            return null;
        return array( 'x' => $x, 'y' => $y );
    }

    /**
     * A color from the data starting at $index: three numbers 0 to 255, the word "transparent", or $default.
     *
     * @param array $data
     * @param int $index
     * @param array|string $default array( r, g, b ) or 'transparent'
     * @return array|string array( r, g, b ) or 'transparent'
     */
    public static function color( array $data, $index, $default )
    {
        if ( isset( $data[$index] ) && strtolower( trim( (string)$data[$index] ) ) === 'transparent' )
            return 'transparent';
        if ( isset( $data[$index] ) && isset( $data[$index + 1] ) && isset( $data[$index + 2] ) )
        {
            $rgb = array();
            for ( $i = 0; $i < 3; ++$i )
            {
                $value = $data[$index + $i];
                if ( !is_numeric( $value ) || $value < 0 || $value > 255 )
                    return $default;
                $rgb[] = (int)$value;
            }
            return $rgb;
        }
        return $default;
    }

    /**
     * A color setting ("255;255;255" or "transparent") as color() returns it.
     *
     * @param string $text
     * @param array $fallback
     * @return array|string
     */
    public static function colorFromText( $text, array $fallback )
    {
        return self::color( explode( ';', (string)$text ), 0, $fallback );
    }

    /**
     * The border width of border/frame and border/inset, or null when the data is not a whole number 1 to 1000.
     *
     * @param array $data
     * @return int|null
     */
    public static function borderWidth( array $data )
    {
        if ( !isset( $data[0] ) )
            return null;
        $width = self::positiveInt( $data[0] );
        if ( $width === null || $width > 1000 )
            return null;
        return $width;
    }

    /**
     * The width of an inside border that fits the image: at most a third of the shorter side.
     */
    public static function insetWidth( $border, $width, $height )
    {
        return max( 0, min( (int)$border, (int)floor( min( $width, $height ) / 3 ) ) );
    }

    /**
     * Sharpen strength from the data (0.1 to 3), or $default.
     *
     * @param array $data
     * @param float $default
     * @return float
     */
    public static function sharpenStrength( array $data, $default )
    {
        if ( isset( $data[0] ) && is_numeric( $data[0] ) && $data[0] > 0 && $data[0] <= 3 )
            return (float)$data[0];
        return (float)$default;
    }

    /**
     * @param array $data
     * @return bool the sharpen filter says "always" (sharpen even when the image was not scaled down)
     */
    public static function sharpenAlways( array $data )
    {
        foreach ( $data as $value )
        {
            if ( strtolower( trim( (string)$value ) ) === 'always' )
                return true;
        }
        return false;
    }

    /**
     * The size one of this extension's filters gives an image of $width x $height, or null when the filter is not
     * one of them or its data is not usable (the converters skip such a filter, so the size stays as it is: the
     * callers treat null as "not known").
     *
     * @param array $filter name, data
     * @param int $width
     * @param int $height
     * @return int[]|null array( width, height )
     */
    public static function resultSize( array $filter, $width, $height )
    {
        $name = isset( $filter['name'] ) ? (string)$filter['name'] : '';
        $data = self::data( $filter );
        $width = (int)$width;
        $height = (int)$height;
        if ( $width <= 0 || $height <= 0 )
            return null;
        switch ( $name )
        {
            case self::FILL:
                $target = self::targetSize( $data );
                return $target === null ? null : $target;
            case self::SCALE_MIN:
            case self::SCALE_MIN_DOWN_ONLY:
                $target = self::targetSize( $data );
                if ( $target === null )
                    return null;
                return self::scaleMinSize( $width, $height, $target[0], $target[1], $name === self::SCALE_MIN );
            case self::PAD:
            case self::PAD_DOWN_ONLY:
                $target = self::targetSize( $data );
                return $target === null ? null : $target;
            case self::FRAME:
                $border = self::borderWidth( $data );
                if ( $border === null )
                    return null;
                return array( $width + 2 * $border, $height + 2 * $border );
            case self::INSET:
            case self::SHARPEN:
            case self::STRIP:
                return array( $width, $height );
            default:
                return null;
        }
    }
}
