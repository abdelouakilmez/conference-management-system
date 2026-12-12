/*
 * registration.js — jQuery behaviour of the registration form
 *  - shows the certificate upload only for the "Student" category
 *  - counts the selected sessions
 *  - validates the fields before sending (the server validates again)
 */
$(function () {
    var $form = $('#registrationForm');
    if (!$form.length) {
        return;
    }

    var MAX_SIZE = 5 * 1024 * 1024; // 5 MB, same limit as the server
    var ALLOWED_TYPES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
    var namePattern = /^\p{L}[\p{L} '\-]{1,79}$/u; // letters of any alphabet (same rule as PHP)

    var $category = $('#category');
    var $certificateGroup = $('#certificateGroup');
    var $certificate = $('#certificate');

    /* ---------- Student => show the certificate field ---------- */
    function toggleCertificate() {
        if ($category.val() === 'student') {
            $certificateGroup.slideDown(200);
            $certificate.prop('required', true);
        } else {
            $certificateGroup.slideUp(200);
            $certificate.prop('required', false).val('').removeClass('is-invalid is-valid');
        }
    }
    $category.on('change', toggleCertificate);

    /* ---------- Selected sessions counter ---------- */
    var $sessions = $('input[name="sessions[]"]');
    function updateSessionCount() {
        var count = $sessions.filter(':checked').length;
        $('#sessionCount').text(count);
        if (count > 0) {
            $('#sessionPicker').removeClass('border-danger');
            $('#sessionPicker').closest('.field').find('.invalid-feedback').removeClass('d-block');
        }
    }
    $sessions.on('change', updateSessionCount);
    updateSessionCount();

    /* ---------- Validation of each field ---------- */
    function validateField($field) {
        var value = $.trim($field.val());
        var id = $field.attr('id');

        switch (id) {
            case 'last_name':
            case 'first_name':
                return NexusValidation.setState($field, namePattern.test(value),
                    'Please enter a valid name (letters only, at least 2 characters).');
            case 'email':
                return NexusValidation.setState($field, NexusValidation.isEmail(value),
                    'Please enter a valid e-mail address.');
            case 'phone':
                return NexusValidation.setState($field, NexusValidation.isPhone(value),
                    'Please enter a valid phone number (8 to 20 digits, + allowed).');
            case 'organization':
                return NexusValidation.setState($field, value.length >= 2,
                    'Please enter your organization or institution.');
            case 'category':
                return NexusValidation.setState($field, value !== '',
                    'Please choose a participant category.');
            case 'certificate':
                if ($category.val() !== 'student') {
                    return true;
                }
                var file = $field[0].files[0];
                if (!file) {
                    return NexusValidation.setState($field, false, 'Students must upload an enrollment certificate.');
                }
                if ($.inArray(file.type, ALLOWED_TYPES) === -1) {
                    return NexusValidation.setState($field, false, 'Only PDF, JPG, PNG or WebP files are accepted.');
                }
                if (file.size > MAX_SIZE) {
                    return NexusValidation.setState($field, false, 'The file is too large (5 MB maximum).');
                }
                return NexusValidation.setState($field, true);
        }
        return true;
    }

    // Validate a field when the visitor leaves it
    $form.find('input.form-control, select').on('blur change', function () {
        validateField($(this));
    });

    /* ---------- On submit: check everything ---------- */
    $form.on('submit', function (event) {
        var isValid = true;

        $form.find('#last_name, #first_name, #email, #phone, #organization, #category, #certificate').each(function () {
            if (!validateField($(this))) {
                isValid = false;
            }
        });

        // At least one session (when the program exists)
        if ($sessions.length && $sessions.filter(':checked').length === 0) {
            isValid = false;
            $('#sessionPicker').addClass('border-danger');
            $('#sessionPicker').closest('.field').find('.invalid-feedback')
                .text('Please select at least one session.').addClass('d-block');
        }

        // Terms of use
        var $terms = $('#terms');
        if (!$terms.is(':checked')) {
            isValid = false;
            $terms.addClass('is-invalid');
            $terms.closest('.field').find('.invalid-feedback').text('You must accept the terms of use.').addClass('d-block');
        } else {
            $terms.removeClass('is-invalid');
            $terms.closest('.field').find('.invalid-feedback').removeClass('d-block');
        }

        // Native HTML5 validation as well
        if (!this.checkValidity()) {
            isValid = false;
        }

        if (!isValid) {
            event.preventDefault();
            var $firstError = $form.find('.is-invalid, .border-danger').first();
            if ($firstError.length) {
                $('html, body').animate({ scrollTop: $firstError.offset().top - 120 }, 300);
                $firstError.trigger('focus');
            }
            return;
        }

        // Prevent double submission
        $('#registerButton').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Sending…');
    });

    $('#terms').on('change', function () {
        if ($(this).is(':checked')) {
            $(this).removeClass('is-invalid').closest('.field').find('.invalid-feedback').removeClass('d-block');
        }
    });
});
