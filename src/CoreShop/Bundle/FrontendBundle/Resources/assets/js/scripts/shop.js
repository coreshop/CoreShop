const shop = window.shop || {};

(function (shop) {
    shop.init = function () {
        shop.initChangeAddress();
        shop.initCartShipmentCalculator();
        shop.initQuantityValidator();
        shop.initCategorySelect();

        shop.initPaymentSettings();

        setupCopyToClipboard();
    };

    /*
     * Payment step and revise page: the settings form of the chosen payment provider's gateway (if it has one). The
     * template renders one prototype per gateway factory as <div id="<select id>_<factory>" data-prototype="...">;
     * the options of the provider select carry their factory in data-factory.
     */
    shop.initPaymentSettings = function () {
        document.querySelectorAll('select[name$="[paymentProvider]"]').forEach(function (select) {
            const form = select.form;
            const container = form ? form.querySelector('.paymentSettings') : null;

            if (!container) {
                return;
            }

            const showSettings = function (replace) {
                const option = select.options[select.selectedIndex];
                const factory = option ? option.getAttribute('data-factory') : null;
                const prototype = factory ? document.getElementById(select.id + '_' + factory) : null;

                // the server renders the settings of the provider the cart already has
                if (replace || !container.innerHTML.trim()) {
                    container.innerHTML = prototype ? prototype.dataset.prototype : '';
                }
            };

            showSettings(false);
            select.addEventListener('change', function () {
                showSettings(true);
            });
        });
    };

    function setupCopyToClipboard() {
        document.querySelectorAll('.copy-to-clipboard').forEach(function (button) {
            button.addEventListener('click', function() {
                copyTextToClipboard(this);
            });
        });
    }

    function copyTextToClipboard(button) {
        const targetId = button.dataset.target;
        const copyText = document.getElementById(targetId);

        if (copyText) {
            copyText.select();
            copyText.setSelectionRange(0, 99999); // For mobile devices

            navigator.clipboard.writeText(copyText.value).then(() => {
                const originalText = button.innerHTML;
                button.innerHTML = button.dataset.copiedText;
                button.classList.replace('btn-secondary', 'btn-success');
                button.disabled = true;

                setTimeout(() => {
                    button.innerHTML = originalText;
                    button.classList.replace('btn-success', 'btn-secondary');
                    button.disabled = false;
                }, 2000);
            });
        }
    }

    shop.initCategorySelect = function () {
        document.querySelectorAll(".site-reload").forEach(function (select) {
            select.addEventListener('change', function() {
                // Another sort order or page size starts on the first page.
                const uri = removeQueryStringParameter(window.location.href, 'page');

                location.href = updateQueryStringParameter(uri, this.name, this.value);
            });
        });
    };

    function updateQueryStringParameter(uri, key, value) {
        const re = new RegExp("([?&])" + key + "=.*?(&|$)", "i");
        const separator = uri.indexOf('?') !== -1 ? "&" : "?";
        return uri.match(re) ? uri.replace(re, '$1' + key + "=" + value + '$2') : uri + separator + key + "=" + value;
    }

    function removeQueryStringParameter(uri, key) {
        const hashIndex = uri.indexOf('#');
        const hash = hashIndex !== -1 ? uri.substring(hashIndex) : '';
        const withoutHash = hashIndex !== -1 ? uri.substring(0, hashIndex) : uri;
        const queryIndex = withoutHash.indexOf('?');

        if (queryIndex === -1) {
            return uri;
        }

        const query = withoutHash.substring(queryIndex + 1)
            .split('&')
            .filter((part) => part !== '' && part.split('=')[0].toLowerCase() !== key.toLowerCase())
            .join('&');

        return withoutHash.substring(0, queryIndex) + (query ? '?' + query : '') + hash;
    }

    shop.initQuantityValidator = function () {
        coreshopQuantitySelector({
            buttondown_class: 'btn btn-secondary',
            buttonup_class: 'btn btn-secondary',
        });
    };

    shop.initCartShipmentCalculator = function () {
        document.addEventListener('submit', function (ev) {
            const form = ev.target.closest('form[name="coreshop_shipping_calculator"]');
            if (form) {
                ev.preventDefault();
                handleShipmentCalculation(form);
            }
        });
    };

    function handleShipmentCalculation(form) {
        const submit = form.querySelector('button[type="submit"]');
        const box = form.closest('.cart-shipment-calculation-box');
        const carriers = box ? box.querySelector('.cart-shipment-available-carriers') : null;

        form.classList.add('loading');
        if (submit) submit.setAttribute('disabled', 'disabled');
        if (carriers) carriers.style.opacity = 0.2;

        fetch(form.action, {
            method: 'POST',
            body: new URLSearchParams(new FormData(form))
        })
        .then(response => response.text())
        .then(res => updateShipmentCalculation(form, res))
        .catch(error => handleShipmentError(form, error));
    }

    function updateShipmentCalculation(form, responseText) {
        form.classList.remove('loading');
        const box = form.closest('.cart-shipment-calculation-box');
        if (box) box.outerHTML = responseText;
    }

    function handleShipmentError(form, error) {
        console.error('Error:', error);
        form.classList.remove('loading');
        const submit = form.querySelector('button[type="submit"]');
        if (submit) submit.removeAttribute('disabled');
    }

    shop.initChangeAddress = function () {
        const addressStep = document.querySelector('.checkout-step.step-address');
        if (!addressStep) return;

        const invoiceAddress = addressStep.querySelector('select[name="coreshop[invoiceAddress]"]');
        const shippingAddress = addressStep.querySelector('select[name="coreshop[shippingAddress]"]');
        const useIasS = addressStep.querySelector('[name="coreshop[useInvoiceAsShipping]"]');

        setupAddressChangeEvents(invoiceAddress, shippingAddress, useIasS);

        // Guests enter their addresses in a form: the checkbox shows or hides the shipping address fields.
        if (!invoiceAddress && useIasS) {
            const shippingFields = addressStep.querySelector('.shipping-address-selector');

            useIasS.addEventListener('change', function () {
                if (shippingFields) shippingFields.style.display = useIasS.checked ? 'none' : '';
            });
        }

        if (invoiceAddress) {
            autoSelectFirstAddress(invoiceAddress);
            updateAddress(invoiceAddress, useIasS);
        }

        if (shippingAddress) {
            autoSelectFirstAddress(shippingAddress);
            updateShippingAddress(shippingAddress);
        }
    };

    function autoSelectFirstAddress(select) {
        if (!select.options[select.selectedIndex]?.dataset.address) {
            const firstValid = Array.from(select.options).find(o => o.dataset.address);
            if (firstValid) select.value = firstValid.value;
        }
    }

    // Guests and customers without addresses have no address selects on the address step.
    function setupAddressChangeEvents(invoiceAddress, shippingAddress, useIasS) {
        if (invoiceAddress) invoiceAddress.addEventListener('change', () => updateAddress(invoiceAddress, useIasS));
        if (shippingAddress) shippingAddress.addEventListener('change', () => updateShippingAddress(shippingAddress));
        if (useIasS && invoiceAddress && shippingAddress) useIasS.addEventListener('change', () => toggleShippingAddress(useIasS, invoiceAddress, shippingAddress));
    }

    function updateAddress(invoiceAddress, useIasS) {
        const selected = invoiceAddress.options[invoiceAddress.selectedIndex];
        if (!selected?.dataset.address) return;

        const address = JSON.parse(selected.dataset.address).html;
        const invoicePanel = document.querySelector('.panel-invoice-address');
        if (invoicePanel) invoicePanel.innerHTML = address || '';

        toggleUseAsShipping(useIasS, selected.dataset.addressType === 'invoice');
    }

    function toggleUseAsShipping(useIasS, isInvoiceType) {
        if (useIasS) {
            useIasS.disabled = isInvoiceType;
            if (isInvoiceType) {
                useIasS.checked = false;
                useIasS.dispatchEvent(new Event('change'));
            }
        }
    }

    function updateShippingAddress(shippingAddress) {
        const selected = shippingAddress.options[shippingAddress.selectedIndex];
        if (!selected?.dataset.address) return;

        const address = JSON.parse(selected.dataset.address).html;
        const shippingPanel = document.querySelector('.panel-shipping-address');
        if (shippingPanel) shippingPanel.innerHTML = address || '';
    }

    function toggleShippingAddress(useIasS, invoiceAddress, shippingAddress) {
        const shippingField = document.querySelector('.shipping-address-selector');
        const shippingAddAddressButton = document.querySelector('.shipping-address-add');

        if (useIasS.checked) {
            if (shippingField) shippingField.style.display = 'none';
            shippingAddress.value = invoiceAddress.value;
            shippingAddress.dispatchEvent(new Event('change'));
            if (shippingAddAddressButton) shippingAddAddressButton.classList.add('d-none');
        } else {
            if (shippingField) shippingField.style.display = '';
            if (shippingAddAddressButton) shippingAddAddressButton.classList.remove('d-none');
        }
    }

}(shop));

document.addEventListener('DOMContentLoaded', function () {
    shop.init();
});
