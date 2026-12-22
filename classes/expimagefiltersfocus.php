<?php
/**
 * exp_image_filters: where geometry/fill keeps its window.
 *
 * The order, first that applies:
 *
 * 1. the focal point an editor set on the image (the kernel's <focal x="" y=""/> in the image attribute, see
 *    expImageFocalPoint), when [FilterSettings] UseImageFocalPoint=enabled;
 * 2. the focus the alias gives (geometry/fill=W;H;fx;fy), for a design that always wants, say, the upper third;
 * 3. [FilterSettings] DefaultFocus (the center, unless configured).
 *
 * The converters only get the file they convert, so the image attribute is found from the file: the ezimagefile
 * table lists every file an image attribute owns (its original and its aliases), and the attribute version whose
 * XML names the file carries the focal point. When the image also has a crop rectangle, the kernel cuts it out
 * before the alias's filters run, so the focal point is moved into the cut image here.
 *
 * Nothing is cached between conversions: an editor may move the focal point at any time, and a persistent
 * worker would otherwise keep the old one.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_image_filters
 */
class expImageFiltersFocus
{
    /** How many versions of an attribute are searched for the file at most */
    const MAX_VERSIONS = 50;

    /**
     * The focus of one geometry/fill filter for the source file $path.
     *
     * @param string $path the file the converter reads
     * @param array $data the filter data
     * @param array|null|false $imageFocus the focal point of the file, when already looked up (false: not yet)
     * @return array x, y, source ('image', 'alias' or 'default')
     */
    public static function forFill( $path, array $data, $imageFocus = false )
    {
        if ( $imageFocus === false )
            $imageFocus = self::imageFocus( $path );
        if ( is_array( $imageFocus ) )
            return array( 'x' => $imageFocus['x'], 'y' => $imageFocus['y'], 'source' => 'image' );
        $aliasFocus = expImageFiltersGeometry::aliasFocus( $data );
        if ( is_array( $aliasFocus ) )
            return array( 'x' => $aliasFocus['x'], 'y' => $aliasFocus['y'], 'source' => 'alias' );
        $default = expImageFiltersSettings::defaultFocus();
        return array( 'x' => $default['x'], 'y' => $default['y'], 'source' => 'default' );
    }

    /**
     * The focal point the editor set on the image the file $path belongs to, as fractions of the (cut) image the
     * alias filters work on; null when there is none, the setting is off or the file belongs to no image attribute.
     *
     * @param string $path
     * @return array|null x, y
     */
    public static function imageFocus( $path )
    {
        if ( !expImageFiltersSettings::useImageFocalPoint() )
            return null;
        if ( !class_exists( 'eZImageFile' ) || !class_exists( 'expImageFocalPoint' ) || !class_exists( 'eZContentObjectAttribute' ) )
            return null;
        $path = self::normalizePath( $path );
        if ( $path === '' )
            return null;
        // Throwable, not Exception: a PHP Error (a TypeError from a stored value, a missing kernel method) must fall
        // back to the alias or default focus too, not break the image conversion
        try
        {
            $xml = self::attributeXML( $path );
            if ( $xml === null )
                return null;
            $data = expImageFocalPoint::readFromXMLString( $xml );
            return self::inCutImage( $data['focal'], $data['crop'] );
        }
        catch ( Throwable $e )
        {
            if ( class_exists( 'eZDebug' ) )
                eZDebug::writeWarning( 'Could not look up the focal point of ' . $path . ': ' . $e->getMessage(), __METHOD__ );
            return null;
        }
    }

    /**
     * The focal point moved into the image the kernel cut out of the original (its crop rectangle).
     *
     * @param array|null $focal x, y as fractions of the original
     * @param array|null $crop x, y, width, height as fractions of the original
     * @return array|null x, y
     */
    public static function inCutImage( $focal, $crop )
    {
        if ( !is_array( $focal ) )
            return null;
        $x = (float)$focal['x'];
        $y = (float)$focal['y'];
        if ( is_array( $crop ) && $crop['width'] > 0 && $crop['height'] > 0 )
        {
            $x = ( $x - $crop['x'] ) / $crop['width'];
            $y = ( $y - $crop['y'] ) / $crop['height'];
        }
        return array( 'x' => max( 0.0, min( 1.0, $x ) ), 'y' => max( 0.0, min( 1.0, $y ) ) );
    }

    /**
     * @param string $path
     * @return string the path as the ezimagefile table stores it (relative, no leading "./")
     */
    public static function normalizePath( $path )
    {
        $path = str_replace( '\\', '/', (string)$path );
        while ( strpos( $path, './' ) === 0 )
            $path = substr( $path, 2 );
        return $path;
    }

    /**
     * The XML of the newest image attribute version that names $path.
     *
     * @param string $path
     * @return string|null
     */
    protected static function attributeXML( $path )
    {
        $rows = eZImageFile::fetchListByFilePath( $path );
        if ( !is_array( $rows ) )
            return null;
        $seen = array();
        foreach ( $rows as $row )
        {
            $attributeId = isset( $row['contentobject_attribute_id'] ) ? (int)$row['contentobject_attribute_id'] : 0;
            if ( $attributeId <= 0 || isset( $seen[$attributeId] ) )
                continue;
            $seen[$attributeId] = true;
            $versions = eZPersistentObject::fetchObjectList(
                eZContentObjectAttribute::definition(),
                array( 'version', 'data_text' ),
                array( 'id' => $attributeId ),
                array( 'version' => 'desc' ),
                array( 'offset' => 0, 'length' => self::MAX_VERSIONS ),
                false
            );
            if ( !is_array( $versions ) )
                continue;
            foreach ( $versions as $version )
            {
                $text = isset( $version['data_text'] ) ? (string)$version['data_text'] : '';
                if ( $text !== '' && strpos( $text, $path ) !== false )
                    return $text;
            }
        }
        return null;
    }
}
