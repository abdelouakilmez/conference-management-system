/*
 * main.js — shared jQuery code for every public page:
 *  - navbar shadow on scroll
 *  - countdown (Days / Hours / Minutes / Seconds)
 *  - reveal-on-scroll animation
 *  - gallery lightbox
 */
$(function () {

    /* ---------- Navbar: smaller with a shadow after scrolling ---------- */
    var $navbar = $('.nexus-navbar');
    $(window).on('scroll', function () {
        $navbar.toggleClass('is-scrolled', $(window).scrollTop() > 20);
    }).trigger('scroll');

    /* ---------- Countdown ----------
     * <div id="countdown" data-target="2027-05-12T09:00:00+01:00"> with
     * elements [data-unit="days|hours|minutes|seconds"] inside.
     */
    var $countdown = $('#countdown');
    if ($countdown.length && $countdown.data('target')) {
        var target = new Date($countdown.data('target')).getTime();

        function pad(number) {
            return number < 10 ? '0' + number : String(number);
        }

        function updateCountdown() {
            var diff = target - Date.now();

            if (diff <= 0) {
                $countdown.find('.countdown').hide();
                $('#countdownMessage').text('The conference has started — welcome to NEXUS!').show();
                clearInterval(timer);
                return;
            }

            var days = Math.floor(diff / 86400000);
            var hours = Math.floor((diff % 86400000) / 3600000);
            var minutes = Math.floor((diff % 3600000) / 60000);
            var seconds = Math.floor((diff % 60000) / 1000);

            $countdown.find('[data-unit="days"]').text(pad(days));
            $countdown.find('[data-unit="hours"]').text(pad(hours));
            $countdown.find('[data-unit="minutes"]').text(pad(minutes));
            $countdown.find('[data-unit="seconds"]').text(pad(seconds));
        }

        var timer = setInterval(updateCountdown, 1000);
        updateCountdown();
    }

    /* ---------- Reveal elements when they enter the screen ---------- */
    var $reveal = $('.reveal');
    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    $(entry.target).addClass('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        $reveal.each(function () { observer.observe(this); });
    } else {
        $reveal.addClass('is-visible');
    }

    /* ---------- Gallery lightbox (Bootstrap modal) ---------- */
    $('.gallery-open').on('click', function () {
        var $button = $(this);
        $('#galleryModalImage').attr('src', $button.data('src')).attr('alt', $button.data('caption'));
        $('#galleryModalCaption').text($button.data('caption'));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('galleryModal')).show();
    });
});

/*
 * Small shared validation helpers (used by registration.js and contact.js)
 */
var NexusValidation = {
    isEmail: function (value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value);
    },
    isPhone: function (value) {
        return /^\+?[0-9 ()\-]{8,20}$/.test(value);
    },
    /* Mark a field valid / invalid with Bootstrap classes and a message */
    setState: function ($field, isValid, message) {
        $field.toggleClass('is-invalid', !isValid).toggleClass('is-valid', isValid);
        if (message) {
            $field.closest('.field').find('.invalid-feedback').text(message);
        }
        return isValid;
    }
};
