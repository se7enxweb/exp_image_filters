<?php
/**
 * exp_image_filters module: the alias preview of an image (every alias of the site next to the original, with its
 * filters and the exact size a template gets). GET only; needs the policy exp_image_filters/preview.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_image_filters
 */
$Module = array( 'name' => 'exp_image_filters', 'variable_params' => false );

$ViewList = array();
$ViewList['preview'] = array(
    'script' => 'preview.php',
    'functions' => array( 'preview' ),
    'params' => array( 'NodeID' ),
    'unordered_params' => array( 'attribute' => 'Attribute' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
);

$FunctionList = array();
$FunctionList['preview'] = array();
