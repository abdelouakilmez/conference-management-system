/*
 * admin.js — jQuery helpers for the organizer area
 *  - confirmation dialog before deleting
 *  - photo preview before upload
 *  - automatic submit of the status <select> in the registrations list
 *  - Bootstrap validation style on admin forms
 */
$(function () {

    /* ---------- Confirm before deleting ----------
     * <form class="js-confirm" data-confirm="Delete this speaker?"> ... </form>
     */
    var formToSubmit = null;
    var confirmModalElement = document.getElementById('confirmModal');

    $(document).on('submit', 'form.js-confirm', function (event) {
        event.preventDefault();
        formToSubmit = this;
        $('#confirmModalText').text($(this).data('confirm') || 'Are you sure?');
        bootstrap.Modal.getOrCreateInstance(confirmModalElement).show();
    });

    $('#confirmModalButton').on('click', function () {
        if (formToSubmit) {
            // form.submit() sends the form without firing the "submit" event again
            formToSubmit.submit();
            $(this).prop('disabled', true);
        }
    });

    /* ---------- Photo preview ---------- */
    $('input[type="file"][data-preview]').on('change', function () {
        var file = this.files[0];
        var $preview = $($(this).data('preview'));
        if (file && file.type.indexOf('image/') === 0) {
            var reader = new FileReader();
            reader.onload = function (e) {
                $preview.attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        }
    });

    /* ---------- Change a registration status directly from the list ---------- */
    $('.js-status-select').on('change', function () {
        $(this).closest('form').trigger('submit');
    });

    /* ---------- Bootstrap validation style ---------- */
    $('form.needs-validation').on('submit', function (event) {
        if (!this.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        $(this).addClass('was-validated');
    });
});
