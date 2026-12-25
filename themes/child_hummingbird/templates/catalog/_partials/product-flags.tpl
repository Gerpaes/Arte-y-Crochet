{* Añade «Agotado» a los productos sin stock que se pueden reservar (#5).
   PrestaShop solo pone su etiqueta cuando se rechazan los pedidos. *}
{$es_reserva = $product.quantity <= 0 && $product.add_to_cart_url}
{if !empty($product.flags) || $es_reserva}
  {block name='product_flags'}
    <ul class="product-flags js-product-flags">
      {if $es_reserva}
        <li class="badge badge-agotado">{l s='Agotado' d='Shop.Theme.Catalog'}</li>
      {/if}
      {foreach from=$product.flags item=flag}
        <li class="badge {$flag.type}">{$flag.label nofilter}</li>
      {/foreach}
    </ul>
  {/block}
{/if}
