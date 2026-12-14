<?php
/**
 * exp_image_filters: the ImageMagick (command line) converter with the extra filters.
 *
 * It is the kernel's shell converter (eZImageShellHandler); every filter of [ImageMagick] Filters[] keeps working as
 * before. The extra filters are listed in [ImageMagick] Filters[] too (settings/image.ini.append.php), with a
 * command line that needs no sizes, used as it is when the size of the image cannot be followed (a filter before
 * it whose result size is not known). Normally the size is followed from the source file through every filter,
 * and this class writes the exact options instead: a fill becomes "-resize 1333x750! -crop 800x450+412+0 +repage",
 * so ImageMagick, GD and the on-demand size calculation all agree to the pixel.
 *
 * Switched on in image.ini:
 *
 *     [ImageMagick]
 *     Handler=expImageFiltersShellFactory
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_image_filters
 */
class expImageFiltersShellHandler extends eZImageShellHandler
{
    /** The command line of each extra filter when the image size is not known (also the default when the INI has none) */
    protected static $fallbackText = array(
        'geometry/fill' => '-resize %1x%2^ -gravity center -extent %1x%2 +gravity +repage',
        'geometry/scalemin' => '-resize %1x%2^',
        'geometry/scalemindownonly' => '-resize %1x%2^>',
        'geometry/pad' => '-resize %1x%2 -background white -gravity center -extent %1x%2 +gravity +repage',
        'geometry/paddownonly' => '-resize %1x%2> -background white -gravity center -extent %1x%2 +gravity +repage',
        'border/frame' => '-bordercolor white -border %1x%1',
        'border/inset' => '-shave %1x%1 -bordercolor white -border %1x%1',
        'filter/sharpen' => '-unsharp 0x0.75+0.6+0.008',
        'filter/strip' => '-strip',
    );

    /**
     * Registers the fallback command line of every extra filter the INI does not list.
     */
    public function expRegisterOwnFilters()
    {
        foreach ( self::$fallbackText as $name => $text )
        {
            if ( isset( $this->FilterMap[$name] ) )
                continue;
            $this->Filters[] = array( 'name' => $name, 'text' => $text );
        }
        $this->FilterMap = array();
        $this->SupportImageFilters = array();
        foreach ( array_keys( $this->Filters ) as $key )
        {
            $this->FilterMap[$this->Filters[$key]['name']] =& $this->Filters[$key];
            $this->SupportImageFilters[] = $this->Filters[$key]['name'];
        }
        $this->SupportImageFilters = array_unique( $this->SupportImageFilters );
    }

    /**
     * The size a filter gives, for the on-demand aliases.
     */
    public function filterResultSize( array $filter, $width, $height )
    {
        if ( isset( $filter['name'] ) && expImageFiltersGeometry::isOwnFilter( $filter['name'] ) )
            return expImageFiltersGeometry::resultSize( $filter, $width, $height );
        return parent::filterResultSize( $filter, $width, $height );
    }

    /**
     * Follows the image size through the filters, writes the exact options of the extra filters, and converts as
     * the kernel's shell converter does.
     */
    function convert( $manager, $sourceMimeData, &$destinationMimeData, $filters = false )
    {
        if ( is_array( $filters ) )
            $filters = $this->expResolveFilters( $filters, $sourceMimeData, $destinationMimeData );
        return parent::convert( $manager, $sourceMimeData, $destinationMimeData, $filters );
    }

