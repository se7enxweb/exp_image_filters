{* exp_image_filters: one image alias at its exact size.

   Parameters:
     attribute  the ezimage content object attribute (required)
     alias      the alias name, for example 'expif_card' (default 'expif_card')
     alt        alternative text (default: the image's own alternative text)
     class      extra CSS classes
     lazy       false() for an image in the first screen (default true())

   {include uri='design:exp_image_filters/image.tpl' attribute=$node.data_map.image alias='expif_card'}

   The width and height attributes come from the alias, so the browser reserves the exact space before the file
   arrives. With on-demand aliases ([AliasSettings] AliasGeneration=on-demand) they are known without making the
   file: it is made when the browser asks for it. *}
{if and( is_set( $attribute ), $attribute.has_content )}
{def $expif_alias = cond( is_set( $alias ), $alias, 'expif_card' )
     $expif_image = $attribute.content[$expif_alias]
     $expif_alt = cond( and( is_set( $alt ), $alt|ne( '' ) ), $alt, $attribute.content.alternative_text )}
{if $expif_image.url}
<img src={$expif_image.url|ezroot} width="{$expif_image.width}" height="{$expif_image.height}" alt="{$expif_alt|wash}" class="expif-image expif-{$expif_alias|wash}{if is_set( $class )} {$class|wash}{/if}"{if or( is_set( $lazy )|not, $lazy )} loading="lazy"{/if} decoding="async" />
{/if}
{undef $expif_alias $expif_image $expif_alt}
{/if}
