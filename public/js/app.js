// Origami Projects - JavaScript Helpers

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info') {
    const toastEl = $('#appToast');
    const toastBody = $('#toastBody');
    const toastTitle = $('#toastTitle');

    const icons = {
        success: 'bi-check-circle-fill text-success',
        error: 'bi-exclamation-triangle-fill text-danger',
        info: 'bi-info-circle-fill text-info',
        warning: 'bi-exclamation-circle-fill text-warning'
    };

    toastTitle.html(`<i class="${icons[type] || icons.info} me-2"></i>${type.charAt(0).toUpperCase() + type.slice(1)}`);
    toastBody.text(message);

    const toast = new bootstrap.Toast(toastEl);
    toast.show();
}

// Logout handler
$(document).on('click', '#logoutButton', function(e) {
    e.preventDefault();
    if (confirm('¿Desea cerrar la sesión?')) {
        $('#globalLoader').removeClass('d-none');
        $.ajax({
            url: '/api/login?logout=true',
            method: 'GET',
            success: function() {
                window.location.href = '/views/login.php';
            },
            error: function() {
                window.location.href = '/views/login.php';
            }
        });
    }
});