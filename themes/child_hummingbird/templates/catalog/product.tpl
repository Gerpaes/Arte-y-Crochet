{extends file='parent:catalog/product.tpl'}

{* Botón «Pedir uno personalizado» (#10): abre el formulario del módulo pedidopersonalizado. *}
{block name='product_buy'}
  {$smarty.block.parent}

  <a
    class="btn btn-personalizado w-100 mt-3"
    href="{url entity='module' name='pedidopersonalizado' controller='formulario' params=['id_product' => $product.id_product]}"
    rel="nofollow"
  >
    <i class="material-icons" aria-hidden="true">&#xE3C9;</i>
    {l s='Pedir uno personalizado' d='Shop.Theme.Catalog'}
  </a>
{/block}
