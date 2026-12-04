document.addEventListener('DOMContentLoaded', function () {
    var scrollStorageKey = 'dashboard-report-scroll-y';
    var savedScrollPosition = window.sessionStorage.getItem(scrollStorageKey);
    if (savedScrollPosition !== null) {
        window.sessionStorage.removeItem(scrollStorageKey);
        var scrollPosition = parseInt(savedScrollPosition, 10);
        if (!isNaN(scrollPosition)) {
            window.requestAnimationFrame(function () {
                window.scrollTo(0, scrollPosition);
            });
        }
    }

    document.querySelectorAll('form.financial-filters, form.chart-controls').forEach(function (form) {
        form.addEventListener('submit', function () {
            window.sessionStorage.setItem(scrollStorageKey, String(window.scrollY));
        });
    });

    var reportPeriod = document.getElementById('financial-period');
    if (reportPeriod) {
        var updateFinancialFields = function () {
            document.querySelectorAll('[data-financial-field]').forEach(function (field) {
                var periods = field.dataset.financialField.split(' ');
                field.hidden = !periods.includes(reportPeriod.value);
            });
        };
        reportPeriod.addEventListener('change', updateFinancialFields);
        updateFinancialFields();
    }

    var employeePeriod = document.getElementById('employee-period');
    var employeeQuarter = document.querySelector('[data-employee-quarter]');
    if (employeePeriod && employeeQuarter) {
        var updateEmployeeFields = function () {
            employeeQuarter.hidden = employeePeriod.value !== 'quarter';
        };
        employeePeriod.addEventListener('change', updateEmployeeFields);
        updateEmployeeFields();
    }

    var chartMode = document.getElementById('chart-period-mode');
    var monthControls = document.getElementById('chart-month-controls');
    var monthRange = document.getElementById('chart-month-range');
    var customMonths = document.getElementById('chart-custom-months-field');
    if (chartMode && monthControls && monthRange && customMonths) {
        var updateChartFields = function () {
            var monthly = chartMode.value === 'month';
            monthControls.hidden = !monthly;
            customMonths.hidden = !monthly || monthRange.value !== 'custom';
        };
        chartMode.addEventListener('change', updateChartFields);
        monthRange.addEventListener('change', updateChartFields);
        updateChartFields();
    }
});
