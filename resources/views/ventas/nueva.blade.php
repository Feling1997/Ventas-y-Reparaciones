@extends('layouts.app')

@section('titulo', 'Nueva Venta')

@section('contenido')
@php
    $configuracionPos = is_array($configuracionVenta ?? null) ? $configuracionVenta : [];
    $clientePredeterminadoId = (int) ($configuracionPos['cliente_predeterminado_id'] ?? $configuracionPos['id_cliente_predeterminado'] ?? 1);
    $clientePredeterminadoNombre = trim((string) ($configuracionPos['cliente_predeterminado_nombre'] ?? 'Consumidor Final'));
    $clientePredeterminadoNombre = $clientePredeterminadoNombre !== '' ? $clientePredeterminadoNombre : 'Consumidor Final';
    $formaPagoPredeterminada = strtoupper((string) ($configuracionPos['forma_pago_predeterminada'] ?? 'CONTADO'));
    $formaPagoPredeterminada = in_array($formaPagoPredeterminada, ['CONTADO', 'CUENTA_CORRIENTE'], true) ? $formaPagoPredeterminada : 'CONTADO';
    $listaPredeterminadaId = (int) ($configuracionPos['lista_precio_predeterminada_id'] ?? $configuracionPos['id_lista_precio_predeterminada'] ?? 0);
    if ($listaPredeterminadaId <= 0) {
        foreach (($listasPrecios ?? []) as $listaDisponible) {
            $nombreListaDisponible = mb_strtolower(trim((string) ($listaDisponible['nombre'] ?? '')));
            if ($nombreListaDisponible === 'público' || $nombreListaDisponible === 'publico') {
                $listaPredeterminadaId = (int) ($listaDisponible['id'] ?? 0);
                break;
            }
        }
    }
    $listaPredeterminadaId = $listaPredeterminadaId > 0 ? $listaPredeterminadaId : (int) ($idListaPredeterminada ?? 0);
