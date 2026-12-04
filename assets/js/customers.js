document.addEventListener('DOMContentLoaded', function () {
    var filter = document.querySelector('.customer-filter');
    if (filter) {
        var search = filter.querySelector('input[name="search"]');
        var timer;
        var cursorKey = 'customers-search-cursor';
        var savedCursor = window.sessionStorage.getItem(cursorKey);
        if (savedCursor !== null && search) {
            window.sessionStorage.removeItem(cursorKey);
            search.focus();
            var cursorPosition = Math.min(Number(savedCursor) || 0, search.value.length);
            search.setSelectionRange(cursorPosition, cursorPosition);
        }
        if (search) {
            search.addEventListener('input', function () {
                window.clearTimeout(timer);
                timer = window.setTimeout(function () {
                    window.sessionStorage.setItem(cursorKey, String(search.selectionStart));
                    filter.requestSubmit();
                }, 450);
            });
        }
        filter.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', function () {
                window.clearTimeout(timer);
                window.sessionStorage.removeItem(cursorKey);
                filter.requestSubmit();
            });
        });
        filter.addEventListener('submit', function () {
            window.clearTimeout(timer);
        });
    }

    var addressList = document.getElementById('customer-address-list');
    var template = document.getElementById('customer-address-template');
    var addAddressButton = document.getElementById('add-customer-address');
    if (!addressList || (!addAddressButton && !addressList.querySelector('[data-address-row]'))) return;

    var currentApi = 'https://provinces.open-api.vn/api/v2';
    var legacyApi = 'https://provinces.open-api.vn/api/v1';
    var message = document.getElementById('customer-address-message');
    var nextIndex = addressList.querySelectorAll('[data-address-row]').length;

    function showAddressError(text) {
        if (!message) return;
        message.textContent = text;
        message.hidden = text === '';
    }

    function fetchJson(url) {
        return fetch(url).then(function (response) {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.json();
        });
    }

    function addOption(select, value, label) {
        var option = document.createElement('option');
        option.value = String(value);
        option.textContent = label;
        select.appendChild(option);
        return option;
    }

    function provinceSelects() {
        return addressList.querySelectorAll('[data-address-province]');
    }

    function defaultCheckboxes() {
        return addressList.querySelectorAll('[data-address-default]');
    }

    function ensureDefaultAddress() {
        var defaults = defaultCheckboxes();
        if (defaults.length && !Array.prototype.some.call(defaults, function (input) {
            return input.checked;
        })) {
            defaults[0].checked = true;
        }
    }

    function loadCurrentWards(row, provinceCode, selectedWard) {
        var wardSelect = row.querySelector('[data-address-ward]');
        wardSelect.replaceChildren();
        addOption(wardSelect, '', 'Đang tải phường/xã...');
        wardSelect.disabled = true;

        return fetchJson(currentApi + '/p/' + encodeURIComponent(provinceCode) + '?depth=2')
            .then(function (province) {
                if (!Array.isArray(province.wards)) throw new Error('Invalid ward response');
                wardSelect.replaceChildren();
                addOption(wardSelect, '', 'Chọn phường/xã');
                province.wards.forEach(function (ward) {
                    addOption(wardSelect, ward.code, ward.name);
                });
                if (selectedWard && !Array.prototype.some.call(wardSelect.options, function (option) {
                    return option.value === String(selectedWard);
                })) {
                    addOption(wardSelect, selectedWard, 'Địa chỉ đã lưu (#' + selectedWard + ')');
                }
                wardSelect.value = selectedWard ? String(selectedWard) : '';
                wardSelect.disabled = false;
            });
    }

    function loadLegacyAddress(row, provinceCode, selectedWard) {
        var provinceSelect = row.querySelector('[data-address-province]');
        var wardSelect = row.querySelector('[data-address-ward]');
        return fetchJson(legacyApi + '/p/' + encodeURIComponent(provinceCode) + '?depth=2')
            .then(function (province) {
                addOption(provinceSelect, provinceCode, province.name + ' (địa chỉ cũ)');
                provinceSelect.value = String(provinceCode);
                provinceSelect.disabled = false;
                wardSelect.replaceChildren();
                addOption(wardSelect, '', 'Chọn phường/xã');
                (province.districts || []).forEach(function (ward) {
                    addOption(wardSelect, ward.code, ward.name);
                });
                if (selectedWard && !Array.prototype.some.call(wardSelect.options, function (option) {
                    return option.value === String(selectedWard);
                })) {
                    addOption(wardSelect, selectedWard, 'Địa chỉ đã lưu (#' + selectedWard + ')');
                }
                wardSelect.value = selectedWard ? String(selectedWard) : '';
                wardSelect.disabled = false;
            });
    }

    var provincesPromise = fetchJson(currentApi + '/p/').then(function (provinces) {
        if (!Array.isArray(provinces)) throw new Error('Invalid province response');
        return provinces;
    });

    function initializeProvinceSelect(row, provinces) {
        var provinceSelect = row.querySelector('[data-address-province]');
        var wardSelect = row.querySelector('[data-address-ward]');
        var selectedProvince = provinceSelect.dataset.selected || '';
        var selectedWard = wardSelect.dataset.selected || '';

        provinceSelect.replaceChildren();
        addOption(provinceSelect, '', 'Chọn tỉnh/thành phố');
        provinces.forEach(function (province) {
            addOption(provinceSelect, province.code, province.name);
        });

        var provinceExists = provinces.some(function (province) {
            return String(province.code) === String(selectedProvince);
        });
        if (selectedProvince && !provinceExists) {
            return loadLegacyAddress(row, selectedProvince, selectedWard);
        }

        provinceSelect.value = selectedProvince;
        provinceSelect.disabled = false;
        if (selectedProvince) {
            return loadCurrentWards(row, selectedProvince, selectedWard);
        }
        wardSelect.replaceChildren();
        addOption(wardSelect, '', 'Chọn tỉnh/thành phố trước');
        wardSelect.disabled = true;
        return Promise.resolve();
    }

    function initializeAllAddresses(provinces) {
        return Promise.all(Array.prototype.map.call(
            addressList.querySelectorAll('[data-address-row]'),
            function (row) {
                return initializeProvinceSelect(row, provinces);
            }
        ));
    }

    provincesPromise.then(function (provinces) {
        return initializeAllAddresses(provinces).then(function () {
            if (addAddressButton) ensureDefaultAddress();
        });
    }).catch(function () {
        showAddressError('Không thể tải tỉnh/thành phố hoặc phường/xã. Hãy kiểm tra kết nối rồi tải lại trang.');
    });

    if (!addAddressButton || !template) return;

    addressList.addEventListener('change', function (event) {
        var target = event.target;
        var row = target.closest('[data-address-row]');
        if (!row) return;

        if (target.matches('[data-address-default]') && target.checked) {
            defaultCheckboxes().forEach(function (checkbox) {
                if (checkbox !== target) checkbox.checked = false;
            });
        }

        if (target.matches('[data-address-province]')) {
            var wardSelect = row.querySelector('[data-address-ward]');
            wardSelect.dataset.selected = '';
            if (!target.value) {
                wardSelect.replaceChildren();
                addOption(wardSelect, '', 'Chọn tỉnh/thành phố trước');
                wardSelect.disabled = true;
                return;
            }
            loadCurrentWards(row, target.value, '').catch(function () {
                showAddressError('Không thể tải danh sách phường/xã. Hãy thử chọn lại tỉnh/thành phố.');
            });
        }
    });

    addAddressButton.addEventListener('click', function () {
        var fragment = template.content.cloneNode(true);
        var row = fragment.querySelector('[data-address-row]');
        var index = nextIndex++;
        row.querySelector('legend').textContent = 'Địa chỉ ' + (index + 1);
        row.querySelector('[data-address-province]').name = 'addresses[' + index + '][tinhThanh]';
        row.querySelector('[data-address-ward]').name = 'addresses[' + index + '][phuongXa]';
        row.querySelector('[data-address-street]').name = 'addresses[' + index + '][duong]';
        row.querySelector('[data-address-default]').name = 'addresses[' + index + '][macDinh]';
        addressList.appendChild(fragment);
        var addedRow = addressList.lastElementChild;
        ensureDefaultAddress();
        addedRow.querySelector('[data-address-province]').focus();
        provincesPromise.then(function (provinces) {
            return initializeProvinceSelect(addedRow, provinces);
        }).catch(function () {
            showAddressError('Không thể tải tỉnh/thành phố. Hãy kiểm tra kết nối rồi thử lại.');
        });
    });

    addressList.addEventListener('click', function (event) {
        var removeButton = event.target.closest('[data-remove-address]');
        if (!removeButton) return;
        removeButton.closest('[data-address-row]').remove();
        ensureDefaultAddress();
    });
});
