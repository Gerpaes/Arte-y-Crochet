{extends file='page.tpl'}

{block name='page_title'}Pide tu pieza personalizada{/block}

{block name='page_content'}
  {if $enviado}
    <div class="alert alert-success" role="status">
      <p class="h5">¡Hemos recibido tu idea!</p>
      <p class="mb-0">Te escribiremos por WhatsApp para decirte si es posible y cuánto costaría.</p>
    </div>
    <a class="btn btn-primary" href="{$urls.pages.index}">Volver a la tienda</a>
  {else}
    <p>Cuéntanos qué te gustaría y te diremos por WhatsApp si es posible y cuánto costaría.
      Enviarlo no te compromete a nada.</p>
    {if $nombre_producto}
      <p>Has partido de: <strong>{$nombre_producto}</strong></p>
    {/if}

    <form action="{$url_formulario}" method="post" enctype="multipart/form-data">
      <input type="hidden" name="token" value="{$token_formulario}">
      <input type="hidden" name="id_product" value="{$id_producto}">
      {* Campo trampa para robots: no se ve ni se puede llegar a él con el teclado. *}
      <div style="position:absolute;left:-9999px" aria-hidden="true">
        <label for="pp-web">No rellenes este campo</label>
        <input id="pp-web" type="text" name="web" value="" tabindex="-1" autocomplete="off">
      </div>

      <div class="mb-3">
        <label class="form-label" for="pp-descripcion">¿Qué te gustaría?</label>
        <textarea class="form-control" id="pp-descripcion" name="descripcion" rows="5"
          minlength="10" maxlength="800" required aria-describedby="pp-descripcion-ayuda">{$valores.descripcion}</textarea>
        <div class="form-text" id="pp-descripcion-ayuda">Tamaño, colores, para quién es, si lo necesitas para una fecha…</div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="pp-imagen">Añade una imagen (opcional)</label>
        <input class="form-control" id="pp-imagen" type="file" name="imagen"
          accept="image/jpeg,image/png,image/webp" aria-describedby="pp-imagen-ayuda">
        <div class="form-text" id="pp-imagen-ayuda">JPG, PNG o WebP, de hasta 10 MB.</div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="pp-nombre">Tu nombre</label>
        <input class="form-control" id="pp-nombre" type="text" name="nombre" value="{$valores.nombre}"
          minlength="2" maxlength="60" autocomplete="name" required>
      </div>

      <div class="mb-3">
        <label class="form-label" for="pp-telefono">Tu WhatsApp</label>
        <input class="form-control" id="pp-telefono" type="tel" name="telefono" value="{$valores.telefono}"
          maxlength="20" autocomplete="tel" required>
      </div>

      <div class="form-check mb-4">
        <input class="form-check-input" id="pp-privacidad" type="checkbox" name="privacidad" value="1" required>
        <label class="form-check-label" for="pp-privacidad">
          He leído y acepto la <a href="{$url_privacidad}" target="_blank" rel="noopener">política de privacidad</a>
        </label>
      </div>

      <button class="btn btn-primary" type="submit">Enviar mi idea</button>
    </form>
  {/if}
{/block}
