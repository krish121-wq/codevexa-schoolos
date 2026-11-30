import './bootstrap';

if (/^\/(admin|super-admin|portal)/.test(window.location.pathname)) {
    import('apexcharts').then((module) => {
        window.ApexCharts = module.default;
        window.dispatchEvent(new CustomEvent('apexcharts-ready'));
    });
}

window.schoolToast = function (message, type = 'success') {
    window.dispatchEvent(new CustomEvent('schoolos-toast', {
        detail: { message, type }
    }));
};
