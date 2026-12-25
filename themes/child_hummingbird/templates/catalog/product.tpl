{extends file='parent:catalog/product.tpl'}

{* Botón «Pedir uno personalizado» por WhatsApp (#6).
   Número: Parámetros de la tienda > Contacto > Tiendas, con prefijo (+34). Sin teléfono no se muestra. *}
{block name='product_buy'}
  {$smarty.block.parent}

  {$telefono = $shop.phone|regex_replace:'/[^0-9]/':''}
  {if $telefono}
    {$mensaje = 'Hola, me gustaría uno personalizado como: '|cat:$product.name|cat:' (ref. '|cat:$product.id_product|cat:')'}
    <a
      class="btn btn-personalizado w-100 mt-3"
      href="https://wa.me/{$telefono}?text={$mensaje|escape:'url'}"
      target="_blank"
      rel="noopener nofollow"
    >
      <i class="material-icons" aria-hidden="true">&#xE0B7;</i>
      {l s='Pedir uno personalizado por WhatsApp' d='Shop.Theme.Catalog'}
    </a>
  {/if}
{/block}
