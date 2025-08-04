function actualizarCarrito(idCarrito) {
    fetch(`../api/carrito_detalle_api.php?id=${idCarrito}`)
        .then(res => res.json())
        .then(data => {
            const lista = document.querySelector(".carrito-detalle ul");
            lista.innerHTML = "";
            let total = 0;

            data.forEach(producto => {
                const li = document.createElement("li");
                li.innerHTML = `
                    ${producto.nombre} (${producto.cantidad}) - $${producto.subtotal}
                    <button onclick="modificarProducto(${idCarrito}, ${producto.id_producto}, 'restar')">➖</button>
                    <button onclick="modificarProducto(${idCarrito}, ${producto.id_producto}, 'sumar')">➕</button>
                    ${producto.cantidad == 1 ? `<button onclick="modificarProducto(${idCarrito}, ${producto.id_producto}, 'eliminar')">🗑️</button>` : ""}
                `;
                lista.appendChild(li);
                total += parseFloat(producto.subtotal);
            });

            document.querySelector("#carritoFijo h3").textContent = `Total: $${total}`;
        });
}

function modificarProducto(idCarrito, idProducto, accion) {
    console.log(`Accion: ${accion}, Producto: ${idProducto}`);
    
    // Verificar stock antes de sumar productos
    if (accion === 'sumar') {
        const productoItem = document.querySelector(`.producto-item[data-id='${idProducto}']`);
        const stockInfo = productoItem.querySelector('.stock-info');
        const stockDisponible = parseInt(stockInfo.textContent.match(/\d+/)[0]);
        
        // Obtener cantidad actual en el carrito
        const cantidadActual = 0;
        const resumenItem = document.querySelector(`.producto-item-resumen[data-id='${idProducto}']`);
        if (resumenItem) {
            const cantidadSpan = resumenItem.querySelector('.cantidad');
            cantidadActual = parseInt(cantidadSpan.textContent);
        }
        
        if (cantidadActual >= stockDisponible) {
            alert('⚠️ No hay suficiente stock disponible para agregar más unidades de este producto.');
            return;
        }
    }
    
    fetch(`../api/${accion}_producto_carrito_api.php`, {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: `id_carrito=${idCarrito}&id_producto=${idProducto}`
    })
    .then(() => actualizarCarrito(idCarrito));
}

function actualizarResumenUI(data) {
    console.log('UI: Actualizando resumen completo');
    const resumenLista = document.getElementById('resumen-lista-productos');
    const totalCarritoEl = document.getElementById('total-carrito');
    const botonConfirmar = document.querySelector('.boton-confirmar');
    
    resumenLista.innerHTML = ''; // Limpiar
    
    if (data.productos.length > 0) {
        data.productos.forEach(p => {
            // Obtener información de stock del producto
            const productoItem = document.querySelector(`.producto-item[data-id='${p.id_producto}']`);
            const stockInfo = productoItem ? productoItem.querySelector('.stock-info') : null;
            const stockDisponible = stockInfo ? parseInt(stockInfo.textContent.match(/\d+/)[0]) : 0;
            const stockRestante = stockDisponible - p.cantidad;
            
            const li = document.createElement('li');
            li.className = 'producto-item-resumen';
            li.dataset.id = p.id_producto;
            li.innerHTML = `
                <div class="producto-info">
                    <span class="nombre">${p.nombre}</span>
                    <span class="precio">$${Number(p.precio_unitario).toLocaleString('es-CO')}</span>
                    <div class="stock-resumen" style="font-size: 0.8em; color: ${stockRestante >= 0 ? '#28a745' : '#dc3545'};">
                        Stock restante: ${stockRestante}
                    </div>
                </div>
                <div class="producto-acciones-resumen">
                    ${p.cantidad > 1 ? `<button class="boton-accion-resumen boton-restar-resumen" data-id="${p.id_producto}">➖</button>` : `<button class="boton-accion-resumen boton-eliminar-resumen" data-id="${p.id_producto}">🗑️</button>`}
                    <span class="cantidad">${p.cantidad}</span>
                    <button class="boton-accion-resumen boton-sumar-resumen" data-id="${p.id_producto}" ${stockRestante <= 0 ? 'disabled' : ''}>➕</button>
                </div>`;
            resumenLista.appendChild(li);
        });
        botonConfirmar.disabled = false;
    } else {
        resumenLista.innerHTML = '<li id="carrito-vacio-msg">El carrito está vacío.</li>';
        botonConfirmar.disabled = true;
    }

    totalCarritoEl.textContent = `$${Number(data.total).toLocaleString('es-CO')}`;
}

function validarStockAntesDeConfirmar() {
    const productosEnCarrito = document.querySelectorAll('.producto-item-resumen');
    let productosSinStock = [];
    
    productosEnCarrito.forEach(item => {
        const idProducto = item.dataset.id;
        const cantidad = parseInt(item.querySelector('.cantidad').textContent);
        const stockResumen = item.querySelector('.stock-resumen');
        
        if (stockResumen) {
            const stockRestante = parseInt(stockResumen.textContent.match(/\d+/)[0]);
            if (stockRestante < 0) {
                const nombreProducto = item.querySelector('.nombre').textContent;
                productosSinStock.push(nombreProducto);
            }
        }
    });
    
    if (productosSinStock.length > 0) {
        alert('⚠️ Los siguientes productos no tienen suficiente stock:\n\n' + productosSinStock.join('\n') + '\n\nPor favor, reduce las cantidades o elimina estos productos antes de confirmar el pedido.');
        return false;
    }
    
    return confirm('¿Estás seguro de que deseas confirmar este pedido?');
}