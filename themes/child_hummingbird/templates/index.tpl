{extends file='parent:index.tpl'}

{* Portada. Banner, favoritos y texto final salen de sus módulos; el resto se edita aquí. *}
{block name='hook_home'}
  {$url_personalizado = {url entity='module' name='pedidopersonalizado' controller='formulario'}}
  {$categorias = [
    ['id' => 11, 'nombre' => 'Llaveros', 'foto' => 'llaveros'],
    ['id' => 3, 'nombre' => 'Muñecos y peluches', 'foto' => 'munecos'],
    ['id' => 10, 'nombre' => 'Bolsos', 'foto' => 'bolsos']
  ]}
  {* Categoría de temporada: se cambia con scripts/temporada.sh *}
  {$temporada = Configuration::get('AYC_TEMPORADA')}
  {if $temporada}
    {$categorias[] = ['id' => 14, 'nombre' => $temporada, 'foto' => 'temporada']}
  {/if}

  {hook h='displayHome' mod='ps_imageslider'}

  <section class="inicio-seccion inicio-presentacion container">
    <h1>Crochet hecho a mano en Barcelona</h1>
    <p>Peluches, llaveros y bolsos tejidos punto a punto. Elige uno de los nuestros o cuéntanos el tuyo.</p>
    <div class="inicio-botones">
      <a class="btn btn-primary" href="{url entity='category' id=2}">Ver todos los productos</a>
      <a class="btn btn-personalizado" href="{$url_personalizado}">Pedir uno personalizado</a>
    </div>
  </section>

  <section class="inicio-seccion container">
    <h2>¿Qué buscas?</h2>
    <div class="inicio-categorias" style="--columnas: {$categorias|count}">
      {foreach $categorias as $categoria}
        <a class="inicio-categoria" href="{url entity='category' id=$categoria.id}">
          <img src="{$urls.base_url}themes/child_hummingbird/assets/img/inicio/{$categoria.foto}.webp?v={$categoria.nombre|escape:'url'}" width="800" height="1000" alt="" loading="lazy">
          {$categoria.nombre}
        </a>
      {/foreach}
    </div>
  </section>

  {hook h='displayHome' mod='ps_featuredproducts'}

  <section class="inicio-seccion inicio-como">
    <div class="container">
      <h2>Cómo funciona</h2>
      <ol class="inicio-pasos">
        <li><h3>Eliges</h3><p>Añade lo que te guste y envía el pedido. En la web no pagas nada.</p></li>
        <li><h3>Hablamos</h3><p>Te escribimos por WhatsApp para acordar el pago y la entrega.</p></li>
        <li><h3>Lo recibes</h3><p>En mano en Barcelona, o en tu casa en cualquier punto de España.</p></li>
      </ol>
    </div>
  </section>

  <section class="inicio-seccion inicio-idea container">
    <h2>¿Tienes otra idea en mente?</h2>
    <p>Cuéntanosla y, si quieres, mándanos una foto. Te diremos por WhatsApp si podemos tejerla y cuánto costaría.</p>
    <a class="btn btn-primary" href="{$url_personalizado}">Pedir uno personalizado</a>
  </section>

  {hook h='displayHome' mod='ps_customtext'}
{/block}
