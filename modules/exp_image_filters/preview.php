<?php
/**
 * exp_image_filters/preview/<NodeID>[/(attribute)/<identifier>]: the original of an image attribute and every
 * alias of the site, each with its filters and the exact size a template gets. The alias files are made on demand
 * when the browser asks for them, so the page itself converts nothing.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_image_filters
 */
$Module = $Params['Module'];
$nodeID = (int)$Params['NodeID'];
$node = $nodeID > 0 ? eZContentObjectTreeNode::fetch( $nodeID ) : null;
if ( !$node instanceof eZContentObjectTreeNode )
    return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
if ( !$node->canRead() )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

// The image attributes of the node; the one asked for, else the first with an image
$wanted = isset( $Params['Attribute'] ) ? (string)$Params['Attribute'] : '';
$imageAttributes = array();
$attribute = null;
foreach ( $node->dataMap() as $identifier => $candidate )
{
    if ( $candidate->attribute( 'data_type_string' ) !== 'ezimage' || !$candidate->hasContent() )
        continue;
    $imageAttributes[] = $identifier;
    if ( $attribute === null || $identifier === $wanted )
        $attribute = $candidate;
}

// Every alias: its filters as image.ini writes them, and whether it uses a filter of this extension
$aliases = array();
$manager = eZImageManager::factory();
foreach ( $manager->aliasList() as $name => $alias )
{
    if ( $name === 'original' )
        continue;
    $filters = array();
    $own = false;
    foreach ( (array)$alias['filters'] as $filter )
    {
        $data = expImageFiltersGeometry::data( $filter );
        $filters[] = $filter['name'] . ( $data ? '=' . implode( ';', $data ) : '' );
        if ( expImageFiltersGeometry::isOwnFilter( $filter['name'] ) )
            $own = true;
    }
    $aliases[] = array( 'name' => (string)$name, 'filters' => $filters, 'own' => $own,
                        'reference' => isset( $alias['reference'] ) && $alias['reference'] ? (string)$alias['reference'] : '' );
}
// The extension's aliases first, then the others; each group by name
usort( $aliases, function ( $a, $b )
{
    if ( $a['own'] !== $b['own'] )
        return $a['own'] ? -1 : 1;
    return strcmp( $a['name'], $b['name'] );
} );

$tpl = eZTemplate::factory();
$tpl->setVariable( 'node', $node );
$tpl->setVariable( 'attribute', $attribute );
$tpl->setVariable( 'image_attributes', $imageAttributes );
$tpl->setVariable( 'aliases', $aliases );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:exp_image_filters/preview.tpl' );
$Result['path'] = array( array( 'url' => false, 'text' => ezpI18n::tr( 'extension/exp_image_filters', 'Image alias preview' ) ),
                         array( 'url' => $node->attribute( 'url_alias' ), 'text' => $node->attribute( 'name' ) ) );
