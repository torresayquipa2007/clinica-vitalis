// Abrir modal de reserva de cita
function abrirModalReserva(id_especialidad, nombre_especialidad, fecha_cita, precio) {
    document.getElementById('campo_id_especialidad').value = id_especialidad;
    document.getElementById('campo_fecha_cita').value = fecha_cita;
    document.getElementById('campo_precio_cita').value = precio;
    
    document.getElementById('info_especialidad_modal').innerHTML = `
        <div class="info_especialidad_box">
            <p><strong>Especialidad:</strong> ${nombre_especialidad}</p>
            <p><strong>Fecha:</strong> ${fecha_cita}</p>
            <p><strong>Precio:</strong> $${precio} USD</p>
        </div>
    `;
    
    document.getElementById('modal_reserva').style.display = 'flex';
}

// Cerrar modal de reserva
function cerrarModalReserva() {
    document.getElementById('modal_reserva').style.display = 'none';
}

// Abrir modal de login
function abrirModalLogin() {
    document.getElementById('modal_login').style.display = 'flex';
}

// Cerrar modal de login
function cerrarModalLogin() {
    document.getElementById('modal_login').style.display = 'none';
}

// Cerrar modales al hacer clic fuera
window.onclick = function(event) {
    if (event.target.classList.contains('ventana_modal')) {
        event.target.style.display = 'none';
    }
}

// Validar formulario de reserva
document.addEventListener('DOMContentLoaded', function() {
    const formReserva = document.getElementById('formulario_reserva');
    if (formReserva) {
        formReserva.addEventListener('submit', function(e) {
            const dni = document.getElementById('campo_dni').value;
            const nombre = document.getElementById('campo_nombre').value;
            const telefono = document.getElementById('campo_telefono').value;
            
            if (dni.length < 6) {
                e.preventDefault();
                alert('El DNI debe tener al menos 6 dígitos');
                return false;
            }
            
            if (nombre.length < 3) {
                e.preventDefault();
                alert('Ingrese el nombre completo');
                return false;
            }
            
            if (telefono.length < 6) {
                e.preventDefault();
                alert('Ingrese un teléfono válido');
                return false;
            }
        });
    }
});