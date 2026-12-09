/* ============================================
   app.js - Módulo común de la aplicación
   ¿qué maneja? sesión, navegación sidebar, validaciones
   ============================================ */

// ============================================
// VERIFICACIÓN DE SESIÓN (JWT)
// ============================================
function verificarSesion() {
  const token = localStorage.getItem('teatro_token');
  
  if (!token) {
    window.location.href = 'login.html';
    return false;
  }//if

  try {
    const payload = JSON.parse(atob(token.split('.')[1]));
    if (payload.exp && Date.now() / 1000 > payload.exp) {
      localStorage.clear();
      alert('⏰ Tu sesión expiró. Inicia sesión de nuevo.');
      window.location.href = 'login.html';
      return false;
    }//if
  } catch (e) {
    localStorage.clear();
    window.location.href = 'login.html';
    return false;
  }//catch
  return true;
}

// ============================================
// SALUDO DINÁMICO Y RELOJ (jQuery)
// ============================================
function iniciarSaludoYReloj() {
  function actualizar() {
    const user = JSON.parse(localStorage.getItem('teatro_user') || '{}');
    const nombre = user.nombre || 'Usuario';
    const ahora = new Date();
    const hora = ahora.getHours();
    let saludo = 'Buenas noches';
    if (hora >= 6 && hora < 12) saludo = 'Buenos días';
    else if (hora >= 12 && hora < 19) saludo = 'Buenas tardes';
    
    $('#saludo-dinamico').text(`${saludo}, ${nombre}`);
    const hh = ahora.getHours().toString().padStart(2, '0');
    const mm = ahora.getMinutes().toString().padStart(2, '0');
    const fecha = ahora.toLocaleDateString('es-MX', { weekday: 'long', day: 'numeric', month: 'long' });
    $('#reloj-dinamico').html(`${hh}:${mm} <br> ${fecha}`);
  }
  actualizar();
  setInterval(actualizar, 60000);
}

// ============================================
// 3. CERRAR SESIÓN (jQuery)
// ============================================
function iniciarLogout() {
  $('#btn-logout-link').on('click', function(e) {
    e.preventDefault();
    if (confirm('¿Cerrar sesión?')) {
      localStorage.removeItem('teatro_token');
      localStorage.removeItem('teatro_user');
      window.location.href = 'login.html';
    }
  });
}

// ============================================
// 4. NAVEGACIÓN DEL SIDEBAR (jQuery)
// ============================================
function iniciarSidebar() {
  $('.panel-nav a').on('click', function(e) {
    const href = $(this).attr('href');
    
    // Si es un placeholder o vacío, mostrar mensaje
    if (href === '#' || href === 'javascript:void(0)') {
      e.preventDefault();
      const modulo = $(this).text().trim();
      mostrarModalDesarrollo(modulo);
      return;
    }
    
    // Marcar el enlace activo
    $('.panel-nav a').removeClass('active');
    $(this).addClass('active');
  });
}

// ============================================
// "MÓDULO EN DESARROLLO"
// ============================================
function mostrarModalDesarrollo(modulo) {
  const html = `
    <div class="modal-backdrop open" style="display:flex;">
      <div class="modal" style="max-width:420px; text-align:center;">
        <h3>🚧 ${modulo}</h3>
        <p style="margin:1rem 0; color:var(--ink-soft);">
          Este módulo está disponible en la <strong>API REST</strong> y en la 
          <strong>base de datos</strong>, pero su interfaz gráfica está 
          en desarrollo para la próxima iteración.
        </p>
        <p style="font-size:.8rem; color:var(--cream-dim);">
          Datos accesibles vía: <code>api/${modulo.toLowerCase().replace(/[^a-z]/g,'')}s.php</code>
        </p>
        <div class="modal-actions" style="justify-content:center;">
          <button type="button" class="btn btn-primary" onclick="$(this).closest('.modal-backdrop').removeClass('open')">Entendido</button>
        </div>
      </div>
    </div>`;
  $('body').append(html);
}

// ============================================
// VALIDACIONES DE DATOS (JS del lado cliente)
// ============================================
const Validaciones = {
  //titulo de obra de mínimo 3 caracteres, máximo 150
  titulo(valor) {
    if (!valor || valor.trim().length < 3) return 'El título debe tener al menos 3 caracteres.';
    if (valor.length > 150) return 'El título no puede exceder 150 caracteres.';
    return null;
  },
  
  //minimo 2 caracteres, solo letras y espacios
  autor(valor) {
    if (!valor || valor.trim().length < 2) return 'El autor es obligatorio (mín. 2 caracteres).';
    if (!/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/.test(valor)) return 'El autor solo puede contener letras.';
    return null;
  },
  
  // email en formato válido
  email(valor) {
    if (!valor) return 'El email es obligatorio.';
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!re.test(valor)) return 'Formato de email inválido.';
    return null;
  },
  
  // telefono de 10 dígitos
  telefono(valor) {
    if (!valor) return null; // opcional
    if (!/^\d{10}$/.test(valor)) return 'El teléfono debe tener 10 dígitos.';
    return null;
  },
  
  // año entre 2000 y 2100
  anio(valor) {
    if (!valor) return 'El año es obligatorio.';
    if (!/^\d{4}$/.test(valor)) return 'El año debe tener 4 dígitos.';
    const n = parseInt(valor);
    if (n < 2000 || n > 2100) return 'El año debe estar entre 2000 y 2100.';
    return null;
  },
  
  // numero de actos 1-10
  numeroActos(valor) {
    const n = parseInt(valor);
    if (isNaN(n) || n < 1 || n > 10) return 'Número de actos inválido (1-10).';
    return null;
  },
  
  // precio mayor que 0
  precio(valor) {
    const n = parseFloat(valor);
    if (isNaN(n) || n <= 0) return 'El precio debe ser mayor a 0.';
    return null;
  },
  
  // cp es de 5 digitos
  codigoPostal(valor) {
    if (!valor) return null; // opcional
    if (!/^\d{5}$/.test(valor)) return 'El código postal debe tener 5 dígitos.';
    return null;
  },
  
  // Validar formulario completo de que recorre todos los campos con data-validar
  validarFormulario($form) {
    const errores = [];
    $form.find('[data-validar]').each(function() {
      const tipo = $(this).data('validar');
      const valor = $(this).val();
      if (Validaciones[tipo]) {
        const err = Validaciones[tipo](valor);
        if (err) errores.push(err);
      }//if
    });
    return errores;
  }//validarFormulario
};

// ============================================
// INICIALIZADOR (jQuery ready)
// ============================================
$(document).ready(function() {
  if (verificarSesion()) {
    iniciarSaludoYReloj();
    iniciarLogout();
    iniciarSidebar();
  }
});