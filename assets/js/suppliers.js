document.addEventListener('DOMContentLoaded', function () {
    var apiBase = 'https://provinces.open-api.vn/api/v2';
    // Resolve only previously saved address IDs that are absent from the current API.
    var legacyApiBase = 'https://provinces.open-api.vn/api/v1';
    var provinceSelect = document.getElementById('supplier-province');
    var wardSelect = document.getElementById('supplier-ward');
    var formStatus = document.getElementById('supplier-address-status');
    var listStatus = document.getElementById('supplier-address-list-status');
    var filter = document.querySelector('.supplier-filter');

    if (filter) {
        var searchInput = filter.querySelector('input[name="search"]');
        var searchTimer = null;
        var cursorStorageKey = 'suppliers-search-cursor';
        var savedCursor = window.sessionStorage.getItem(cursorStorageKey);

        if (savedCursor !== null && searchInput) {
            window.sessionStorage.removeItem(cursorStorageKey);
            searchInput.focus();
            var cursorPosition = Math.min(parseInt(savedCursor, 10) || 0, searchInput.value.length);
            searchInput.setSelectionRange(cursorPosition, cursorPosition);
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(function () {
                    window.sessionStorage.setItem(cursorStorageKey, String(searchInput.selectionStart));
                    filter.requestSubmit();
                }, 450);
            });
        }

        filter.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', function () {
                window.clearTimeout(searchTimer);
                filter.requestSubmit();
            });
        });
        filter.addEventListener('submit', function () {
            window.clearTimeout(searchTimer);
        });
    }

    function fetchJson(url) {
        return fetch(url).then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.json();
        });
    }

    function setStatus(element, message, isError) {
        if (!element) return;
        element.textContent = message;
        element.hidden = message === '' || typeof window.showBackendNotification === 'function';
        element.classList.toggle('backend-address-error', Boolean(isError));
        if (message !== '' && typeof window.showBackendNotification === 'function') {
            window.showBackendNotification(message, isError ? 'error' : 'info');
        }
    }

    function addOption(select, value, label) {
        var option = document.createElement('option');
        option.value = value;
        option.textContent = label;
        select.appendChild(option);
        return option;
    }

    var provincesPromise = fetchJson(apiBase + '/p/').then(function (provinces) {
        if (!Array.isArray(provinces)) {
            throw new Error('Invalid province response');
        }
        return provinces;
    });

    if (provinceSelect && wardSelect) {
        var selectedProvince = provinceSelect.dataset.selected;
        var selectedWard = wardSelect.dataset.selected;
        var wardRequest = 0;

        function loadWards(provinceCode, selectedCode) {
            var request = ++wardRequest;
            wardSelect.replaceChildren();
            addOption(wardSelect, '', 'Đang tải phường/xã...');
            wardSelect.disabled = true;
            setStatus(formStatus, '', false);

            fetchJson(apiBase + '/p/' + encodeURIComponent(provinceCode) + '?depth=2')
                .then(function (province) {
                    if (request !== wardRequest) return;
                    if (!Array.isArray(province.wards)) {
                        throw new Error('Invalid ward response');
                    }

                    wardSelect.replaceChildren();
                    addOption(wardSelect, '', 'Chọn phường/xã');
                    var selectedFound = false;
                    province.wards.forEach(function (ward) {
                        addOption(wardSelect, String(ward.code), ward.name);
                        if (String(ward.code) === String(selectedCode)) selectedFound = true;
                    });

                    if (selectedCode && !selectedFound) {
                        var savedOption = addOption(wardSelect, String(selectedCode), 'Địa chỉ đã lưu (#' + selectedCode + ')');
                        setStatus(formStatus, 'Địa chỉ hiện tại dùng mã cũ; có thể giữ nguyên hoặc chọn phường/xã mới.', false);
                        fetchJson(legacyApiBase + '/p/' + encodeURIComponent(provinceCode) + '?depth=2')
                            .then(function (legacyProvince) {
                                if (request !== wardRequest) return;
                                var district = (legacyProvince.districts || []).find(function (item) {
                                    return String(item.code) === String(selectedCode);
                                });
                                if (district) {
                                    savedOption.textContent = district.name + ' (địa chỉ cũ)';
                                }
                            })
                            .catch(function () {
                                if (request === wardRequest) {
                                    setStatus(formStatus, 'Không tải được tên địa chỉ cũ; mã hiện tại vẫn được giữ nguyên.', true);
                                }
                            });
                    }

                    wardSelect.value = selectedCode ? String(selectedCode) : '';
                    wardSelect.disabled = false;
                })
                .catch(function () {
                    if (request !== wardRequest) return;
                    wardSelect.replaceChildren();
                    addOption(wardSelect, '', 'Không tải được phường/xã');
                    wardSelect.disabled = true;
                    setStatus(formStatus, 'Không thể tải phường/xã từ API. Hãy kiểm tra kết nối rồi tải lại trang.', true);
                });
        }

        function keepSavedAddress(provinceLabel, wardLabel, isError) {
            addOption(provinceSelect, String(selectedProvince), provinceLabel);
            provinceSelect.value = String(selectedProvince);
            provinceSelect.disabled = false;
            wardSelect.replaceChildren();
            addOption(wardSelect, String(selectedWard), wardLabel);
            wardSelect.value = String(selectedWard);
            wardSelect.disabled = false;
            setStatus(formStatus, isError
                ? 'Không tải được tên địa chỉ cũ; mã hiện tại vẫn được giữ nguyên.'
                : 'Địa chỉ cũ được giữ lại; có thể giữ nguyên hoặc chọn địa chỉ mới.', isError);
        }

        provincesPromise.then(function (provinces) {
            provinceSelect.replaceChildren();
            addOption(provinceSelect, '', 'Chọn tỉnh/thành phố');
            var provinceFound = false;
            provinces.forEach(function (province) {
                addOption(provinceSelect, String(province.code), province.name);
                if (String(province.code) === String(selectedProvince)) provinceFound = true;
            });

            if (selectedProvince && !provinceFound) {
                fetchJson(legacyApiBase + '/p/' + encodeURIComponent(selectedProvince) + '?depth=2')
                    .then(function (province) {
                        var district = (province.districts || []).find(function (item) {
                            return String(item.code) === String(selectedWard);
                        });
                        keepSavedAddress(
                            province.name + ' (địa chỉ cũ)',
                            district ? district.name : 'Mã địa chỉ cũ (#' + selectedWard + ')',
                            false
                        );
                    })
                    .catch(function () {
                        keepSavedAddress(
                            'Địa chỉ đã lưu (#' + selectedProvince + ')',
                            'Địa chỉ đã lưu (#' + selectedWard + ')',
                            true
                        );
                    });
                return;
            }

            provinceSelect.disabled = false;
            provinceSelect.value = selectedProvince ? String(selectedProvince) : '';
            if (selectedProvince) {
                loadWards(selectedProvince, selectedWard);
            } else {
                wardSelect.replaceChildren();
                addOption(wardSelect, '', 'Chọn tỉnh/thành phố trước');
                wardSelect.disabled = true;
            }
        }).catch(function () {
            provinceSelect.replaceChildren();
            addOption(provinceSelect, '', 'Không tải được tỉnh/thành phố');
            provinceSelect.disabled = true;
            wardSelect.disabled = true;
            setStatus(formStatus, 'Không thể tải địa chỉ từ API. Hãy kiểm tra kết nối rồi tải lại trang.', true);
        });

        provinceSelect.addEventListener('change', function () {
            if (!provinceSelect.value) {
                wardRequest += 1;
                wardSelect.replaceChildren();
                addOption(wardSelect, '', 'Chọn tỉnh/thành phố trước');
                wardSelect.disabled = true;
                setStatus(formStatus, '', false);
                return;
            }
            loadWards(provinceSelect.value, '');
        });
    }

    var addresses = Array.prototype.slice.call(document.querySelectorAll('.supplier-address'));
    if (!addresses.length) return;

    provincesPromise.then(function (provinces) {
        var provinceCodes = Array.from(new Set(addresses.map(function (address) {
            return address.dataset.provinceCode;
        })));
        var requests = provinceCodes.map(function (code) {
            var provinceExists = provinces.some(function (province) {
                return String(province.code) === String(code);
            });
            var addressesInProvince = addresses.filter(function (address) {
                return String(address.dataset.provinceCode) === String(code);
            });

            if (!provinceExists) {
                return fetchJson(legacyApiBase + '/p/' + encodeURIComponent(code) + '?depth=2')
                    .then(function (province) {
                        return { code: String(code), province: province, legacy: true };
                    });
            }

            return fetchJson(apiBase + '/p/' + encodeURIComponent(code) + '?depth=2')
                .then(function (province) {
                    var needsLegacy = addressesInProvince.some(function (address) {
                        return !(province.wards || []).some(function (ward) {
                            return String(ward.code) === String(address.dataset.wardCode);
                        });
                    });
                    if (!needsLegacy) {
                        return { code: String(code), province: province, legacy: false };
                    }
                    return fetchJson(legacyApiBase + '/p/' + encodeURIComponent(code) + '?depth=2')
                        .then(function (legacyProvince) {
                            return {
                                code: String(code),
                                province: province,
                                legacyProvince: legacyProvince,
                                legacy: false
                            };
                        });
                });
        });

        return Promise.all(requests).then(function (results) {
            var provinceMap = new Map();
            results.forEach(function (result) {
                if (result) provinceMap.set(result.code, result);
            });

            addresses.forEach(function (address) {
                var locationData = provinceMap.get(String(address.dataset.provinceCode));
                var location;
                if (!locationData) return;
                if (!locationData.legacy) {
                    var ward = (locationData.province.wards || []).find(function (item) {
                        return String(item.code) === String(address.dataset.wardCode);
                    });
                    if (ward) {
                        location = ward.name;
                    } else {
                        var legacyDistrict = (locationData.legacyProvince && locationData.legacyProvince.districts || []).find(function (item) {
                            return String(item.code) === String(address.dataset.wardCode);
                        });
                        if (!legacyDistrict) return;
                        location = legacyDistrict.name;
                    }
                } else {
                    var district = (locationData.province.districts || []).find(function (item) {
                        return String(item.code) === String(address.dataset.wardCode);
                    });
                    if (!district) return;
                    location = district.name;
                }
                address.textContent = [
                    address.dataset.street,
                    location,
                    locationData.province.name
                ].filter(Boolean).join(', ');
            });
        }).catch(function () {
            setStatus(listStatus, 'Không thể tải tên địa chỉ từ API; địa chỉ hiện được giữ nguyên theo dữ liệu đã lưu.', true);
        });
    }).catch(function () {
        setStatus(listStatus, 'Không thể tải tên địa chỉ từ API; địa chỉ hiện được giữ nguyên theo dữ liệu đã lưu.', true);
    });
});
