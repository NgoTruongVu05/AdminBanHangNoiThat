document.addEventListener('DOMContentLoaded', function () {
    var addressList = document.getElementById('customer-address-list');
    var addressTemplate = document.getElementById('customer-address-template');
    var addAddressButton = document.getElementById('add-customer-address');

    if (!addressList || !addressTemplate || !addAddressButton) {
        return;
    }

    var nextAddressIndex = Number(addressList.dataset.nextIndex || 0);

    function defaultAddressInputs() {
        return addressList.querySelectorAll('input[data-address-field="macDinh"]');
    }

    function ensureDefaultAddress() {
        var inputs = defaultAddressInputs();
        if (inputs.length && !Array.prototype.some.call(inputs, function (input) {
            return input.checked;
        })) {
            inputs[0].checked = true;
        }
    }

    addAddressButton.addEventListener('click', function () {
        var fragment = addressTemplate.content.cloneNode(true);
        var row = fragment.querySelector('[data-address-row]');
        var legend = row.querySelector('legend');

        legend.textContent = 'Địa chỉ ' + (nextAddressIndex + 1);
        row.querySelectorAll('[data-address-field]').forEach(function (input) {
            input.name = 'addresses[' + nextAddressIndex + '][' + input.dataset.addressField + ']';
        });

        addressList.appendChild(fragment);
        nextAddressIndex += 1;
        addressList.dataset.nextIndex = String(nextAddressIndex);

        var rowInput = addressList.lastElementChild.querySelector('input');
        ensureDefaultAddress();
        rowInput.focus();
    });

    addressList.addEventListener('change', function (event) {
        var input = event.target;
        if (!input.matches('input[data-address-field="macDinh"]') || !input.checked) {
            return;
        }

        defaultAddressInputs().forEach(function (otherInput) {
            if (otherInput !== input) {
                otherInput.checked = false;
            }
        });
    });

    addressList.addEventListener('click', function (event) {
        var removeButton = event.target.closest('[data-remove-address]');
        if (!removeButton) {
            return;
        }

        removeButton.closest('[data-address-row]').remove();
        ensureDefaultAddress();
    });
});