    /**
     * The filters with the exact command line of each extra filter in 'exp_arguments'.
     *
     * @param array $filters
     * @param array $sourceMimeData
     * @param array $destinationMimeData
     * @return array
     */
    public function expResolveFilters( array $filters, $sourceMimeData, $destinationMimeData )
    {
        $size = isset( $sourceMimeData['url'] ) ? @getimagesize( $sourceMimeData['url'] ) : false;
        $size = is_array( $size ) && $size[0] > 0 && $size[1] > 0 ? array( (int)$size[0], (int)$size[1] ) : null;
        $sourceArea = $size === null ? null : $size[0] * $size[1];
        $imageFocus = false;
        $resolved = array();
        foreach ( $filters as $filter )
        {
            $name = isset( $filter['name'] ) ? (string)$filter['name'] : '';
            if ( expImageFiltersGeometry::isOwnFilter( $name ) )
            {
                if ( $name === expImageFiltersGeometry::FILL && $imageFocus === false )
                    $imageFocus = expImageFiltersFocus::imageFocus( $sourceMimeData['url'] );
                $arguments = $this->expArguments( $filter, $size, $sourceArea, $sourceMimeData, $destinationMimeData, $imageFocus );
                if ( $arguments === null )
                {
                    if ( class_exists( 'eZDebug' ) )
                        eZDebug::writeWarning( 'Skipped image filter ' . $name . ' with unusable data: ' .
                                               implode( ';', expImageFiltersGeometry::data( $filter ) ), __METHOD__ );
                    continue;
                }
                if ( $arguments !== false )
                    $filter['exp_arguments'] = $arguments;
                $next = $size === null ? null : expImageFiltersGeometry::resultSize( $filter, $size[0], $size[1] );
            }
            else
            {
                $next = $size === null ? null : parent::filterResultSize( $filter, $size[0], $size[1] );
            }
            $size = is_array( $next ) ? array( (int)$next[0], (int)$next[1] ) : null;
            $resolved[] = $filter;
        }
        return $resolved;
    }

    /**
     * The exact command line of one extra filter for an image of $size; false to use the INI text (size not known),
     * null when the filter data is not usable (the filter is skipped).
     *
     * @return string|false|null
     */
    protected function expArguments( array $filter, $size, $sourceArea, $sourceMimeData, $destinationMimeData, $imageFocus )
    {
        $name = $filter['name'];
        $data = expImageFiltersGeometry::data( $filter );
        switch ( $name )
        {
            case expImageFiltersGeometry::FILL:
                $target = expImageFiltersGeometry::targetSize( $data );
                if ( $target === null )
                    return null;
                if ( $size === null )
                    return false;
                $focus = expImageFiltersFocus::forFill( $sourceMimeData['url'], $data, $imageFocus );
                $plan = expImageFiltersGeometry::fillPlan( $size[0], $size[1], $target, $focus );
                return $this->expJoin( array(
                    '-resize', $plan['scaled_width'] . 'x' . $plan['scaled_height'] . '!',
                    '-crop', $plan['width'] . 'x' . $plan['height'] . '+' . $plan['x'] . '+' . $plan['y'], '+repage' ) );

            case expImageFiltersGeometry::SCALE_MIN:
            case expImageFiltersGeometry::SCALE_MIN_DOWN_ONLY:
                if ( expImageFiltersGeometry::targetSize( $data ) === null )
                    return null;
                if ( $size === null )
                    return false;
                $result = expImageFiltersGeometry::resultSize( $filter, $size[0], $size[1] );
                if ( $result[0] == $size[0] && $result[1] == $size[1] )
                    return '+repage';
                return $this->expJoin( array( '-resize', $result[0] . 'x' . $result[1] . '!' ) );

            case expImageFiltersGeometry::PAD:
            case expImageFiltersGeometry::PAD_DOWN_ONLY:
                $target = expImageFiltersGeometry::targetSize( $data );
                if ( $target === null )
                    return null;
                $color = $this->expColor( expImageFiltersGeometry::color( $data, 2, expImageFiltersSettings::padColor() ), $destinationMimeData );
                if ( $size === null )
                {
                    $geometry = $target[0] . 'x' . $target[1] . ( $name === expImageFiltersGeometry::PAD_DOWN_ONLY ? '>' : '' );
                    return $this->expJoin( array( '-resize', $geometry, '-background', $color, '-gravity', 'center',
                                                  '-extent', $target[0] . 'x' . $target[1], '+gravity', '+repage' ) );
                }
                $plan = expImageFiltersGeometry::padPlan( $size[0], $size[1], $target, $name === expImageFiltersGeometry::PAD );
                return $this->expJoin( array(
                    '-resize', $plan['width'] . 'x' . $plan['height'] . '!',
                    '-background', $color,
                    '-extent', $plan['canvas_width'] . 'x' . $plan['canvas_height'] . '-' . $plan['x'] . '-' . $plan['y'], '+repage' ) );

            case expImageFiltersGeometry::FRAME:
                $border = expImageFiltersGeometry::borderWidth( $data );
                if ( $border === null )
                    return null;
                $color = $this->expColor( expImageFiltersGeometry::color( $data, 1, expImageFiltersSettings::borderColor() ), $destinationMimeData );
                return $this->expJoin( array( '-bordercolor', $color, '-compose', 'Copy', '-border', $border . 'x' . $border, '+compose' ) );

            case expImageFiltersGeometry::INSET:
                $border = expImageFiltersGeometry::borderWidth( $data );
                if ( $border === null )
                    return null;
                if ( $size !== null )
                    $border = expImageFiltersGeometry::insetWidth( $border, $size[0], $size[1] );
                if ( $border <= 0 )
                    return '+repage';
                $color = $this->expColor( expImageFiltersGeometry::color( $data, 1, expImageFiltersSettings::borderColor() ), $destinationMimeData );
                return $this->expJoin( array( '-shave', $border . 'x' . $border, '+repage', '-bordercolor', $color,
                                              '-compose', 'Copy', '-border', $border . 'x' . $border, '+compose' ) );

            case expImageFiltersGeometry::SHARPEN:
                if ( !expImageFiltersGeometry::sharpenAlways( $data ) && $size !== null && $sourceArea !== null &&
                     $size[0] * $size[1] >= $sourceArea )
                    return '+repage';
                $strength = expImageFiltersGeometry::sharpenStrength( $data, expImageFiltersSettings::sharpenStrength() );
                return $this->expJoin( array( '-unsharp', '0x0.75+' . rtrim( rtrim( sprintf( '%.2F', $strength ), '0' ), '.' ) . '+0.008' ) );

            case expImageFiltersGeometry::STRIP:
                return '-strip';
        }
        return false;
    }

