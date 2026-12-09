// URL de la ficha del cliente. La genera Laravel (route('about') en layouts/admin), así que
// incluye la carpeta en la que esté instalada la app: / con artisan serve, /sir en WAMP y en
// api.naturaloptics.com.
const aboutUrl = window.SIR_ABOUT_URL || '/about';

$(document).on('click', '.seleccionar-cliente', function () {
    const params = new URLSearchParams({
        nombre: $(this).data('nombre'),
        empresa: $(this).data('empresa'),
        axapta: $(this).data('axapta'),
        weblogin: $(this).data('weblogin'),
    });

    window.location.href = `${aboutUrl}?${params}`; // redirige a /about con parámetros
});
