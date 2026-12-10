(function (window, document, $) {
    'use strict';

    if (!$) {
        return;
    }

    function initXdTooltips() {
        if (!$.fn.tooltip) {
            return;
        }

        $('[data-toggle="tooltip"], [data-bs-toggle="tooltip"]').each(function () {
            var $element = $(this);

            if ($element.data('bs.tooltip')) {
                return;
            }

            $element.tooltip({
                container: 'body',
                placement: $element.attr('data-placement') || 'top',
                html: true
            });
        });
    }

    $(function () {
        initXdTooltips();

        $(document).ajaxStop(function () {
            initXdTooltips();
        });

        $(document).on('click', '#header .dropdown-toggle[data-toggle="dropdown"]', function (event) {
            event.preventDefault();
            event.stopPropagation();

            var $dropdown = $(this).closest('.dropdown');
            var isOpen = $dropdown.hasClass('open');

            $('#header .dropdown.open').removeClass('open');
            $dropdown.toggleClass('open', !isOpen);
        });

        $(document).on('click', function (event) {
            if (!$(event.target).closest('#header .dropdown').length) {
                $('#header .dropdown.open').removeClass('open');
            }
        });
    });
})(window, document, window.jQuery);
