/*
 * Modo día / modo noche. Se carga en el <head>, antes que los estilos, para que la página ya se pinte
 * en el modo elegido. El día es el aspecto sin más; la noche pone data-bs-theme="dark" en <html>
 * (Bootstrap 5.3 + css/oscuro.css). La elección se recuerda en este navegador.
 */
(function () {
    'use strict';

    var CLAVE = 'sir-tema';
    var raiz = document.documentElement;
    var noche = leer();

    // Con el almacenamiento bloqueado por el navegador, el cambio dura lo que dura la página
    function leer() {
        try {
            return localStorage.getItem(CLAVE) === 'noche';
        } catch (e) {
            return false;
        }
    }

    function guardar() {
        try {
            localStorage.setItem(CLAVE, noche ? 'noche' : 'dia');
        } catch (e) { /* sin almacenamiento no se recuerda */ }
    }

    function pintar(oscuro) {
        if (oscuro) {
            raiz.setAttribute('data-bs-theme', 'dark');
        } else {
            raiz.removeAttribute('data-bs-theme');
        }
        document.dispatchEvent(new CustomEvent('sir:tema')); // lo escuchan las gráficas
    }

    // El botón dice lo que hará al pulsarlo
    function rotular() {
        var boton = document.getElementById('botonTema');
        if (boton) {
            var texto = noche ? boton.dataset.textoDia : boton.dataset.textoNoche;
            boton.title = texto;
            boton.setAttribute('aria-label', texto);
        }
    }

    pintar(noche);
    document.addEventListener('DOMContentLoaded', rotular);

    document.addEventListener('click', function (e) {
        if (e.target.closest('#botonTema')) {
            noche = !noche;
            guardar();
            pintar(noche);
            rotular();
        }
    });

    // Al volver con "Atrás" el navegador puede recuperar la página tal como estaba, con el modo anterior
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            noche = leer();
            pintar(noche);
            rotular();
        }
    });

    // En papel, siempre los colores de día
    window.addEventListener('beforeprint', function () { pintar(false); });
    window.addEventListener('afterprint', function () { pintar(noche); });
})();
