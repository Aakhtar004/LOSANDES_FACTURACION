/**
 * Console Logger - Sistema de depuración para el navegador
 * Intercepta errores, peticiones fetch y envíos de formularios
 */

// Cargar datos Laravel desde el script JSON
function loadLaravelData() {
    const dataElement = document.getElementById('laravel-data');
    if (dataElement) {
        try {
            return JSON.parse(dataElement.textContent);
        } catch (e) {
            console.error('Error al parsear datos de Laravel:', e);
            return null;
        }
    }
    return null;
}

// Interceptar todos los errores de JavaScript
window.addEventListener('error', function(event) {
    console.error('❌ Error Global:', {
        mensaje: event.message,
        archivo: event.filename,
        linea: event.lineno,
        columna: event.colno,
        error: event.error
    });
});

// Interceptar promesas rechazadas
window.addEventListener('unhandledrejection', function(event) {
    console.error('❌ Promise Rechazada:', event.reason);
});

// Interceptar todas las peticiones AJAX/Fetch
const originalFetch = window.fetch;
window.fetch = function(...args) {
    console.log('🌐 Fetch Request:', args[0], args[1]);
    return originalFetch.apply(this, args)
        .then(response => {
            console.log('✅ Fetch Response:', response.status, response.statusText, args[0]);
            return response;
        })
        .catch(error => {
            console.error('❌ Fetch Error:', error, args[0]);
            throw error;
        });
};

// Log de formularios y datos de Laravel
document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ DOM Cargado');
    
    // Cargar datos de Laravel
    const laravelData = loadLaravelData();
    
    // Interceptar todos los envíos de formularios
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            console.log('📝 Formulario Enviado:', {
                action: this.action,
                method: this.method,
                datos: new FormData(this)
            });
            
            // Mostrar todos los campos del formulario
            const formData = new FormData(this);
            console.table(Array.from(formData.entries()));
        });
    });

    // Log de datos Laravel (si existen)
    if (laravelData) {
        // Log de errores de validación Laravel
        if (laravelData.errors && laravelData.errors.length > 0) {
            console.error('❌ Errores de Validación Laravel:', laravelData.errors);
        }

        // Log de sesión flash messages
        if (laravelData.successMessage) {
            console.log('✅ Success:', laravelData.successMessage);
        }
        if (laravelData.errorMessage) {
            console.error('❌ Error:', laravelData.errorMessage);
        }

        console.log('📊 Usuario Autenticado:', laravelData.authUser);
        
        // Exponer globalmente para uso en otros scripts si es necesario
        window.laravelData = laravelData;
    }
});
