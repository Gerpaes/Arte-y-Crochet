{* Productos del correo de confirmación: nombre, cantidad y precio. *}
{foreach $list as $product}
<tr>
  <td style="padding:10px 0;border-top:1px solid #e6d9d2;">{$product['name']}{if $product['quantity'] > 1} × {$product['quantity']}{/if}</td>
  <td align="right" style="padding:10px 0;border-top:1px solid #e6d9d2;white-space:nowrap;">{$product['price']}</td>
</tr>
{/foreach}
