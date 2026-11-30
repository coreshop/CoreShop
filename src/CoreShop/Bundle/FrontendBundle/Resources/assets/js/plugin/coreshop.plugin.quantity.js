(function () {
    function coreshopQuantitySelector(options) {
        initQuantityFields(options);
    }

    /**
     * Quantity fields (`input.cs-unit-input`) follow the precision of their unit: the server renders
     * `step` and `data-cs-unit-precision` for the unit of the item (or the default unit of the product),
     * a unit select (`select.cs-unit-selector`) with the same `data-cs-unit-identifier` updates them from
     * the `data-cs-unit-precision` of the chosen option.
     */
    function initQuantityFields(options) {
        document.querySelectorAll('select.cs-unit-selector').forEach(function (unitSelector) {
            unitSelector.addEventListener('change', function () {
                if (!this.dataset.csUnitIdentifier) {
                    return;
                }

                const quantityInput = document.querySelector(`input.cs-unit-input[data-cs-unit-identifier="${this.dataset.csUnitIdentifier}"]`);
                const selectedOption = this.options[this.selectedIndex];

                if (!quantityInput || !selectedOption) {
                    return;
                }

                updateTouchSpinSettings(quantityInput, getPrecision(selectedOption));
            });
        });

        document.querySelectorAll('input.cs-unit-input').forEach(function (field) {
            initializeTouchSpin(field, options);
        });
    }

    function getPrecision(element) {
        const precision = parseInt(element.dataset.csUnitPrecision, 10);

        return isNaN(precision) || precision < 0 ? 0 : precision;
    }

    function getStep(precision) {
        return precision > 0 ? (1 / Math.pow(10, precision)).toFixed(precision) : '1';
    }

    function roundToPrecision(value, precision) {
        return parseFloat(value.toFixed(precision));
    }

    function initializeTouchSpin(input, options) {
        if (input.closest('.touchspin-container')) {
            return;
        }

        const container = document.createElement('div');
        container.classList.add('touchspin-container');

        const decrementButton = document.createElement('button');
        decrementButton.type = 'button';
        decrementButton.textContent = '-';
        decrementButton.classList.add('touchspin-decrement');

        const incrementButton = document.createElement('button');
        incrementButton.type = 'button';
        incrementButton.textContent = '+';
        incrementButton.classList.add('touchspin-increment');

        input.parentNode.insertBefore(container, input);
        container.appendChild(decrementButton);
        container.appendChild(input);
        container.appendChild(incrementButton);

        // The step and the precision are read on every click: choosing another unit changes them.
        decrementButton.addEventListener('click', function () {
            spin(input, -1);
        });

        incrementButton.addEventListener('click', function () {
            spin(input, 1);
        });
    }

    function spin(input, direction) {
        if (input.disabled || input.readOnly) {
            return;
        }

        const precision = getPrecision(input);
        const step = parseFloat(input.step) || 1;
        const min = parseFloat(input.min);
        const current = parseFloat(input.value) || 0;
        const value = roundToPrecision(current + direction * step, precision);

        if (direction < 0 && !isNaN(min) && value < min) {
            return;
        }

        input.value = value.toFixed(precision);
        input.dispatchEvent(new Event('change', {bubbles: true}));
    }

    function updateTouchSpinSettings(input, precision) {
        input.step = getStep(precision);
        input.dataset.csUnitPrecision = precision;
    }

    // Export the function to the global scope
    window.coreshopQuantitySelector = coreshopQuantitySelector;
})();
