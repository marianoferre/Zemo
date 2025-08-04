document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('login-form');
    const passwordInput = document.getElementById('clave');
    const togglePassword = document.querySelector('.toggle-password');
    const loadingSpinner = document.querySelector('.loading');

    // Función para mostrar/ocultar la contraseña
    if (togglePassword) {
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '👁️' : '👁️‍🗨️';
        });
    }

    // Validación del formulario
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            const usuario = document.getElementById('usuario').value.trim();
            const clave = passwordInput.value.trim();
            let isValid = true;
            let errorMessage = '';

            // Validación básica
            if (usuario === '') {
                errorMessage = 'Por favor, ingrese su usuario';
                isValid = false;
            } else if (clave === '') {
                errorMessage = 'Por favor, ingrese su contraseña';
                isValid = false;
            }

            const errorDiv = document.querySelector('.error-message');
            if (!isValid) {
                errorDiv.textContent = errorMessage;
                errorDiv.classList.add('visible');
                return;
            }

            // Mostrar spinner de carga
            loadingSpinner.style.display = 'block';
            
            // Enviar el formulario si todo está correcto
            this.submit();
        });
    }

    // Animación de entrada del formulario
    const loginContainer = document.querySelector('.login-container');
    if (loginContainer) {
        loginContainer.style.opacity = '0';
        loginContainer.style.transform = 'translateY(-20px)';
        
        setTimeout(() => {
            loginContainer.style.transition = 'all 0.5s ease';
            loginContainer.style.opacity = '1';
            loginContainer.style.transform = 'translateY(0)';
        }, 100);
    }
}); 