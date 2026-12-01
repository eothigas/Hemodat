/**
 * toast.js - Sistema de notificação não-bloqueante.
 * Uso: showToast('mensagem', 'success' | 'error' | 'info')
 */

(function () {
    // Injeta CSS base caso toast.css não esteja no head
    function ensureContainer() {
        let container = document.getElementById('hd-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'hd-toast-container';
            document.body.appendChild(container);
        }
        return container;
    }

    window.showToast = function (message, type = 'info', duration = 3500) {
        const container = ensureContainer();

        const toast = document.createElement('div');
        toast.className = `hd-toast hd-toast-${type}`;

        const icon = { success: '✓', error: '✕', info: 'ℹ' }[type] || 'ℹ';
        const ic = document.createElement('span'); ic.className = 'hd-toast-icon'; ic.textContent = icon;
        const msg = document.createElement('span'); msg.className = 'hd-toast-msg'; msg.textContent = message ?? '';
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.append(ic, msg);

        container.appendChild(toast);

        // Força reflow antes de adicionar classe de animação
        void toast.offsetWidth;
        toast.classList.add('hd-toast-show');

        setTimeout(() => {
            toast.classList.remove('hd-toast-show');
            toast.addEventListener('transitionend', () => toast.remove(), { once: true });
        }, duration);
    };
})();
