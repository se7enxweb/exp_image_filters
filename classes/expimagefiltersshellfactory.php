<?php
/**
 * exp_image_filters: the factory image.ini names as the Handler of the ImageMagick (shell) converter.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_image_filters
 */
class expImageFiltersShellFactory extends eZImageFactory
{
    public function __construct()
    {
        parent::__construct( 'shell' );
    }

    /**
     * The converter of the INI group $iniGroup, with the extra filters.
     */
    static function produceFromINI( $iniGroup, $iniFilename = false )
    {
        return expImageFiltersShellHandler::createFromINI( $iniGroup, $iniFilename );
    }
}
