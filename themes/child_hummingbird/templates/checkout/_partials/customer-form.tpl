{extends file='parent:checkout/_partials/customer-form.tpl'}

{* Sin tratamiento ni contraseña: solo los datos necesarios para el pedido (#7) *}
{block name='form_field'}
  {if $field.name !== 'id_gender' && $field.name !== 'password'}
    {$smarty.block.parent}
  {/if}
{/block}
