/**
 * Created by User2 on 16.12.2020.
 */
document.addEventListener('DOMContentLoaded', function () {
    var closeTypeSelect = document.getElementById('settings-gazzit-simplepopup-close-type');
    if (closeTypeSelect) {
        var toggleCloseOptions = function () {
            var options = document.querySelectorAll('.gazzit-simplepopup-close-option');
            options.forEach(function (el) {
                el.style.display = (el.getAttribute('data-close-type') === closeTypeSelect.value) ? '' : 'none';
            });
        };

        closeTypeSelect.addEventListener('change', toggleCloseOptions);
        toggleCloseOptions();
    }

    var showFrequencySelect = document.getElementById('settings-gazzit-simplepopup-show-frequency');
    if (showFrequencySelect) {
        var toggleOnceOptions = function () {
            var options = document.querySelectorAll('.gazzit-simplepopup-once-option');
            options.forEach(function (el) {
                el.style.display = (el.getAttribute('data-show-frequency') === showFrequencySelect.value) ? '' : 'none';
            });
        };

        showFrequencySelect.addEventListener('change', toggleOnceOptions);
        toggleOnceOptions();
    }
});