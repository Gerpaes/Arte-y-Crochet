{extends file='parent:catalog/_partials/miniatures/product.tpl'}

{* Sin stock pero con pedidos permitidos: botón «Reservar» que lleva a la ficha (#5) *}
{block name='product_actions'}
  {if $product.quantity <= 0 && $product.add_to_cart_url}
    <div class="product-miniature__actions">
      <a
        href="{$product.url}"
        class="product-miniature__details btn btn-outline-primary"
        aria-label="{l s='Reservar %product_name%' sprintf=['%product_name%' => $product.name] d='Shop.Theme.Actions'}"
      >
        {l s='Reservar' d='Shop.Theme.Actions'}
      </a>
    </div>
  {else}
    {$smarty.block.parent}
  {/if}
{/block}
