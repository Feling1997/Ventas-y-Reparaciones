(() => {
    'use strict';
    const marco = document.getElementById('inicio-dashboard');
    window.addEventListener('message', (evento) => {
        if (marco && evento.source === marco.contentWindow && evento.origin === window.location.origin
            && evento.data?.tipo === 'inicio-altura' && Number.isFinite(evento.data.altura)) {
            marco.style.height = `${Math.max(320, Math.min(30000, evento.data.altura))}px`;
        }
    });
})();