    /**
     * @param array|string $color array( r, g, b ) or 'transparent'
     * @return string an ImageMagick color: rgb(r,g,b), or none where the output format keeps transparency
     */
    protected function expColor( $color, $destinationMimeData )
    {
        if ( $color === 'transparent' )
        {
            $mime = isset( $destinationMimeData['name'] ) ? $destinationMimeData['name'] : '';
            if ( in_array( $mime, array( 'image/png', 'image/gif', 'image/webp', 'image/avif' ), true ) )
                return 'none';
            $color = array( 255, 255, 255 );
        }
        return 'rgb(' . (int)$color[0] . ',' . (int)$color[1] . ',' . (int)$color[2] . ')';
    }

    /**
     * The arguments quoted for the shell, one by one.
     */
    protected function expJoin( array $arguments )
    {
        $quoted = array();
        foreach ( $arguments as $argument )
            $quoted[] = eZSys::escapeShellArgument( (string)$argument );
        return implode( ' ', $quoted );
    }

    /**
     * The exact command line of an extra filter when it was resolved, the INI text otherwise.
     */
    function textForFilter( $filterData )
    {
        if ( isset( $filterData['exp_arguments'] ) && is_string( $filterData['exp_arguments'] ) )
            return $filterData['exp_arguments'];
        return parent::textForFilter( $filterData );
    }

    /**
     * The converter from the INI group $iniGroup (the same settings as the kernel's shell converter).
     */
    static function createFromINI( $iniGroup, $iniFilename = false )
    {
        $base = eZImageShellHandler::createFromINI( $iniGroup, $iniFilename );
        if ( !$base )
            return $base;
        $handler = new expImageFiltersShellHandler( $base->HandlerName, $base->IsEnabled, $base->OutputRewriteType,
                                                    $base->SupportedInputMIMETypes, $base->SupportedOutputMIMETypes,
                                                    $base->ConversionRules, $base->Filters, $base->MIMETagMap );
        foreach ( array( 'Path', 'Executable', 'ExecutableWin32', 'ExecutableMac', 'ExecutableUnix', 'PreParameters',
                         'PostParameters', 'UseTypeTag', 'QualityParameters', 'FrameRangeParameters' ) as $property )
        {
            $handler->$property = $base->$property;
        }
        $handler->expRegisterOwnFilters();
        return $handler;
    }
}