@endphp
<style>
.pos-workspace{display:grid;gap:.55rem;grid-template-rows:auto auto minmax(0,1fr) auto;height:calc(100vh - 86px);min-height:560px;overflow:hidden}.pos-heading{align-items:center;display:flex;justify-content:space-between;min-height:34px}.pos-heading h1{font-size:1.15rem;margin:0}.pos-heading small{color:#64748b}.pos-commandbar{align-items:end;background:#fff;border:1px solid #dbe2ea;border-radius:.65rem;box-shadow:0 1px 2px rgba(15,23,42,.05);display:grid;gap:.55rem;grid-template-columns:minmax(280px,1.6fr) minmax(180px,.75fr) minmax(180px,.75fr) auto;margin:0!important;padding:.65rem!important}.pos-field{min-width:0;position:relative}.pos-field label,.pos-window-field label{color:#334155;display:block;font-size:.72rem;font-weight:700;margin-bottom:.22rem}.pos-field input,.pos-field select,.pos-window-field input{height:2.25rem;width:100%}.pos-client-results{background:#fff;border:1px solid #cbd5e1;border-radius:.45rem;box-shadow:0 12px 28px rgba(15,23,42,.18);left:0;list-style:none;margin:.2rem 0 0;max-height:230px;overflow:auto;padding:.2rem;position:absolute;right:0;top:100%;z-index:1040}.pos-client-results:empty{display:none}.pos-client-results button{background:#fff;border:0;border-radius:.35rem;color:#1f2937;text-align:left;width:100%}.pos-client-results button:hover,.pos-client-results button:focus{background:#eaf3ff}.pos-account{align-items:end;display:grid;gap:.45rem;grid-template-columns:120px 150px}.pos-account p{font-size:.75rem;margin:0}.pos-products{background:#fff;border:1px solid #dbe2ea;border-radius:.65rem;display:flex;flex-direction:column;margin:0!important;min-height:0;overflow:hidden;padding:0!important}.pos-products-title{align-items:center;border-bottom:1px solid #e5e7eb;display:flex;gap:1rem;justify-content:space-between;min-height:40px;padding:.45rem .7rem}.pos-products-title h2{font-size:1rem;margin:0}.pos-message{font-size:.8rem;margin:0;text-align:right}.pos-table-scroll{flex:1;min-height:0;overflow:auto}.pos-table{border-collapse:separate;border-spacing:0;margin:0;width:100%}.pos-table th{background:#f1f5f9;border-bottom:1px solid #cbd5e1;color:#334155;font-size:.72rem;letter-spacing:.025em;padding:.5rem .6rem;position:sticky;text-transform:uppercase;top:0;z-index:2}.pos-table td{border-bottom:1px solid #e5e7eb;padding:.42rem .6rem;vertical-align:middle}.pos-table th:nth-child(1),.pos-table td:nth-child(1){width:115px}.pos-table th:nth-child(3),.pos-table td:nth-child(3),.pos-table th:nth-child(4),.pos-table td:nth-child(4),.pos-table th:nth-child(5),.pos-table td:nth-child(5){text-align:right;width:130px}.pos-table th:last-child,.pos-table td:last-child{text-align:center;width:90px}.pos-table input{height:2rem;min-width:78px;width:100%}.pos-empty{color:#64748b;padding:2rem!important;text-align:center!important}.pos-footer{align-items:stretch;background:#111827;border-radius:.7rem;color:#fff;display:grid;gap:.7rem;grid-template-columns:minmax(0,1fr) auto;padding:.65rem .75rem}.pos-totals{align-items:center;display:grid;gap:.45rem;grid-template-columns:repeat(3,minmax(105px,1fr)) minmax(160px,1.3fr)}.pos-total{border-right:1px solid rgba(255,255,255,.16);display:flex;flex-direction:column;font-size:.72rem;padding-right:.65rem}.pos-total strong{font-size:1rem}.pos-total-total{border-right:0}.pos-total-total strong{color:#65b5ff;font-size:1.55rem;line-height:1.1}.pos-actions{align-items:center;display:flex;gap:.5rem}.pos-actions button{min-width:125px}.pos-floating-window{background:#f8fafc;border:1px solid #9aa5b1;border-radius:.6rem;box-shadow:0 18px 48px rgba(15,23,42,.28);display:flex;flex-direction:column;margin:0!important;max-height:none;max-width:none;min-height:120px;min-width:280px;overflow:hidden;padding:0!important;position:fixed;z-index:1060}.pos-floating-window[hidden]{display:none}.pos-loader-window{height:220px;width:600px}.pos-search-window{height:520px;width:900px;z-index:1070}.pos-window-resize{position:absolute;z-index:5}.pos-window-resize[data-edge="n"],.pos-window-resize[data-edge="s"]{cursor:ns-resize;height:7px;left:10px;right:10px}.pos-window-resize[data-edge="n"]{top:-2px}.pos-window-resize[data-edge="s"]{bottom:-2px}.pos-window-resize[data-edge="e"],.pos-window-resize[data-edge="w"]{bottom:10px;cursor:ew-resize;top:10px;width:7px}.pos-window-resize[data-edge="e"]{right:-2px}.pos-window-resize[data-edge="w"]{left:-2px}.pos-window-resize[data-edge="ne"],.pos-window-resize[data-edge="nw"],.pos-window-resize[data-edge="se"],.pos-window-resize[data-edge="sw"]{height:12px;width:12px}.pos-window-resize[data-edge="ne"]{cursor:nesw-resize;right:-2px;top:-2px}.pos-window-resize[data-edge="nw"]{cursor:nwse-resize;left:-2px;top:-2px}.pos-window-resize[data-edge="se"]{bottom:-2px;cursor:nwse-resize;right:-2px}.pos-window-resize[data-edge="sw"]{bottom:-2px;cursor:nesw-resize;left:-2px}.pos-window-titlebar{align-items:center;background:#e8edf3;border-bottom:1px solid #b8c2cc;cursor:move;display:flex;justify-content:space-between;min-height:38px;padding:.4rem .65rem;touch-action:none;user-select:none}.pos-window-titlebar strong{font-size:.86rem}.pos-window-titlebar button{cursor:pointer;min-height:28px;padding:.15rem .55rem}.pos-window-body{flex:1;min-height:0;overflow:auto;padding:.75rem}.pos-loader-fields{align-items:end;display:grid;gap:.4rem;grid-template-columns:minmax(180px,260px) 76px 76px 100px auto}.pos-loader-fields button{font-size:.78rem;height:2rem;padding:.25rem .55rem;white-space:nowrap}.pos-loader-fields input{height:2rem}.pos-price-warning{background:#fff3cd;border:1px solid #ffecb5;border-radius:.4rem;color:#664d03;font-size:.78rem;grid-column:1/-1;margin:0;padding:.45rem .6rem}.pos-price-warning[hidden]{display:none}.pos-search-body{display:grid;gap:.55rem;grid-template-rows:auto minmax(0,1fr);overflow:hidden}.pos-search-toolbar{display:grid;gap:.45rem;grid-template-columns:170px minmax(220px,1fr) 190px}.pos-search-toolbar label{color:#334155;font-size:.7rem;font-weight:700;margin:0}.pos-search-toolbar input,.pos-search-toolbar select{height:2.2rem;margin-top:.18rem;width:100%}.pos-search-results{border:1px solid #d4dbe3;border-radius:.4rem;overflow:auto}.pos-search-table{border-collapse:collapse;width:100%}.pos-search-table th{background:#eef2f6;font-size:.72rem;padding:.45rem;position:sticky;text-align:left;top:0}.pos-search-table td{border-top:1px solid #e5e7eb;padding:.45rem}.pos-product-row{cursor:pointer}.pos-product-row:hover,.pos-product-row:focus,.pos-product-row.is-selected{background:#dcecff;outline:0}.pos-product-row.is-disabled{color:#9ca3af;cursor:not-allowed}.pos-window-status{color:#64748b;font-size:.78rem;padding:1.5rem;text-align:center}.pos-window-close{background:transparent!important;border:0!important;color:#334155!important}.pos-window-close:hover{background:#dc3545!important;color:#fff!important}@media(max-width:991.98px){.pos-workspace{height:auto;min-height:calc(100vh - 86px);overflow:visible}.pos-commandbar{grid-template-columns:1fr 1fr}.pos-field-cliente{grid-column:1/-1}.pos-products{min-height:460px}.pos-footer{grid-template-columns:1fr}.pos-floating-window{min-width:320px}.pos-loader-fields{grid-template-columns:1fr 1fr}.pos-window-field-code{grid-column:1/-1}.pos-loader-fields button{grid-column:1/-1}.pos-totals{grid-template-columns:repeat(2,1fr)}}@media(max-width:575.98px){.pos-commandbar{grid-template-columns:1fr}.pos-field-cliente{grid-column:auto}.pos-account{grid-template-columns:1fr}.pos-totals{grid-template-columns:1fr 1fr}.pos-actions{display:grid;grid-template-columns:1fr 1fr}.pos-actions button{min-width:0}.pos-floating-window{left:8px!important;width:calc(100vw - 16px)!important}}
</style>

<div class="pos-workspace">
    <header class="pos-heading"><div><h1>Nueva Venta</h1><small>Operación rápida de mostrador</small></div><span class="badge text-bg-light border">POS · teclado y lector</span></header>
    <section class="pos-commandbar" aria-label="Datos principales de la venta">
        <div class="pos-field pos-field-cliente">
            <label for="buscar-cliente">Cliente</label>
            <input id="buscar-cliente" type="search" autocomplete="off" placeholder="Nombre, teléfono o documento" value="{{ $clientePredeterminadoNombre }}">
            <input id="id-cliente" type="hidden" value="{{ $clientePredeterminadoId > 0 ? $clientePredeterminadoId : 1 }}">
            <ul class="pos-client-results" id="sugerencias-clientes"></ul>
        </div>
        <div class="pos-field">
            <label for="lista-precio-venta">Lista de precios</label>
            <select id="lista-precio-venta">
                @foreach (($listasPrecios ?? []) as $listaPrecio)
                    <option value="{{ $listaPrecio['id'] }}" {{ $listaPredeterminadaId === (int) $listaPrecio['id'] ? 'selected' : '' }}>{{ $listaPrecio['nombre'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="pos-field">
            <label for="forma-pago">Forma de pago</label>
            <select id="forma-pago"><option value="CONTADO" @selected($formaPagoPredeterminada === 'CONTADO')>Contado</option><option value="CUENTA_CORRIENTE" @selected($formaPagoPredeterminada === 'CUENTA_CORRIENTE')>Cuenta corriente</option></select>
        </div>
        <div class="pos-account" id="panel-cuenta-corriente" hidden>
            <div class="pos-field"><label for="anticipo-venta">Anticipo</label><input id="anticipo-venta" type="number" min="0" step="0.01" value="0"></div>
            <div><p>Saldo: <strong id="saldo-financiar">0</strong></p><p id="estado-cuenta-corriente"></p></div>
        </div>
    </section>

    <section class="pos-products">
        <div class="pos-products-title"><h2>Productos</h2><p class="pos-message" id="mensaje-venta" role="status" aria-live="polite"></p></div>
        <div class="pos-table-scroll">
            <table class="pos-table">
                <thead><tr><th>Cantidad</th><th>Descripción</th><th>Precio</th><th>Descuento</th><th>Subtotal</th><th>Acciones</th></tr></thead>
                <tbody id="items-carrito"></tbody>
            </table>
        </div>
    </section>

    <footer class="pos-footer">
        <div class="pos-totals">
            <div class="pos-total">Subtotal <strong id="subtotal-carrito">{{ $carrito['subtotal'] ?? 0 }}</strong></div>
            <div class="pos-total">Descuento <strong id="descuento-carrito">{{ $carrito['descuento'] ?? 0 }}</strong></div>
            <div class="pos-total">Items <strong id="cantidad-items-carrito">{{ $carrito['cantidad_items'] ?? 0 }}</strong></div>
            <div class="pos-total pos-total-total">Total <strong id="total-carrito">{{ $carrito['total'] ?? 0 }}</strong></div>
        </div>
        <div class="pos-actions"><button id="confirmar-venta" type="button">Confirmar</button><button id="vaciar-carrito" class="btn-light-action" type="button">Vaciar</button></div>
    </footer>
</div>

<section class="pos-floating-window pos-loader-window" id="ventana-carga-producto" aria-label="Carga de productos">
    <div class="pos-window-titlebar" data-window-handle>
        <strong>Carga de productos</strong>
        <button class="pos-window-close" type="button" data-window-close aria-label="Cerrar">✕</button>
    </div>
    <div class="pos-window-body">
        <div class="pos-loader-fields">
            <div class="pos-window-field pos-window-field-code"><label for="codigo-producto">Código de barras</label><input id="codigo-producto" type="text" inputmode="numeric" autocomplete="off" spellcheck="false"></div>
            <div class="pos-window-field"><label for="cantidad-producto">Cantidad</label><input id="cantidad-producto" type="number" min="1" step="1" value="1"></div>
            <div class="pos-window-field"><label for="descuento-producto">Descuento %</label><input id="descuento-producto" type="number" min="0" max="100" step="0.01" value="0"></div>
            <div class="pos-window-field"><label for="precio-producto">Precio</label><input id="precio-producto" type="number" min="0" step="0.01" disabled></div>
            <button id="abrir-buscador-productos" type="button">Buscar producto</button>
            <p class="pos-price-warning" id="advertencia-precio" hidden>Este producto no posee precio para la lista seleccionada. Ingresá un precio manual.</p>
        </div>
    </div>
</section>

<section class="pos-floating-window pos-search-window" id="ventana-buscar-producto" aria-label="Buscar producto" hidden>
    <div class="pos-window-titlebar" data-window-handle>
        <strong>Buscar producto activo</strong>
        <button class="pos-window-close" type="button" data-window-close aria-label="Cerrar">✕</button>
    </div>
    <div class="pos-window-body pos-search-body">
        <div class="pos-search-toolbar">
            <label>Buscar por
                <select id="filtro-producto">
                    <option value="nombre" selected>Nombre</option>
                    <option value="codigo">Código</option>
                    <option value="codigo_barras">Código de barras</option>
                    <option value="marca">Marca</option>
                    <option value="rubro">Rubro</option>
                    <option value="proveedor">Proveedor</option>
                </select>
            </label>
            <label>Buscar
                <input id="buscar-producto-venta" type="search" autocomplete="off" placeholder="Escribí para buscar">
            </label>
            <label>Ordenar por
                <select id="orden-producto">
                    <option value="az" selected>A-Z</option>
                    <option value="za">Z-A</option>
                    <option value="mas_vendidos">Más vendidos</option>
                    <option value="mas_nuevos">Más nuevos</option>
                    <option value="fecha_alta">Fecha de alta</option>
                    <option value="codigo">Código</option>
                    <option value="precio_menor">Precio menor</option>
                    <option value="precio_mayor">Precio mayor</option>
                    <option value="stock">Stock</option>
                </select>
            </label>
        </div>
        <div class="pos-search-results">
            <table class="pos-search-table">
                <thead><tr><th>Código</th><th>Código de barras</th><th>Descripción</th><th>Precio</th><th>Stock</th></tr></thead>
                <tbody id="sugerencias-productos-venta"><tr><td class="pos-window-status" colspan="5">Escribí para buscar productos activos.</td></tr></tbody>
            </table>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>
(() => {
'use strict';
const $=id=>document.getElementById(id), token=document.querySelector('meta[name="csrf-token"]').content;
const cliente=$('buscar-cliente'),idCliente=$('id-cliente'),clientes=$('sugerencias-clientes'),codigo=$('codigo-producto'),cantidad=$('cantidad-producto'),descuento=$('descuento-producto'),precio=$('precio-producto'),avisoPrecio=$('advertencia-precio'),abrirBuscar=$('abrir-buscador-productos'),lista=$('lista-precio-venta'),pago=$('forma-pago'),anticipo=$('anticipo-venta'),panelCuenta=$('panel-cuenta-corriente'),saldo=$('saldo-financiar'),estadoCuenta=$('estado-cuenta-corriente'),items=$('items-carrito'),subtotal=$('subtotal-carrito'),descuentoTotal=$('descuento-carrito'),total=$('total-carrito'),cantidadItems=$('cantidad-items-carrito'),mensaje=$('mensaje-venta'),vaciar=$('vaciar-carrito'),confirmar=$('confirmar-venta');
const buscador=$('buscar-producto-venta'),campoFiltro=$('filtro-producto'),orden=$('orden-producto'),tablaBusqueda=$('sugerencias-productos-venta');
const KEY_LISTA='ventas.pos.lista-precio',KEY_PAGO='ventas.pos.forma-pago'; let z=1080,esperaCliente,esperaBuscar,productos=[],seleccion=0,pendiente=null,procesando=false;
const leer=(k,d=null)=>{try{const v=localStorage.getItem(k);return v===null?d:JSON.parse(v)}catch{return d}},guardar=(k,v)=>{try{localStorage.setItem(k,JSON.stringify(v))}catch{}},limitar=(v,a,b)=>Math.min(Math.max(v,a),Math.max(a,b));
const crearVentanaFlotante=(el,key,opt)=>{
 const estado=leer(key,{}),minW=opt.minW||280,minH=opt.minH||120; let abierta=estado.open??opt.open;
 ['n','ne','e','se','s','sw','w','nw'].forEach(edge=>{const h=document.createElement('i');h.className='pos-window-resize';h.dataset.edge=edge;el.appendChild(h)});
 const dimensiones=()=>{const w=limitar(Number(estado.width)||opt.width,minW,innerWidth-16),h=limitar(Number(estado.height)||opt.height,minH,innerHeight-16);return {w,h,x:limitar(Number.isFinite(Number(estado.x))?Number(estado.x):opt.x(w),8,innerWidth-w-8),y:limitar(Number.isFinite(Number(estado.y))?Number(estado.y):opt.y(h),8,innerHeight-h-8)}};
 const inicial=dimensiones();Object.assign(el.style,{width:inicial.w+'px',height:inicial.h+'px',left:inicial.x+'px',top:inicial.y+'px'});el.hidden=!abierta;
 const salvar=()=>guardar(key,{x:Math.round(el.offsetLeft),y:Math.round(el.offsetTop),width:Math.round(el.offsetWidth),height:Math.round(el.offsetHeight),open:!el.hidden});
 const frente=()=>el.style.zIndex=String(++z),abrir=()=>{el.hidden=false;abierta=true;frente();salvar()},cerrar=()=>{el.hidden=true;abierta=false;salvar()},alternar=()=>el.hidden?abrir():cerrar();
 el.querySelectorAll('[data-window-close]').forEach(b=>b.addEventListener('click',cerrar)); el.addEventListener('pointerdown',frente);
 const iniciar=(ev,tipo)=>{if(tipo==='move'&&ev.target.closest('button,input,select'))return;ev.preventDefault();frente();const sx=ev.clientX,sy=ev.clientY,r=el.getBoundingClientRect(),edge=tipo==='move'?'':tipo;document.body.style.userSelect='none';
  const mover=e=>{let x=r.left,y=r.top,w=r.width,h=r.height,dx=e.clientX-sx,dy=e.clientY-sy;if(tipo==='move'){x+=dx;y+=dy}else{if(edge.includes('e'))w+=dx;if(edge.includes('s'))h+=dy;if(edge.includes('w')){w-=dx;x+=dx}if(edge.includes('n')){h-=dy;y+=dy}if(w<minW){if(edge.includes('w'))x-=minW-w;w=minW}if(h<minH){if(edge.includes('n'))y-=minH-h;h=minH}w=Math.min(w,innerWidth-16);h=Math.min(h,innerHeight-16)}x=limitar(x,8,innerWidth-w-8);y=limitar(y,8,innerHeight-h-8);Object.assign(el.style,{left:x+'px',top:y+'px',width:w+'px',height:h+'px'})};
  const fin=()=>{document.removeEventListener('pointermove',mover);document.body.style.userSelect='';salvar()};document.addEventListener('pointermove',mover);document.addEventListener('pointerup',fin,{once:true})};
 el.querySelector('[data-window-handle]').addEventListener('pointerdown',e=>iniciar(e,'move'));el.querySelectorAll('.pos-window-resize').forEach(h=>h.addEventListener('pointerdown',e=>iniciar(e,h.dataset.edge)));
 addEventListener('resize',()=>{const w=Math.min(el.offsetWidth,innerWidth-16),h=Math.min(el.offsetHeight,innerHeight-16);Object.assign(el.style,{width:w+'px',height:h+'px',left:limitar(el.offsetLeft,8,innerWidth-w-8)+'px',top:limitar(el.offsetTop,8,innerHeight-h-8)+'px'});salvar()});
 return{abrir,cerrar,alternar,estaAbierta:()=>!el.hidden,frente,salvar};
};
const winCarga=crearVentanaFlotante($('ventana-carga-producto'),'ventas.pos.ventana-carga.v2',{width:600,height:220,minW:320,minH:135,open:true,x:w=>innerWidth-w-20,y:()=>70});
const winBuscar=crearVentanaFlotante($('ventana-buscar-producto'),'ventas.pos.ventana-busqueda.v2',{width:900,height:520,minW:520,minH:280,open:false,x:w=>Math.round((innerWidth-w)/2),y:()=>60});
const api=async(url,opt={})=>{const r=await fetch(url,{headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token},...opt}),d=await r.json();d.http_ok=r.ok;return d};
const mostrar=(t,error=false)=>{mensaje.textContent=t||'';mensaje.className='pos-message '+(error?'text-danger':'text-success')};
const advertir=(t='')=>{avisoPrecio.textContent=t;avisoPrecio.hidden=!t};
const actualizarCuenta=t=>{const cc=pago.value==='CUENTA_CORRIENTE',a=parseFloat(anticipo.value||0);panelCuenta.hidden=!cc;saldo.textContent=Math.max(0,parseFloat(t||0)-Math.max(0,a));estadoCuenta.textContent=cc?'Cuenta corriente':''};
const renderCarrito=p=>{items.innerHTML='';subtotal.textContent=p.subtotal||0;descuentoTotal.textContent=p.descuento||0;total.textContent=p.total||0;cantidadItems.textContent=p.cantidad_items||0;actualizarCuenta(p.total||0);const xs=p.items||[];if(!xs.length){items.innerHTML='<tr><td class="pos-empty" colspan="6">Todavía no hay productos en la venta.</td></tr>';return}xs.forEach(i=>{const tr=document.createElement('tr'),q=document.createElement('input'),b=document.createElement('button');q.type='number';q.min='.001';q.step='.001';q.value=i.cantidad||1;q.ariaLabel='Cantidad de '+(i.nombre||'producto');q.addEventListener('change',()=>actualizarItem(i.idx||0,q.value,i.precio_unit||0,i.descuento||0));b.type='button';b.className='btn btn-sm btn-outline-danger';b.textContent='Quitar';b.addEventListener('click',async()=>renderCarrito(await api('{{ url('/ventas/carrito') }}/'+(i.idx||0),{method:'DELETE'})));tr.innerHTML='<td></td><td></td><td></td><td></td><td></td><td></td>';tr.children[0].append(q);tr.children[1].textContent=i.nombre||'';tr.children[2].textContent=i.precio_unit||0;tr.children[3].textContent=(i.descuento||0)+' %';tr.children[4].textContent=i.subtotal||0;tr.children[5].append(b);items.append(tr)})};
const resultado=p=>{mostrar(p.error||p.mensaje||'',p.http_ok===false||!!p.error);if(Array.isArray(p.items))renderCarrito(p)};
const agregar=async(prod,cod='',manual=null)=>{const body={id_producto:prod.id||0,cantidad:cantidad.value||1,descuento:descuento.value||0,buscar_producto:cod,id_lista_precio:lista.value||0};if(manual!==null){body.precio_manual_raw=String(manual);body.precio_manual=Number(manual)}const p=await api('{{ url('/ventas/carrito') }}',{method:'POST',body:JSON.stringify(body)}),errorPrecio=p.error&&/precio/i.test(p.error);if(errorPrecio){if(Array.isArray(p.items))renderCarrito(p)}else resultado(p);if(errorPrecio){winCarga.abrir();advertir('Este producto no posee precio para la lista seleccionada. Ingresá un precio manual para continuar.');precio.disabled=false;precio.focus()}return p.http_ok===true&&!p.error};
const actualizarItem=async(idx,cantidad,precio_unit,descuento)=>resultado(await api('{{ url('/ventas/carrito') }}',{method:'PUT',body:JSON.stringify({idx,cantidad,precio_unit,descuento})}));
const limpiarCarga=()=>{codigo.value='';cantidad.value='1';descuento.value='0';precio.value='';precio.disabled=true;pendiente=null;advertir()};
const productosActivos=x=>(Array.isArray(x)?x:[]).filter(p=>p.activo!==false);
const buscarApi=async(q='')=>productosActivos(await api('{{ url('/ventas/productos') }}?q='+encodeURIComponent(q.trim())+'&id_lista_precio='+encodeURIComponent(lista.value||0)));
const normalizar=p=>({...p,codigo:p.codigo??p.id??'',codigo_barras:p.codigo_barras??p.barcode??'',nombre:p.nombre??p.descripcion??'',precio:Number(p.precio||0),stock:Number(p.stock||0)});
const preparar=async p=>{p=normalizar(p);winCarga.abrir();winBuscar.cerrar();codigo.value=p.codigo_barras||String(p.codigo||'');if(p.sin_precio===true||p.precio<=0){pendiente=p;precio.disabled=false;precio.value='';advertir('Este producto no posee precio para la lista seleccionada. Podés ingresar un precio manual.');precio.focus();return}precio.value=p.precio;precio.disabled=true;advertir();const ok=await agregar(p,p.codigo_barras||'');if(ok){limpiarCarga();codigo.focus()}};
const valorFiltro=p=>{const f=campoFiltro.value;if(f==='codigo')return String(p.codigo||p.id||'');if(f==='codigo_barras')return String(p.codigo_barras||'');if(f==='marca')return String(p.marca||'');if(f==='rubro')return String(p.rubro||p.categoria||'');if(f==='proveedor')return String(p.proveedor||'');return String(p.nombre||'')};
const ordenarProductos=xs=>xs.sort((a,b)=>{const o=orden.value,n=(x,y)=>String(x||'').localeCompare(String(y||''),'es',{numeric:true,sensitivity:'base'});if(o==='za')return n(b.nombre,a.nombre);if(o==='mas_vendidos')return Number(b.vendidos||0)-Number(a.vendidos||0)||n(a.nombre,b.nombre);if(o==='mas_nuevos'||o==='fecha_alta')return n(b.creado_en||b.id,a.creado_en||a.id);if(o==='codigo')return n(a.codigo||a.id,b.codigo||b.id);if(o==='precio_menor'||o==='precio_mayor')return (Number(a.precio)-Number(b.precio))*(o==='precio_menor'?1:-1);if(o==='stock')return Number(b.stock)-Number(a.stock);return n(a.nombre,b.nombre)});
const marcar=i=>{const filas=[...tablaBusqueda.querySelectorAll('.pos-product-row')];if(!filas.length)return;seleccion=limitar(i,0,filas.length-1);filas.forEach((f,j)=>f.classList.toggle('is-selected',j===seleccion));filas[seleccion].scrollIntoView({block:'nearest'})};
const renderBusqueda=()=>{const q=buscador.value.trim().toLocaleLowerCase('es'),vistos=ordenarProductos(productos.filter(p=>valorFiltro(p).toLocaleLowerCase('es').includes(q)));tablaBusqueda.innerHTML='';seleccion=0;if(!vistos.length){tablaBusqueda.innerHTML='<tr><td class="pos-window-status" colspan="5">No se encontraron productos activos.</td></tr>';return}vistos.forEach((p,i)=>{const tr=document.createElement('tr');tr.className='pos-product-row';tr.tabIndex=0;tr.innerHTML='<td></td><td></td><td></td><td></td><td></td>';tr.children[0].textContent=p.codigo||p.id||'';tr.children[1].textContent=p.codigo_barras||'';tr.children[2].textContent=p.nombre||'';tr.children[3].textContent=p.sin_precio?'SIN PRECIO':(p.precio_texto||p.precio||0);tr.children[4].textContent=p.stock||0;tr.addEventListener('click',()=>marcar(i));tr.addEventListener('dblclick',()=>preparar(p));tr.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();preparar(p)}});tablaBusqueda.append(tr)});marcar(0)};
const cargarBusqueda=async()=>{tablaBusqueda.innerHTML='<tr><td class="pos-window-status" colspan="5">Buscando productos activos…</td></tr>';try{productos=(await buscarApi('')).map(normalizar);renderBusqueda()}catch(e){tablaBusqueda.innerHTML='<tr><td class="pos-window-status text-danger" colspan="5">No fue posible cargar los productos.</td></tr>'}};
const abrirBusqueda=()=>{winBuscar.abrir();cargarBusqueda().then(()=>{buscador.focus();buscador.select()})};
const procesarCodigo=async entrada=>{if(procesando)return;entrada=(entrada??codigo.value).trim();if(!entrada)return;let cod=entrada,q=parseInt(cantidad.value||'1',10),m=entrada.match(/^([1-9][0-9]*)\*([0-9]+)$/);if(m){q=parseInt(m[1],10);cod=m[2]}else if(!/^[0-9]+$/.test(entrada)){mostrar('Usá un código numérico o el formato cantidad*código.',true);return}procesando=true;cantidad.value=String(q);try{const ps=await buscarApi(cod),p=ps.map(normalizar).find(x=>String(x.codigo_barras)===cod||String(x.codigo)===cod||String(x.id)===cod);if(!p){mostrar('No se encontró un producto activo con el código '+cod+'.',true);return}await preparar(p)}catch(e){mostrar(e.message||'No se pudo agregar el producto.',true)}finally{procesando=false}};
precio.addEventListener('keydown',async e=>{if(e.key!=='Enter'||!pendiente)return;e.preventDefault();const v=Number(precio.value);if(!Number.isFinite(v)||v<0){advertir('Ingresá un precio válido para continuar.');return}const ok=await agregar(pendiente,pendiente.codigo_barras||'',v);if(ok){limpiarCarga();codigo.focus()}});
let timerLector=0,ultima=0,pulsos=0,rapido=true;
codigo.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();clearTimeout(timerLector);procesarCodigo();return}if(e.key.length===1&&/^[0-9*]$/.test(e.key)){const ahora=performance.now();if(codigo.value===''||(codigo.selectionStart===0&&codigo.selectionEnd===codigo.value.length)){pulsos=1;rapido=true}else{pulsos++;if(ultima&&ahora-ultima>35)rapido=false}ultima=ahora}else if(e.key==='Backspace'||e.key==='Delete')rapido=false});
codigo.addEventListener('input',()=>{clearTimeout(timerLector);const v=codigo.value.trim(),c=v.includes('*')?v.split('*').pop():v;if(rapido&&pulsos>=6&&c.length>=5&&/^([1-9][0-9]*\*)?[0-9]+$/.test(v))timerLector=setTimeout(()=>procesarCodigo(),65)});
let bufferGlobal='',ultimaGlobal=0,timerGlobal=0;
document.addEventListener('keydown',e=>{if(e.key==='Escape'){e.preventDefault();if(winBuscar.estaAbierta())winBuscar.cerrar();else winCarga.alternar();return}if(e.key==='F2'){e.preventDefault();abrirBusqueda();return}const t=e.target,editable=t instanceof HTMLInputElement||t instanceof HTMLTextAreaElement||t instanceof HTMLSelectElement||t?.isContentEditable;if(editable||e.ctrlKey||e.altKey||e.metaKey)return;if(e.key.length===1&&/^[0-9*]$/.test(e.key)){const ahora=performance.now();if(!ultimaGlobal||ahora-ultimaGlobal>120)bufferGlobal='';bufferGlobal+=e.key;ultimaGlobal=ahora;clearTimeout(timerGlobal);const c=bufferGlobal.includes('*')?bufferGlobal.split('*').pop():bufferGlobal;if(c.length>=5)timerGlobal=setTimeout(()=>{const v=bufferGlobal;bufferGlobal='';winCarga.abrir();codigo.value=v;procesarCodigo(v)},65)}},true);
cliente.addEventListener('input',()=>{clearTimeout(esperaCliente);esperaCliente=setTimeout(async()=>{const q=cliente.value.trim();clientes.innerHTML='';if(!q)return;(await api('{{ url('/ventas/clientes') }}?q='+encodeURIComponent(q))).forEach(c=>{const li=document.createElement('li'),b=document.createElement('button');b.type='button';b.textContent=[c.nombre,c.documento,c.telefono].filter(Boolean).join(' ');b.addEventListener('click',()=>{idCliente.value=c.id||1;cliente.value=c.nombre||'';clientes.innerHTML=''});li.append(b);clientes.append(li)})},250)});
buscador.addEventListener('input',()=>{clearTimeout(esperaBuscar);esperaBuscar=setTimeout(async()=>{try{productos=(await buscarApi(buscador.value)).map(normalizar);renderBusqueda()}catch{tablaBusqueda.innerHTML='<tr><td class="pos-window-status text-danger" colspan="5">No fue posible buscar productos.</td></tr>'}},180)});campoFiltro.addEventListener('change',renderBusqueda);orden.addEventListener('change',renderBusqueda);
buscador.addEventListener('keydown',e=>{if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();marcar(seleccion+(e.key==='ArrowDown'?1:-1))}else if(e.key==='Enter'){e.preventDefault();const filas=[...tablaBusqueda.querySelectorAll('.pos-product-row')],fila=filas[seleccion]||filas[0];fila?.dispatchEvent(new MouseEvent('dblclick'))}});
abrirBuscar.addEventListener('click',abrirBusqueda);
lista.addEventListener('change',()=>{guardar(KEY_LISTA,lista.value);if(winBuscar.estaAbierta())cargarBusqueda();if(pendiente){pendiente=null;precio.disabled=true;precio.value='';advertir()}});
pago.addEventListener('change',()=>{guardar(KEY_PAGO,pago.value);actualizarCuenta(total.textContent||0)});anticipo.addEventListener('input',()=>actualizarCuenta(total.textContent||0));
vaciar.addEventListener('click',async()=>{renderCarrito(await api('{{ url('/ventas/carrito') }}',{method:'DELETE'}));codigo.focus()});
confirmar.addEventListener('click',async()=>{resultado(await api('{{ url('/ventas/confirmar') }}',{method:'POST',body:JSON.stringify({id_cliente:idCliente.value||1,tipo_comprobante:98,forma_pago:pago.value||'CONTADO',anticipo:anticipo.value||0})}));codigo.focus()});
const restaurar=(el,k)=>{const v=leer(k,'');if(v!==''&&[...el.options].some(o=>o.value===String(v)))el.value=String(v)};restaurar(lista,KEY_LISTA);restaurar(pago,KEY_PAGO);actualizarCuenta(total.textContent||0);api('{{ url('/ventas/carrito') }}').then(renderCarrito).catch(e=>mostrar(e.message,true));setTimeout(()=>{if(winCarga.estaAbierta())codigo.focus()},0);
})();
</script>
@endpush

