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

    document.querySelectorAll('form.financial-filters').forEach(function (form) {
        form.addEventListener('submit', function () {
            window.sessionStorage.setItem(scrollStorageKey, String(window.scrollY));
        });

        form.addEventListener('change', function (event) {
            if (!event.target.matches('select, input')) {
                return;
            }

            // Selecting custom reveals the month input; wait until a value is entered.
            if (event.target.id === 'top-months-select' && event.target.value === 'custom') {
                return;
            }

            form.requestSubmit();
        });
    });

    var pdfExportButton = document.getElementById('dashboard-pdf-export');
    if (pdfExportButton) {
        pdfExportButton.addEventListener('click', function () {
            window.print();
        });
    }

    var topMonthsSelect = document.getElementById('top-months-select');
    var customTopMonthsField = document.querySelector('[data-top-custom-field]');
    if (topMonthsSelect && customTopMonthsField) {
        var updateCustomTopMonthsField = function () {
            customTopMonthsField.hidden = topMonthsSelect.value !== 'custom';
        };
        topMonthsSelect.addEventListener('change', updateCustomTopMonthsField);
        updateCustomTopMonthsField();
    }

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

});
