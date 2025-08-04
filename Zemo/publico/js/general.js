document.addEventListener('DOMContentLoaded', function() {

    document.querySelectorAll('.cerrar-alerta').forEach(button => {
        button.addEventListener('click', function() {
            this.closest('.alerta').style.display = 'none';
        });
    });

    function setupFormToggle(showButtonId, formContainerId, cancelButtonId, formToResetId) {
        const btnMostrarForm = document.getElementById(showButtonId);
        const formContainer = document.getElementById(formContainerId);
        const btnCancelar = document.getElementById(cancelButtonId);
        const formToReset = document.getElementById(formToResetId);

        if (btnMostrarForm && formContainer) {
            btnMostrarForm.addEventListener('click', function() {
                formContainer.classList.remove('form-oculto');
                formContainer.scrollIntoView({ behavior: 'smooth' });
                if (formToReset) {
                    formToReset.reset();
                }
                const editForm = document.querySelector('.form-gestion:not(#' + formContainerId + ')');
                if (editForm && !editForm.classList.contains('form-oculto')) {
                    editForm.classList.add('form-oculto');
                    editForm.reset();
                }
            });
        }

        if (btnCancelar && formContainer) {
            btnCancelar.addEventListener('click', function() {
                formContainer.classList.add('form-oculto');
                if (formToReset) {
                    formToReset.reset();
                }
            });
        }
    }

    setupFormToggle('mostrar-form-usuario', 'contenedor-form-usuario', 'cancelar-usuario', 'form-usuario');
    setupFormToggle('mostrar-form-plato', 'contenedor-form-plato', 'cancelar-plato', 'form-plato');
    setupFormToggle('mostrar-form-mesa', 'contenedor-form-mesa', 'cancelar-mesa', 'form-mesa');
    setupFormToggle('mostrar-form-perfil', 'contenedor-form-perfil', 'cancelar-perfil', 'form-perfil');
    setupFormToggle('mostrar-form-agregar-metodo', 'contenedor-form-agregar-metodo', 'cancelar-agregar-metodo', 'form-agregar-metodo');
    setupFormToggle('mostrar-form-estado-metodos', 'contenedor-form-estado-metodos', 'cancelar-estado-metodos', 'form-estado-metodos');
    setupFormToggle('mostrar-form-eliminar-metodo', 'contenedor-form-eliminar-metodo', 'cancelar-eliminar-metodo', 'form-eliminar-metodo');


    function setupEditFormToggle(cancelButtonId, formContainerId, formToResetId) {
        const btnCancelarEditar = document.getElementById(cancelButtonId);
        const editFormContainer = document.getElementById(formContainerId);
        const formToReset = document.getElementById(formToResetId);

        if (btnCancelarEditar && editFormContainer) {
            btnCancelarEditar.addEventListener('click', function() {
                editFormContainer.classList.add('form-oculto');
                if (formToReset) {
                    formToReset.reset();
                }
            });
        }
    }

    setupEditFormToggle('cancelar-editar-usuario', 'contenedor-form-editar-usuario', 'form-editar-usuario');
    setupEditFormToggle('cancelar-editar-plato', 'contenedor-form-editar-plato', 'form-editar-plato');
    setupEditFormToggle('cancelar-editar-mesa', 'contenedor-form-editar-mesa', 'form-editar-mesa');


    function setupEditButtons(buttonClass, fetchUrlBase, idParamName, editFormContainerId, inputMappings) {
        document.querySelectorAll(buttonClass).forEach(button => {
            button.addEventListener('click', function() {
                const itemId = this.dataset.id;
                const createForm = document.querySelector('.form-gestion:not(#' + editFormContainerId + ')');
                if (createForm && !createForm.classList.contains('form-oculto')) {
                    createForm.classList.add('form-oculto');
                    createForm.reset();
                }

                fetch(`${fetchUrlBase}&${idParamName}=${itemId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.error) {
                            console.error('Error:', data.error);
                            alert('Error: ' + data.error);
                        } else {
                            for (const [dataKey, inputId] of Object.entries(inputMappings)) {
                                const inputElement = document.getElementById(inputId);
                                if (inputElement) {
                                    inputElement.value = data[dataKey];
                                }
                            }
                            const editFormContainer = document.getElementById(editFormContainerId);
                            if (editFormContainer) {
                                editFormContainer.classList.remove('form-oculto');
                                editFormContainer.scrollIntoView({ behavior: 'smooth' });
                            }
                        }
                    })
                    .catch(error => console.error('Error al obtener datos:', error));
            });
        });
    }

    const usuarioInputMap = {
        'id_usuario': 'edit_usuario_id',
        'nombre': 'edit_nombre_usuario',
        'rol': 'edit_rol_usuario'
    };
    setupEditButtons('.boton-editar[data-id][data-type="usuario"]', '../publico/index.php?accion=obtener_usuario_edicion', 'id_usuario', 'contenedor-form-editar-usuario', usuarioInputMap);

    const platoInputMap = {
        'id_producto': 'edit_plato_id',
        'nombre': 'edit_nombre_plato',
        'descripcion': 'edit_descripcion_plato',
        'precio': 'edit_precio_plato',
        'stock': 'edit_stock_plato',
        'categoria': 'edit_categoria_plato'
    };
    setupEditButtons('.boton-editar[data-id][data-type="plato"]', '../publico/index.php?accion=obtener_plato_edicion', 'id_plato', 'contenedor-form-editar-plato', platoInputMap);

    const mesaInputMap = {
        'id': 'edit_mesa_id',
        'numero_mesa': 'edit_numero_mesa',
        'capacidad': 'edit_capacidad_mesa'
    };
    setupEditButtons('.boton-editar[data-id][data-type="mesa"]', '../publico/index.php?accion=obtener_mesa_edicion', 'id', 'contenedor-form-editar-mesa', mesaInputMap);


    function setupDeleteButtons(buttonClass, baseUrl, idParamName) {
        document.querySelectorAll(buttonClass).forEach(button => {
            button.addEventListener('click', function(event) {
                const itemId = this.dataset.id;
                event.preventDefault();
                if (confirm('¿Está seguro de eliminar este elemento?')) {
                    window.location.href = `${baseUrl}&${idParamName}=${itemId}`;
                }
            });
        });
    }

    setupDeleteButtons('.boton-eliminar[data-id][data-type="usuario"]', '../publico/index.php?accion=eliminar_usuario', 'id_usuario');
    setupDeleteButtons('.boton-eliminar[data-id][data-type="plato"]', '../publico/index.php?accion=eliminar_plato', 'id_plato');
    setupDeleteButtons('.boton-eliminar[data-id][data-type="mesa"]', '../publico/index.php?accion=eliminar_mesa', 'id');


    function setupFilter(selectId, buttonId, actionParam, filterParamName) {
        const selectFilter = document.getElementById(selectId);
        const btnAplicarFiltro = document.getElementById(buttonId);

        if (selectFilter && btnAplicarFiltro) {
            btnAplicarFiltro.addEventListener('click', function() {
                const selectedValue = selectFilter.value;
                let url = `../publico/index.php?accion=${actionParam}`;

                if (selectedValue) {
                    url += `&${filterParamName}=${encodeURIComponent(selectedValue)}`;
                }
                window.location.href = url;
            });
        }
    }

    setupFilter('filtro_rol_boton', 'aplicar-filtro-rol', 'gestion_usuarios', 'filtro_rol');
    setupFilter('filtro_categoria_boton', 'aplicar-filtro-categoria', 'gestion_menu', 'filtro_categoria');

    document.querySelectorAll('.icono-toggle-detalle').forEach(function(icono) {
        icono.addEventListener('click', function() {
            var idDetalle = this.getAttribute('data-toggle');
            var detalle = document.getElementById(idDetalle);
            if (detalle) {
                var visible = detalle.style.display === 'block';
                detalle.style.display = visible ? 'none' : 'block';
                this.innerHTML = visible ? '<i class=\'fas fa-chevron-right\'></i>' : '<i class=\'fas fa-chevron-down\'></i>';
            }
        });
    });

    $(function() {
        $('.datepicker').datepicker({
            format: 'yyyy-mm-dd',
            language: 'es',
            autoclose: true,
            todayHighlight: true
        });
    });

});