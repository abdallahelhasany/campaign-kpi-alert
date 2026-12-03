(function () {
    var form = document.querySelector('form[data-units]');
    if (!form) { return; }
    var units = JSON.parse(form.getAttribute('data-units'));
    var metric = form.querySelector('#metric');
    var threshold = form.querySelector('#threshold');
    var hint = form.querySelector('#threshold-hint');

    function sync() {
        var unit = units[metric.value];
        hint.textContent = unit.hint;
        threshold.disabled = unit.fixed;
        threshold.required = !unit.fixed;
        if (unit.fixed) { threshold.value = ''; }
    }

    metric.addEventListener('change', sync);
    sync();
}());
