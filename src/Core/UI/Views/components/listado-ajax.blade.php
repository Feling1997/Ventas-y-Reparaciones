@once
    @push('scripts')
        <script>
            (() => {
                'use strict';

                const parametrosFormulario = (formulario) => {
                    const parametros = new URLSearchParams(new FormData(formulario));

                    Array.from(parametros.keys()).forEach((clave) => {
                        if (parametros.get(clave) === '') {
                            parametros.delete(clave);
                        }
                    });

                    return parametros;
                };

                const urlConFiltros = (formulario, urlSolicitada = '') => {
                    const destino = new URL(urlSolicitada || formulario.action, window.location.origin);
                    const filtros = parametrosFormulario(formulario);
                    const ordenSolicitado = destino.searchParams.has('sort');

                    filtros.forEach((valor, clave) => {
                        const reservado = clave === 'sort' || clave === 'direction' || clave === 'page';

                        if (!reservado || !ordenSolicitado) {
                            destino.searchParams.set(clave, valor);
                        }
                    });

                    if (urlSolicitada === '') {
                        destino.searchParams.delete('page');
                    }

                    return destino;
                };

                window.crearListadoAjax = (configuracion) => {
                    const formulario = document.querySelector(configuracion.formulario);
                    const contenedor = document.querySelector(configuracion.contenedor);
                    const selectores = configuracion.selectores || ['thead', 'tbody', '[data-paginacion]'];
                    let secuencia = 0;
                    let temporizador = null;
                    let controlador = null;
                    let estado = null;

                    if (formulario !== null && contenedor !== null) {
                        estado = document.createElement('div');
                        estado.className = 'small text-danger mt-1';
                        estado.setAttribute('role', 'status');
                        estado.setAttribute('aria-live', 'polite');
                        contenedor.insertAdjacentElement('afterend', estado);
                    }

                    const copiarFragmento = (documento) => {
                        selectores.forEach((selector) => {
                            const origen = documento.querySelector(selector);
                            const destino = contenedor?.querySelector(selector);

                            if (origen !== null && destino !== null) {
                                destino.innerHTML = origen.innerHTML;
                                Array.from(origen.attributes).forEach((atributo) => {
                                    destino.setAttribute(atributo.name, atributo.value);
                                });
                            }
                        });
                    };

                    const sincronizarOrden = (url) => {
                        ['sort', 'direction'].forEach((nombre) => {
                            const campo = formulario?.querySelector(`[name="${nombre}"]`);

                            if (campo !== null && url.searchParams.has(nombre)) {
                                campo.value = url.searchParams.get(nombre) || '';
                            }
                        });
                    };

                    const actualizar = async (urlSolicitada = '', actualizarDireccion = true) => {
                        const secuenciaActual = ++secuencia;
                        const url = urlConFiltros(formulario, urlSolicitada);
                        let correcto = false;

                        if (controlador !== null) {
                            controlador.abort();
                        }
                        controlador = new AbortController();
                        contenedor?.setAttribute('aria-busy', 'true');
                        contenedor?.classList.add('opacity-50');
                        estado.textContent = '';

                        try {
                            const respuesta = await fetch(url.toString(), {
                                headers: {
                                    'Accept': 'text/html',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                signal: controlador.signal,
                            });
                            const html = await respuesta.text();

                            if (!respuesta.ok) {
                                throw new Error(`No se pudo actualizar el listado (${respuesta.status}).`);
                            }

                            if (secuenciaActual === secuencia) {
                                const documento = new DOMParser().parseFromString(html, 'text/html');
                                copiarFragmento(documento);
                                sincronizarOrden(url);

                                if (actualizarDireccion) {
                                    window.history.replaceState({}, '', url.toString());
                                }

                                if (typeof configuracion.despuesActualizar === 'function') {
                                    configuracion.despuesActualizar(documento, url);
                                }
                                correcto = true;
                            }
                        } catch (error) {
                            if (error.name !== 'AbortError') {
                                estado.textContent = 'No fue posible actualizar el listado. Intente nuevamente.';
                                console.error(error);
                            }
                        } finally {
                            if (secuenciaActual === secuencia) {
                                contenedor?.removeAttribute('aria-busy');
                                contenedor?.classList.remove('opacity-50');
                            }
                        }

                        return correcto;
                    };

                    const programar = () => {
                        window.clearTimeout(temporizador);
                        temporizador = window.setTimeout(() => actualizar(), configuracion.demora || 300);
                    };

                    if (formulario !== null && contenedor !== null) {
                        contenedor.addEventListener('click', (evento) => {
                            const enlace = evento.target.closest('.js-tabla-orden, [data-paginacion] a');

                            if (enlace !== null) {
                                evento.preventDefault();
                                actualizar(enlace.href);
                            }
                        });
                        formulario.addEventListener('submit', (evento) => {
                            evento.preventDefault();
                            actualizar();
                        });
                        formulario.querySelectorAll(configuracion.filtrosInmediatos || 'select, input[type="date"]').forEach((campo) => {
                            campo.addEventListener('change', () => actualizar());
                        });
                        formulario.querySelectorAll(configuracion.filtrosConDemora || 'input[type="search"], input[type="text"]').forEach((campo) => {
                            campo.addEventListener('input', programar);
                        });

                        if (configuracion.limpiar) {
                            document.querySelector(configuracion.limpiar)?.addEventListener('click', (evento) => {
                                evento.preventDefault();
                                window.clearTimeout(temporizador);

                                if (typeof configuracion.antesLimpiar === 'function') {
                                    configuracion.antesLimpiar(formulario);
                                } else {
                                    formulario.querySelectorAll('input:not([type="hidden"]), select').forEach((campo) => {
                                        campo.value = '';
                                    });
                                }
                                formulario.querySelectorAll('input[type="hidden"][name="sort"], input[type="hidden"][name="direction"]').forEach((campo) => {
                                    campo.value = '';
                                });
                                actualizar(formulario.action);
                            });
                        }
                    }

                    return { actualizar };
                };
            })();
        </script>
    @endpush
@endonce
