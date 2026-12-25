{extends file='parent:checkout/_partials/steps/personal-information.tpl'}

{* Solo compra como invitado: sin pestaña de iniciar sesión (#7) *}
{block name='step_content'}
  {if $customer.is_logged && !$customer.is_guest}
    {$smarty.block.parent}
  {else}
    {hook h='displayPersonalInformationTop' customer=$customer}
    <div id="checkout-guest-form">
      {render file='checkout/_partials/customer-form.tpl' ui=$register_form guest_allowed=$guest_allowed}
    </div>
  {/if}
{/block}
