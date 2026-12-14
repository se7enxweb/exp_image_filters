<?php
/**
 * exp_image_filters: the GD converter with the extra filters.
 *
 * It is the kernel's GD converter (eZImageGDHandler) with nine more entries in its filter map, so every built-in
 * filter keeps working exactly as before. Switched on in image.ini by pointing the [GD] converter at its factory:
 *
 *     [GD]
 *     Handler=expImageFiltersGDFactory
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_image_filters
 */
class expImageFiltersGDHandler extends eZImageGDHandler
{
    /** @var array|null|false the focal point of the file being converted (false: not looked up yet) */
    protected $currentImageFocus = false;

    public function __construct( $handlerName, $isGloballyEnabled, $outputRewriteType = self::REPLACE_SUFFIX, $conversionRules = false )
    {
        parent::__construct( $handlerName, $isGloballyEnabled, $outputRewriteType, $conversionRules );
        $own = array( expImageFiltersGeometry::FILL => 'expFill',
                      expImageFiltersGeometry::SCALE_MIN => 'expScaleMin',
                      expImageFiltersGeometry::SCALE_MIN_DOWN_ONLY => 'expScaleMin',
                      expImageFiltersGeometry::PAD => 'expPad',
                      expImageFiltersGeometry::PAD_DOWN_ONLY => 'expPad',
                      expImageFiltersGeometry::FRAME => 'expFrame',
                      expImageFiltersGeometry::INSET => 'expInset',
                      expImageFiltersGeometry::SHARPEN => 'expSharpen',
                      expImageFiltersGeometry::STRIP => 'expStrip' );
        foreach ( $own as $name => $method )
        {
            $this->FilterFunctionMap[$name] = $method;
            // The base class registered its filters from the map before; register the new names the same way
            $this->Filters[] = array( 'name' => $name );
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
     * Converts as the kernel's GD converter does; the focal point of the file is looked up once per conversion,
     * and only when a geometry/fill filter needs it.
     */
    function convert( $manager, $sourceMimeData, &$destinationMimeData, $filters = false )
    {
        $this->currentImageFocus = false;
        $result = parent::convert( $manager, $sourceMimeData, $destinationMimeData, $filters );
        $this->currentImageFocus = false;
        return $result;
    }

    /**
     * The size a filter gives, for the on-demand aliases (their width and height are known before the file is made).
     */
    public function filterResultSize( array $filter, $width, $height )
    {
        if ( isset( $filter['name'] ) && expImageFiltersGeometry::isOwnFilter( $filter['name'] ) )
            return expImageFiltersGeometry::resultSize( $filter, $width, $height );
        return parent::filterResultSize( $filter, $width, $height );
    }

    /**
     * geometry/fill=W;H[;fx;fy]: scales to cover W x H and cuts W x H around the focus in one resampling step.
     */
    function expFill( $imageObject, $filterData, &$filterVariables, $sourceMimeData, $destinationMimeData )
    {
        $data = expImageFiltersGeometry::data( $filterData );
        $target = expImageFiltersGeometry::targetSize( $data );
        if ( $target === null )
            return $this->invalid( $filterData );
        if ( $this->currentImageFocus === false )
            $this->currentImageFocus = expImageFiltersFocus::imageFocus( $sourceMimeData['url'] );
        $focus = expImageFiltersFocus::forFill( $sourceMimeData['url'], $data, $this->currentImageFocus );
        $width = imagesx( $imageObject );
        $height = imagesy( $imageObject );
        $plan = expImageFiltersGeometry::fillPlan( $width, $height, $target, $focus );
        // The window in source pixels
        $ratioX = $width / $plan['scaled_width'];
        $ratioY = $height / $plan['scaled_height'];
        $result = $this->expCanvas( $imageObject, $target[0], $target[1], $destinationMimeData );
        imagecopyresampled( $result, $imageObject, 0, 0,
                            (int)round( $plan['x'] * $ratioX ), (int)round( $plan['y'] * $ratioY ),
                            $target[0], $target[1],
                            max( 1, (int)round( $target[0] * $ratioX ) ), max( 1, (int)round( $target[1] * $ratioY ) ) );
        return $result;
    }

    /**
     * geometry/scalemin=W;H and geometry/scalemindownonly=W;H.
     */
    function expScaleMin( $imageObject, $filterData, &$filterVariables, $sourceMimeData, $destinationMimeData )
    {
        $size = expImageFiltersGeometry::resultSize( $filterData, imagesx( $imageObject ), imagesy( $imageObject ) );
        if ( $size === null )
            return $this->invalid( $filterData );
        if ( $size[0] == imagesx( $imageObject ) && $size[1] == imagesy( $imageObject ) )
            return false;
        return $this->scaleImageCopy( $imageObject, $this->createGeometry( $size[0], $size[1] ), $sourceMimeData, $destinationMimeData );
    }

    /**
     * geometry/pad=W;H[;color] and geometry/paddownonly=W;H[;color]: fits the image inside W x H and centers it on
     * a canvas of exactly W x H.
     */
    function expPad( $imageObject, $filterData, &$filterVariables, $sourceMimeData, $destinationMimeData )
    {
        $data = expImageFiltersGeometry::data( $filterData );
        $target = expImageFiltersGeometry::targetSize( $data );
        if ( $target === null )
            return $this->invalid( $filterData );
        $plan = expImageFiltersGeometry::padPlan( imagesx( $imageObject ), imagesy( $imageObject ), $target,
                                                  $filterData['name'] === expImageFiltersGeometry::PAD );
        $color = $this->expUsableColor( expImageFiltersGeometry::color( $data, 2, expImageFiltersSettings::padColor() ), $destinationMimeData );
        $result = $this->expCanvas( $imageObject, $target[0], $target[1], $destinationMimeData );
        imagefill( $result, 0, 0, $this->expAllocate( $result, $color ) );
        imagealphablending( $result, true );
        imagecopyresampled( $result, $imageObject, $plan['x'], $plan['y'], 0, 0, $plan['width'], $plan['height'],
                            imagesx( $imageObject ), imagesy( $imageObject ) );
        imagealphablending( $result, false );
        return $result;
    }

    /**
     * border/frame=N[;R;G;B]: a border of N pixels around the image.
     */
    function expFrame( $imageObject, $filterData, &$filterVariables, $sourceMimeData, $destinationMimeData )
    {
        $data = expImageFiltersGeometry::data( $filterData );
        $border = expImageFiltersGeometry::borderWidth( $data );
        if ( $border === null )
            return $this->invalid( $filterData );
        $color = expImageFiltersGeometry::color( $data, 1, expImageFiltersSettings::borderColor() );
        $width = imagesx( $imageObject );
        $height = imagesy( $imageObject );
        $result = $this->expCanvas( $imageObject, $width + 2 * $border, $height + 2 * $border, $destinationMimeData );
        imagefill( $result, 0, 0, $this->expAllocate( $result, $this->expUsableColor( $color, $destinationMimeData ) ) );
        imagecopy( $result, $imageObject, $border, $border, 0, 0, $width, $height );
        return $result;
    }

    /**
     * border/inset=N[;R;G;B]: a border of N pixels drawn over the edge of the image; the size stays as it is.
     */
    function expInset( $imageObject, $filterData, &$filterVariables, $sourceMimeData, $destinationMimeData )
    {
        $data = expImageFiltersGeometry::data( $filterData );
        $border = expImageFiltersGeometry::borderWidth( $data );
        if ( $border === null )
            return $this->invalid( $filterData );
        $width = imagesx( $imageObject );
        $height = imagesy( $imageObject );
        $border = expImageFiltersGeometry::insetWidth( $border, $width, $height );
        if ( $border <= 0 )
            return false;
        if ( !imageistruecolor( $imageObject ) )
            imagepalettetotruecolor( $imageObject );
        $color = $this->expAllocate( $imageObject, $this->expUsableColor(
            expImageFiltersGeometry::color( $data, 1, expImageFiltersSettings::borderColor() ), $destinationMimeData ) );
        imagealphablending( $imageObject, false );
        imagefilledrectangle( $imageObject, 0, 0, $width - 1, $border - 1, $color );
        imagefilledrectangle( $imageObject, 0, $height - $border, $width - 1, $height - 1, $color );
        imagefilledrectangle( $imageObject, 0, 0, $border - 1, $height - 1, $color );
        imagefilledrectangle( $imageObject, $width - $border, 0, $width - 1, $height - 1, $color );
        return $imageObject;
    }

    /**
     * filter/sharpen[=strength[;always]]: a light unsharp step, by default only when the image is smaller than the
     * file it was made from (it was scaled down, which softens it).
     */
    function expSharpen( $imageObject, $filterData, &$filterVariables, $sourceMimeData, $destinationMimeData )
    {
        $data = expImageFiltersGeometry::data( $filterData );
        if ( !expImageFiltersGeometry::sharpenAlways( $data ) )
        {
            $source = @getimagesize( $sourceMimeData['url'] );
            if ( is_array( $source ) && imagesx( $imageObject ) * imagesy( $imageObject ) >= $source[0] * $source[1] )
                return false;
        }
        $strength = expImageFiltersGeometry::sharpenStrength( $data, expImageFiltersSettings::sharpenStrength() );
        if ( !imageistruecolor( $imageObject ) )
            imagepalettetotruecolor( $imageObject );
        $matrix = array( array( 0.0, -$strength, 0.0 ),
                         array( -$strength, 1.0 + 4.0 * $strength, -$strength ),
                         array( 0.0, -$strength, 0.0 ) );
        imageconvolution( $imageObject, $matrix, 1.0, 0.0 );
        return $imageObject;
    }

    /**
     * filter/strip: GD never writes EXIF, IPTC, XMP or color profiles, so there is nothing to do; the filter is
     * listed so an alias that asks for it is converted here and not handed to another converter.
     */
    function expStrip( $imageObject, $filterData, &$filterVariables, $sourceMimeData, $destinationMimeData )
    {
        return false;
    }

    /**
     * A new true color canvas that keeps transparency for formats that have it.
     */
    protected function expCanvas( $imageObject, $width, $height, $destinationMimeData )
    {
        $canvas = imagecreatetruecolor( $width, $height );
        imagealphablending( $canvas, false );
        imagesavealpha( $canvas, true );
        return $canvas;
    }

    /**
     * @param resource|object $image
     * @param array|string $color array( r, g, b ) or 'transparent'
     * @return int
     */
    protected function expAllocate( $image, $color )
    {
        if ( $color === 'transparent' )
            return imagecolorallocatealpha( $image, 0, 0, 0, 127 );
        return imagecolorallocate( $image, $color[0], $color[1], $color[2] );
    }

    /**
     * Transparency only where the output format keeps it (PNG, GIF, WebP); white otherwise.
     */
    protected function expUsableColor( $color, $destinationMimeData )
    {
        if ( $color !== 'transparent' )
            return $color;
        $mime = isset( $destinationMimeData['name'] ) ? $destinationMimeData['name'] : '';
        if ( in_array( $mime, array( 'image/png', 'image/gif', 'image/webp' ), true ) )
            return 'transparent';
        return array( 255, 255, 255 );
    }

    /**
     * A filter with unusable data is skipped (the image is left as it is) with a warning naming it.
     */
    protected function invalid( $filterData )
    {
        if ( class_exists( 'eZDebug' ) )
            eZDebug::writeWarning( 'Skipped image filter ' . $filterData['name'] . ' with unusable data: ' .
                                   implode( ';', expImageFiltersGeometry::data( $filterData ) ), __METHOD__ );
        return false;
    }

    /**
     * The converter from the INI group $iniGroup (the same settings as the kernel's GD converter).
     */
    static function createFromINI( $iniGroup, $iniFilename = false )
    {
        $base = eZImageGDHandler::createFromINI( $iniGroup, $iniFilename );
        if ( !$base )
            return $base;
        return new expImageFiltersGDHandler( $base->HandlerName, $base->IsEnabled, $base->OutputRewriteType, $base->ConversionRules );
    }
}
