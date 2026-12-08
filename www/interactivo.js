document.addEventListener('DOMContentLoaded', () => {
    const nombreInput = document.getElementById('nombre');
    const correoInput = document.getElementById('correo');
    const claveInput = document.getElementById('clave');
    const confirmarClaveInput = document.getElementById('confirmar_clave');
    const telefonoInput = document.getElementById('telefono');
    const fechaInput = document.getElementById('fecha_nacimiento');

    function aplicarValidacion(input, esValido, mensajeError) {
        let errorSpan = input.nextElementSibling;
        if (!errorSpan || !errorSpan.classList.contains('error-msg')) {
            errorSpan = document.createElement('small');
            errorSpan.className = 'error-msg';
            errorSpan.style.fontSize = '0.78rem';
            errorSpan.style.display = 'block';
            errorSpan.style.marginTop = '4px';
            errorSpan.style.fontWeight = 'bold';
            input.parentNode.appendChild(errorSpan);
        }

        const valor = input.value.trim();
        if (valor === '') {
            input.classList.remove('campo-valido', 'campo-invalido');
            errorSpan.textContent = '';
            return;
        }

        if (esValido) {
            input.classList.add('campo-valido');
            input.classList.remove('campo-invalido');
            errorSpan.textContent = '';
        } else {
            input.classList.add('campo-invalido');
            input.classList.remove('campo-valido');
            errorSpan.textContent = mensajeError;
            errorSpan.style.color = '#e74c3c';
        }
    }

    if (correoInput) {
        const validarCorreo = () => {
            const regexCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            aplicarValidacion(correoInput, regexCorreo.test(correoInput.value.trim()), 'Ingresa un formato de correo válido (ej. usuario@dominio.com)');
        };
        correoInput.addEventListener('input', validarCorreo);
        correoInput.addEventListener('keyup', validarCorreo);
    }

    if (claveInput) {
        const validarClave = () => {
            aplicarValidacion(claveInput, claveInput.value.length >= 6, 'La contraseña debe tener al menos 6 caracteres');
            if (confirmarClaveInput && confirmarClaveInput.value.length > 0) validarConfirmacion();
        };
        claveInput.addEventListener('input', validarClave);
        claveInput.addEventListener('keyup', validarClave);
    }

    const validarConfirmacion = () => {
        if (!confirmarClaveInput) return;
        const coinciden = confirmarClaveInput.value === claveInput.value && confirmarClaveInput.value.length >= 6;
        aplicarValidacion(confirmarClaveInput, coinciden, 'Las contraseñas no coinciden');
    };

    if (confirmarClaveInput) {
        confirmarClaveInput.addEventListener('input', validarConfirmacion);
        confirmarClaveInput.addEventListener('keyup', validarConfirmacion);
    }

    if (nombreInput) {
        nombreInput.addEventListener('input', () => {
            aplicarValidacion(nombreInput, nombreInput.value.trim().length >= 3, 'Escribe tu nombre completo (mínimo 3 letras)');
        });
    }

    if (telefonoInput) {
        telefonoInput.addEventListener('input', () => {
            const regexTel = /^[0-9]{10}$/;
            aplicarValidacion(telefonoInput, regexTel.test(telefonoInput.value.trim()), 'El teléfono debe ser de exactamente 10 números');
        });
    }

    if (fechaInput) {
        fechaInput.addEventListener('change', () => {
            aplicarValidacion(fechaInput, fechaInput.checkValidity(), 'Debes ser mayor de 18 años para registrarte');
        });
    }
});

/* ==========================================================================
   LÍNEA DEL TIEMPO INTERACTIVA (DÉCADA ARRIBA + DESCRIPCIÓN DE FOTO ABAJO)
   ========================================================================== */
const datosDecadas = {};

if (typeof decadasDesdeBD !== 'undefined' && Array.isArray(decadasDesdeBD)) {
    decadasDesdeBD.forEach(item => {
        const clave = String(item.anio).trim();
        datosDecadas[clave] = {
            titulo: item.titulo,
            badge: `Década de ${clave}`,
            descripcion: item.descripcion || ''
        };
    });
}

const botonesDecada = document.querySelectorAll('.btn-decada');
const tituloEl = document.getElementById('timeline-titulo');
const badgeEl = document.getElementById('timeline-badge');
const descDecadaEl = document.getElementById('timeline-descripcion');
const descMediaEl = document.getElementById('media-descripcion');
const visorMultimediaEl = document.getElementById('visor-multimedia');
const dotsCarruselEl = document.getElementById('dots-carrusel');
const btnPrevSlide = document.getElementById('btn-prev-slide');
const btnNextSlide = document.getElementById('btn-next-slide');

