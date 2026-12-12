/*
 * contact.js — jQuery validation of the contact form
 * (the server checks everything again in contact.php)
 */
$(function () {
    var $form = $('#contactForm');
    if (!$form.length) {
        return;
    }

    var rules = {
        name:    { test: function (v) { return v.length >= 2; },  message: 'Please enter your name.' },
        email:   { test: NexusValidation.isEmail,                 message: 'Please enter a valid e-mail address.' },
        subject: { test: function (v) { return v.length >= 3; },  message: 'Please enter a subject (at least 3 characters).' },
        message: { test: function (v) { return v.length >= 10; }, message: 'Your message must contain at least 10 characters.' }
    };

    function validate($field) {
        var rule = rules[$field.attr('name')];
        return rule ? NexusValidation.setState($field, rule.test($.trim($field.val())), rule.message) : true;
    }

    $form.find('input.form-control, textarea').on('blur', function () {
        validate($(this));
    });

    // Live character counter for the message
    var $message = $('#message');
    $message.on('input', function () {
        $('#messageCount').text($message.val().length);
    }).trigger('input');

    $form.on('submit', function (event) {
        var isValid = true;
        $form.find('#name, #email, #subject, #message').each(function () {
            if (!validate($(this))) {
                isValid = false;
            }
        });

        if (!isValid) {
            event.preventDefault();
            $form.find('.is-invalid').first().trigger('focus');
            return;
        }
        $('#contactButton').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Sending…');
    });
});
