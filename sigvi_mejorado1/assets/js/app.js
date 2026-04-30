/* ================================================
   SIGVI – Install D | app.js
   Modales propios (sin conflicto con Bootstrap JS)
   ================================================ */

/* ---- Sidebar toggle ---- */
function openSidebar() {
    document.getElementById('sidebar').classList.add('open');
    document.getElementById('sidebarOverlay').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
    document.body.style.overflow = '';
}

/* ---- Modal SIGVI (sistema propio, sin Bootstrap JS) ---- */
function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('open');
    document.body.style.overflow = '';
}

/* Clic en el overlay cierra el modal */
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('sigvi-modal-overlay')) {
        e.target.classList.remove('open');
        document.body.style.overflow = '';
    }
});

/* Escape cierra modales abiertos */
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.sigvi-modal-overlay.open')
            .forEach(m => { m.classList.remove('open'); });
        document.body.style.overflow = '';
    }
});

/* ---- Toast ---- */
function showToast(msg, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const icons = {
        success: 'bi-check-circle-fill',
        error:   'bi-x-circle-fill',
        warning: 'bi-exclamation-triangle-fill',
        info:    'bi-info-circle-fill'
    };
    const colors = {
        success: '#16a34a', error: '#dc2626',
        warning: '#d97706', info:  '#0284c7'
    };
    const t = document.createElement('div');
    t.className = `toast-msg ${type}`;
    t.innerHTML = `
        <i class="bi ${icons[type]||icons.success}"
           style="color:${colors[type]||colors.success};font-size:18px;flex-shrink:0"></i>
        <span style="flex:1">${msg}</span>
        <button onclick="this.parentElement.remove()"
            style="background:none;border:none;cursor:pointer;color:#94a3b8;font-size:18px;padding:0 0 0 8px;line-height:1">&times;</button>`;
    container.appendChild(t);
    setTimeout(() => { t.style.transition='opacity .4s'; t.style.opacity='0'; }, 3500);
    setTimeout(() => t.remove(), 3900);
}

/* ---- Búsqueda en tabla ---- */
function tableSearch(inputId, tableId) {
    const input = document.getElementById(inputId);
    if (!input) return;
    input.addEventListener('input', function() {
        const q = this.value.toLowerCase();
        document.querySelectorAll(`#${tableId} tbody tr`).forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}

/* ---- Confirm delete ---- */
function confirmDelete(url, name) {
    if (confirm(`¿Eliminar "${name}"? Esta acción no se puede deshacer.`))
        window.location.href = url;
}

/* ---- Init ---- */
document.addEventListener('DOMContentLoaded', function() {
    /* Auto-cerrar alertas después de 5s */
    document.querySelectorAll('.alert').forEach(a => {
        setTimeout(() => {
            a.style.transition = 'opacity .4s';
            a.style.opacity = '0';
            setTimeout(() => a.remove(), 400);
        }, 5000);
    });
});
