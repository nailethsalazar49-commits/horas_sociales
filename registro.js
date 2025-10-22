document.addEventListener('DOMContentLoaded', function() {
    const registroForm = document.getElementById('registroForm');
    const password = document.getElementById('Password');
    const confirmarPassword = document.getElementById('confirmar_contraseña');
    const tipoUsuario = document.getElementById('tipo_usuario');
    const telefono = document.getElementById('Contact_num');
    const email = document.getElementById('email');
    const imagenInput = document.getElementById('imagen');
    const terminosCheckbox = document.getElementById('terminos');

    // Mostrar nombre del archivo seleccionado
    if (imagenInput) {
        imagenInput.addEventListener('change', function() {
            const fileName = this.files[0] ? this.files[0].name : 'No se eligió ningún archivo';
            const fileNameSpan = document.querySelector('.file-name');
            if (fileNameSpan) {
                fileNameSpan.textContent = fileName;
            }
            
            // Validar tamaño del archivo (máx 2MB)
            if (this.files[0] && this.files[0].size > 2 * 1024 * 1024) {
                mostrarMensaje('advertencia', 'La imagen no debe superar los 2MB');
                this.value = '';
                if (fileNameSpan) {
                    fileNameSpan.textContent = 'No se eligió ningún archivo';
                }
            }
        });
    }

    // Validar solo números en teléfono
    if (telefono) {
        telefono.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    }

    // Validación del formulario
    registroForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Limpiar mensajes previos
        const mensajeAnterior = document.querySelector('.mensaje');
        if (mensajeAnterior) {
            mensajeAnterior.remove();
        }

        // Validar tipo de usuario
        if (!tipoUsuario.value) {
            mostrarMensaje('error', 'Por favor selecciona tu tipo de usuario');
            tipoUsuario.focus();
            return;
        }

        // Validar teléfono (10 dígitos)
        if (telefono.value.trim().length < 10) {
            mostrarMensaje('error', 'El teléfono debe tener al menos 10 dígitos');
            telefono.focus();
            return;
        }

        // Validar email
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email.value)) {
            mostrarMensaje('error', 'Por favor ingresa un correo electrónico válido');
            email.focus();
            return;
        }

        // Validar contraseña (mínimo 6 caracteres)
        if (password.value.length < 6) {
            mostrarMensaje('error', 'La contraseña debe tener al menos 6 caracteres');
            password.focus();
            return;
        }

        // Verificar que las contraseñas coincidan
        if (password.value !== confirmarPassword.value) {
            mostrarMensaje('error', 'Las contraseñas no coinciden');
            confirmarPassword.focus();
            return;
        }

        // Verificar términos y condiciones
        if (!terminosCheckbox.checked) {
            mostrarMensaje('error', 'Debes aceptar los términos y condiciones');
            terminosCheckbox.focus();
            return;
        }

        // Si todo está bien, enviar el formulario
        mostrarMensaje('exito', 'Registrando usuario, por favor espera...');
        
        // Deshabilitar el botón para evitar doble envío
        const btnSubmit = registroForm.querySelector('button[type="submit"]');
        btnSubmit.disabled = true;
        btnSubmit.textContent = 'Registrando...';
        
        // Enviar el formulario
        registroForm.submit();
    });

    // Función para mostrar mensajes
    function mostrarMensaje(tipo, texto) {
        const mensaje = document.createElement('div');
        mensaje.className = `mensaje ${tipo}`;
        mensaje.textContent = texto;
        
        registroForm.insertBefore(mensaje, registroForm.firstChild);
        
        // Scroll al mensaje
        mensaje.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        
        // Auto-ocultar después de 5 segundos (solo si es advertencia)
        if (tipo === 'advertencia') {
            setTimeout(() => {
                mensaje.style.opacity = '0';
                mensaje.style.transition = 'opacity 0.5s';
                setTimeout(() => mensaje.remove(), 500);
            }, 5000);
        }
    }

    // Animación de entrada en los inputs
    const inputs = document.querySelectorAll('input, select');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.01)';
            this.parentElement.style.transition = 'transform 0.2s';
        });

        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
        });
    });

    // Convertir email a minúsculas automáticamente
    if (email) {
        email.addEventListener('input', function() {
            this.value = this.value.toLowerCase();
        });
    }
});

// Log para desarrollo
console.log('%c📝 Formulario de Registro Cargado', 'color: #2563eb; font-size: 14px; font-weight: bold;');