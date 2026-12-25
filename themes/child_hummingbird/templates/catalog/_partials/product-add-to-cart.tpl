{extends file='parent:catalog/_partials/product-add-to-cart.tpl'}

{* Sin stock pero con pedidos permitidos: el botón pasa a «Reservar» (#5) *}
{block name='product_quantity'}
  {$es_reserva = $product.quantity <= 0 && $product.add_to_cart_url}

  {* .product-quantity needed for JS *}
  <div class="product__actions-qty-add product-quantity">
    <div class="product-actions__quantity product__quantity quantity-button js-quantity-button">
      {include file='components/qty-input.tpl'
        attributes=[
          "id" => "quantity_wanted",
          "class" => "form-control js-quantity-wanted",
          "value" => "{$product.quantity_wanted}",
          "min" => "{$product.quantity_required}"
        ]
      }
    </div>

    <div class="product__add-to-cart add">
      <button
        class="product__add-to-cart-button btn btn-primary"
        data-button-action="add-to-cart"
        type="submit"
        {if !$product.add_to_cart_url}
          aria-disabled="true"
          disabled
        {/if}
        data-ps-ref="add-to-cart"
        {if $es_reserva}
          aria-label="{l s='Reservar %product_name%' sprintf=['%product_name%' => $product.name] d='Shop.Theme.Actions'}"
          title="{l s='Reservar %product_name%' sprintf=['%product_name%' => $product.name] d='Shop.Theme.Actions'}"
        {else}
          aria-label="{l s='Add to cart %product_name%' sprintf=['%product_name%' => $product.name] d='Shop.Theme.Actions'}"
          title="{l s='Add to cart %product_name%' sprintf=['%product_name%' => $product.name] d='Shop.Theme.Actions'}"
        {/if}
      >
        {if $es_reserva}
          <i class="material-icons" aria-hidden="true">&#xE878;</i>
          {l s='Reservar' d='Shop.Theme.Actions'}
        {else}
          <i class="material-icons" aria-hidden="true">&#xE547;</i>
          {l s='Add to cart' d='Shop.Theme.Actions'}
        {/if}
      </button>
    </div>

    {capture name='product_actions'}{hook h='displayProductActions' product=$product}{/capture}
    {if $smarty.capture.product_actions}
      {$smarty.capture.product_actions nofilter}
    {/if}
  </div>
{/block}
