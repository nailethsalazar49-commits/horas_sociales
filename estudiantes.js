document.addEventListener("DOMContentLoaded", function () {
    // Detectar clic en los botones de cerrar sesión
    const logoutButtons = document.querySelectorAll('.logout, .logout-link');

    logoutButtons.forEach(button => {
        button.addEventListener('click', function (event) {
            event.preventDefault(); // Prevenir el comportamiento normal del enlace

            // Solo redirigir al login o página principal
            window.location.href ="pagina_principal.html";
        });
    });
});
