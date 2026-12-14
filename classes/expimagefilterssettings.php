<?php
/**
 * exp_image_filters: the defaults of the extra filters, read from expimagefilters.ini.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_image_filters
 */
class expImageFiltersSettings
{
    /**
     * @param string $name setting of [FilterSettings]
     * @param string $default
     * @return string
     */
    public static function value( $name, $default )
    {
        if ( !class_exists( 'eZINI' ) )
            return $default;
        $ini = eZINI::instance( 'expimagefilters.ini' );
        if ( !$ini->hasVariable( 'FilterSettings', $name ) )
            return $default;
        return (string)$ini->variable( 'FilterSettings', $name );
    }

    /**
     * @return array|string the pad color when the alias gives none
     */
    public static function padColor()
    {
        return expImageFiltersGeometry::colorFromText( self::value( 'PadColor', '255;255;255' ), array( 255, 255, 255 ) );
    }

    /**
     * @return array the border color when the alias gives none
     */
    public static function borderColor()
    {
        $color = expImageFiltersGeometry::colorFromText( self::value( 'BorderColor', '255;255;255' ), array( 255, 255, 255 ) );
        return is_array( $color ) ? $color : array( 255, 255, 255 );
    }

    /**
     * @return float
     */
    public static function sharpenStrength()
    {
        $value = self::value( 'SharpenStrength', '0.6' );
        return is_numeric( $value ) && $value > 0 && $value <= 3 ? (float)$value : 0.6;
    }

    /**
     * @return array x, y: the focus of a fill when neither the image nor the alias gives one
     */
    public static function defaultFocus()
    {
        $parts = explode( ';', self::value( 'DefaultFocus', '0.5;0.5' ) );
        $focus = expImageFiltersGeometry::aliasFocus( array( 0, 0, isset( $parts[0] ) ? $parts[0] : null, isset( $parts[1] ) ? $parts[1] : null ) );
        return $focus === null ? array( 'x' => 0.5, 'y' => 0.5 ) : $focus;
    }

    /**
     * @return bool geometry/fill follows the focal point an editor set on the image
     */
    public static function useImageFocalPoint()
    {
        return self::value( 'UseImageFocalPoint', 'enabled' ) === 'enabled';
    }
}
