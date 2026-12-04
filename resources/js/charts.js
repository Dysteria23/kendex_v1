import Chart from 'chart.js/auto';

// Dibuja cada <div data-chart="..."> que aparezca en la página, también tras las
// actualizaciones de Livewire. No depende de Alpine ni del orden de carga de scripts.
function mount(el) {
    if (el.__kxChart) return;
    const canvas = el.querySelector('canvas');
    if (!canvas) return;
    try {
        el.__kxChart = new Chart(canvas, JSON.parse(el.dataset.chart));
    } catch (e) {
        console.error('Kendex: no se pudo dibujar el gráfico', e);
    }
}

function scan() {
    Object.values(Chart.instances).forEach((c) => {
        if (!document.body.contains(c.canvas)) c.destroy();
    });
    document.querySelectorAll('[data-chart]').forEach(mount);
}

let queued = false;
function schedule() {
    if (queued) return;
    queued = true;
    requestAnimationFrame(() => { queued = false; scan(); });
}

function start() {
    scan();
    new MutationObserver(schedule).observe(document.body, { childList: true, subtree: true });
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
else start();
document.addEventListener('livewire:navigated', schedule);
