(() => {
    'use strict';
    const canvas = document.getElementById('revenue-chart');
    const origen = document.getElementById('inicio-datos-grafico');
    if (canvas && origen) {
        try {
            const dias = JSON.parse(origen.textContent);
            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: dias.map((dia) => dia.etiqueta),
                    datasets: [{
                        label: 'Ventas', data: dias.map((dia) => dia.ventas),
                        borderColor: '#0d6efd', backgroundColor: globalThis.lteChartTheme.areaFill('#0d6efd'),
                        pointBackgroundColor: '#0d6efd', fill: true, tension: 0.4
                    }]
                },
                options: {
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        } catch (error) {
            const aviso = document.createElement('p');
            aviso.className = 'text-danger';
            aviso.setAttribute('role', 'status');
            aviso.textContent = 'No se pudo mostrar el gráfico. Podés consultar las cantidades por día.';
            canvas.parentElement.replaceWith(aviso);
            console.error('No se pudo mostrar el gráfico de Inicio.', error);
        }
    }
    const ajustar = () => {
        const contenido = document.querySelector('body > .app-content');
        const altura = Math.ceil(contenido.getBoundingClientRect().bottom + window.scrollY + 24);
        window.parent.postMessage({ tipo: 'inicio-altura', altura }, window.location.origin);
    };
    new ResizeObserver(ajustar).observe(document.body);
    window.addEventListener('load', ajustar);
    document.fonts.ready.then(ajustar);
    ajustar();
})();
