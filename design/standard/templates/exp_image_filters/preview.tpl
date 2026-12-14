{* exp_image_filters/preview: the original and every alias of one image attribute (see modules/exp_image_filters/preview.php) *}
<div class="expif-preview">
<div class="box-header"><h1 class="context-title">{'Image alias preview'|i18n( 'extension/exp_image_filters' )}: {$node.name|wash}</h1></div>

{if $attribute|not}
<p class="a4-meta">{'This node has no image.'|i18n( 'extension/exp_image_filters' )}</p>
{else}
{def $image = $attribute.content}
<p class="a4-meta">
    {'Attribute'|i18n( 'extension/exp_image_filters' )}: {$attribute.contentclass_attribute_identifier|wash}
    {if $image_attributes|count|gt( 1 )}
        ({foreach $image_attributes as $identifier}<a href={concat( 'exp_image_filters/preview/', $node.node_id, '/(attribute)/', $identifier )|ezurl}>{$identifier|wash}</a>{delimiter}, {/delimiter}{/foreach})
    {/if}
    &middot; {'Width and height are what a template gets before the file exists; the files are made on demand when this page asks for them.'|i18n( 'extension/exp_image_filters' )}
</p>

<h2>{'Before: the original'|i18n( 'extension/exp_image_filters' )}</h2>
<div class="a4-card expif-preview-card">
    <p><span class="a4-tag">original</span> <strong data-expif-size="{$image.original.width}x{$image.original.height}">{$image.original.width} &times; {$image.original.height}</strong> <span class="a4-meta">{$image.original.mime_type|wash}</span></p>
    <img class="expif-preview-image" src={$image.original.url|ezroot} width="{$image.original.width}" height="{$image.original.height}" alt="{$image.alternative_text|wash}" />
</div>

<h2>{'After: every alias of the site'|i18n( 'extension/exp_image_filters' )}</h2>
<div class="a4-grid is-wide expif-preview-grid">
{foreach $aliases as $alias}
    {def $variation = $image[$alias.name]}
    <div class="a4-card expif-preview-card{if $alias.own} is-info{/if}" data-expif-alias="{$alias.name|wash}">
        <p>
            <span class="a4-tag{if $alias.own} is-accent{/if}">{$alias.name|wash}</span>
            {if $variation.url}<strong data-expif-size="{$variation.width}x{$variation.height}">{$variation.width} &times; {$variation.height}</strong>{/if}
            {if $alias.reference}<span class="a4-meta">{'from'|i18n( 'extension/exp_image_filters' )} {$alias.reference|wash}</span>{/if}
        </p>
        <p><code class="expif-preview-filters">{foreach $alias.filters as $filter}{$filter|wash}{delimiter}<br />{/delimiter}{/foreach}</code></p>
        {if $variation.url}
        <img class="expif-preview-image" src={$variation.url|ezroot} width="{$variation.width}" height="{$variation.height}" alt="{$alias.name|wash}" loading="lazy" decoding="async" />
        {/if}
    </div>
    {undef $variation}
{/foreach}
</div>
{undef $image}
{/if}
</div>