let slidesActuales = [];
let indiceSlide = 0;
let decadaActiva = "";

if (botonesDecada.length > 0 && visorMultimediaEl) {

    function renderizarSlide(direccion = 'siguiente') {
        visorMultimediaEl.innerHTML = '';
        if (dotsCarruselEl) dotsCarruselEl.innerHTML = '';

        const infoDecada = datosDecadas[decadaActiva] || { descripcion: '' };
        // Mantiene arriba la descripción general de la década
        if (descDecadaEl) {
            descDecadaEl.textContent = infoDecada.descripcion;
        }

        if (slidesActuales.length === 0) {
            const avisoVacio = document.createElement('p');
            avisoVacio.textContent = 'Aún no hay fotos o videos registrados para esta década.';
            avisoVacio.style.color = '#ffffff';
            avisoVacio.style.fontWeight = 'bold';
            avisoVacio.style.padding = '20px';
            avisoVacio.style.textAlign = 'center';
            visorMultimediaEl.appendChild(avisoVacio);

            if (descMediaEl) {
                descMediaEl.textContent = '';
            }

            if (btnPrevSlide && btnNextSlide) {
                btnPrevSlide.disabled = true;
                btnNextSlide.disabled = true;
            }
            return;
        }

        const item = slidesActuales[indiceSlide];
        const claseAnim = direccion === 'anterior' ? 'anim-anterior' : 'anim-siguiente';

        // Muestra abajo la descripción individual de la foto o video actual
        if (descMediaEl) {
            descMediaEl.textContent = (item.descripcion && item.descripcion.trim() !== '')
                ? item.descripcion
                : '';
        }

        if (item.tipo === 'imagen') {
            const imgTag = document.createElement('img');
            imgTag.src = item.src;
            imgTag.alt = item.descripcion || tituloEl.textContent;
            imgTag.className = claseAnim;
            imgTag.onerror = () => { imgTag.src = 'img/fondo-museo.png'; };
            visorMultimediaEl.appendChild(imgTag);
        } else if (item.tipo === 'video') {
            if (item.src.includes('youtube.com') || item.src.includes('youtu.be')) {
                const iframeTag = document.createElement('iframe');
                iframeTag.src = item.src;
                iframeTag.className = claseAnim;
                iframeTag.setAttribute('allowfullscreen', '');
                iframeTag.style.border = 'none';
                visorMultimediaEl.appendChild(iframeTag);
            } else {
                const videoTag = document.createElement('video');
                videoTag.src = item.src;
                videoTag.className = claseAnim;
                videoTag.controls = true;
                videoTag.preload = 'metadata';
                visorMultimediaEl.appendChild(videoTag);
            }
        }

        const contador = document.createElement('span');
        contador.className = 'contador-slide';
        contador.textContent = `${indiceSlide + 1} / ${slidesActuales.length}`;
        visorMultimediaEl.appendChild(contador);

        if (dotsCarruselEl && slidesActuales.length > 1) {
            slidesActuales.forEach((_, idx) => {
                const dot = document.createElement('span');
                dot.className = 'dot-item' + (idx === indiceSlide ? ' active' : '');
                dot.addEventListener('click', () => {
                    const dir = idx < indiceSlide ? 'anterior' : 'siguiente';
                    indiceSlide = idx;
                    renderizarSlide(dir);
                });
                dotsCarruselEl.appendChild(dot);
            });
        }

        if (btnPrevSlide && btnNextSlide) {
            const hayVarios = slidesActuales.length > 1;
            btnPrevSlide.disabled = !hayVarios;
            btnNextSlide.disabled = !hayVarios;
        }
    }

    function cargarDecada(decada) {
        const info = datosDecadas[decada];
        if (!info) return;

        decadaActiva = decada;
        tituloEl.textContent = info.titulo;
        badgeEl.textContent = info.badge;
        if (descDecadaEl) {
            descDecadaEl.textContent = info.descripcion;
        }

        slidesActuales = [];
        if (typeof multimediaExtraBD !== 'undefined' && Array.isArray(multimediaExtraBD)) {
            multimediaExtraBD
                .filter(item => String(item.decada).trim() === String(decada).trim())
                .forEach(item => {
                    slidesActuales.push({
                        tipo: item.tipo,
                        src: item.ruta_archivo,
                        descripcion: item.descripcion || ''
                    });
                });
        }

        indiceSlide = 0;
        renderizarSlide('siguiente');
    }

    if (btnPrevSlide) {
        btnPrevSlide.addEventListener('click', () => {
            if (slidesActuales.length <= 1) return;
            indiceSlide = (indiceSlide - 1 + slidesActuales.length) % slidesActuales.length;
            renderizarSlide('anterior');
        });
    }

    if (btnNextSlide) {
        btnNextSlide.addEventListener('click', () => {
            if (slidesActuales.length <= 1) return;
            indiceSlide = (indiceSlide + 1) % slidesActuales.length;
            renderizarSlide('siguiente');
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft' && btnPrevSlide) btnPrevSlide.click();
        if (e.key === 'ArrowRight' && btnNextSlide) btnNextSlide.click();
    });

    const primeraDecada = botonesDecada[0].getAttribute('data-decada');
    cargarDecada(primeraDecada);

    botonesDecada.forEach(boton => {
        boton.addEventListener('click', () => {
            botonesDecada.forEach(b => b.classList.remove('active'));
            boton.classList.add('active');
            cargarDecada(boton.getAttribute('data-decada'));
        });
    });
}

// Ocultar / Mostrar contenido al hacer Clic
const btnDesafio = document.getElementById('btn-ver-desafio');
const cajaDesafio = document.getElementById('caja-desafio');

if (btnDesafio && cajaDesafio) {
    btnDesafio.addEventListener('click', () => {
        if (cajaDesafio.style.display === 'none') {
            cajaDesafio.style.display = 'block';
            btnDesafio.textContent = 'Ocultar Desafío';
        } else {
            cajaDesafio.style.display = 'none';
            btnDesafio.textContent = 'Ver Desafío de esta Década';
        }
    });
}

/* ==========================================
   MÓDULO DE DESAFÍOS & ESCAPE ROOM
   ========================================== */
document.addEventListener('DOMContentLoaded', () => {
    const inputDesafio = document.getElementById('codigo-desafio');
    const feedbackCodigo = document.getElementById('feedback-codigo');
    const btnValidarDesafio = document.getElementById('btn-validar-desafio');
    const listaRetos = document.getElementById('lista-retos');
    const codigoSecreto = "ITQ1970";

    if (inputDesafio && btnValidarDesafio) {
        inputDesafio.addEventListener('keyup', () => {
            const valorIngresado = inputDesafio.value.trim();

            if (valorIngresado === "") {
                inputDesafio.classList.remove('campo-valido', 'campo-invalido');
                feedbackCodigo.textContent = "";
                return;
            }

            if (codigoSecreto.startsWith(valorIngresado.toUpperCase())) {
                inputDesafio.classList.add('campo-valido');
                inputDesafio.classList.remove('campo-invalido');
                feedbackCodigo.textContent = "¡Vas por buen camino! Sigue escribiendo...";
                feedbackCodigo.style.color = "#28a745";
            } else {
                inputDesafio.classList.add('campo-invalido');
                inputDesafio.classList.remove('campo-valido');
                feedbackCodigo.textContent = "Código incorrecto para esta década.";
                feedbackCodigo.style.color = "#dc3545";
            }
        });

        btnValidarDesafio.addEventListener('click', () => {
            const valorIngresado = inputDesafio.value.trim().toUpperCase();

            if (valorIngresado === codigoSecreto) {
                alert("¡Felicidades! Has superado el desafío de la década.");
                
                inputDesafio.classList.remove('campo-invalido');
                inputDesafio.classList.add('campo-valido');
                feedbackCodigo.textContent = "¡Desafío completado con éxito!";
                feedbackCodigo.style.color = "#28a745";

                if (listaRetos.querySelector('li').textContent.includes('Ningún desafío')) {
                    listaRetos.innerHTML = '';
                }

                const nuevoItem = document.createElement('li');
                nuevoItem.style.padding = '10px 14px';
                nuevoItem.style.marginBottom = '8px';
                nuevoItem.style.background = 'rgba(212, 237, 218, 0.6)';
                nuevoItem.style.border = '1px solid #28a745';
                nuevoItem.style.borderRadius = '6px';
                nuevoItem.style.color = '#0f5132';
                nuevoItem.style.fontWeight = 'bold';
                nuevoItem.style.fontSize = '0.9rem';
                
                const fechaActual = new Date().toLocaleTimeString();
                nuevoItem.textContent = `🏆 Desafío Década 1970 Superado (${fechaActual})`;
                
                listaRetos.appendChild(nuevoItem);
                inputDesafio.value = '';
            } else {
                alert("El código ingresado no es correcto. ¡Revisa las pistas del museo!");
                inputDesafio.classList.add('campo-invalido');
                feedbackCodigo.textContent = "Código erróneo. Inténtalo de nuevo.";
                feedbackCodigo.style.color = "#dc3545";
            }
        });
    }
});