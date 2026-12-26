/**
 * OpenCart 3 admin <-> Bootstrap 5 bridge.
 *
 * The admin shell (header, column_left, footer, common.js) is still Bootstrap 3 / jQuery.
 * The XD modules render Bootstrap 5 + Tabler markup inside #content.
 * This file keeps both worlds from fighting, without touching the OpenCart core:
 *
 *  1. Tooltips   - Bootstrap 5 owns [data-bs-toggle="tooltip"], the jQuery plugin keeps
 *                  [data-toggle="tooltip"] only. Elements that carry both attributes
 *                  (legacy module markup) get the Bootstrap 3 instance destroyed, because
 *                  common.js initialize it before this file is executed.
 *  2. Dropdowns  - the OpenCart header toggle relies on the BS3 `.open` class, so it is
 *                  handled manually unless the trigger uses data-bs-toggle="dropdown".
 *  3. Tabs       - Bootstrap 5 tab markup is used by every XD module; if a page forgot to
 *                  load bootstrap.bundle.min.js (e.g. xd_checkout) a minimal fallback keeps
 *                  the tabs working instead of silently doing nothing.
 */
(function (window, document, $) {
    'use strict';

    if (!$) {
        return;
    }

    var BS5 = window.bootstrap || null;

    function bs5Component(name) {
        var component = BS5 && BS5[name];

        // Bootstrap 5 exposes its components as classes (typeof 'function'), not plain objects,
        // so both shapes have to be accepted here.
        return component && (typeof component === 'object' || typeof component === 'function') ? component : null;
    }

    function hasBs5Toggle(element, name) {
        return element.getAttribute && element.getAttribute('data-bs-toggle') === name;
    }

    /* ---------------------------------------------------------------------
     * Tooltips
     * ------------------------------------------------------------------ */

    function destroyBootstrap3Tooltip(element) {
        var $element = $(element);

        // $.fn.tooltip of Bootstrap 3 stores its instance in the jQuery data key bs.tooltip.
        if ($.fn.tooltip && $element.data('bs.tooltip')) {
            $element.tooltip('destroy');
        }
    }

    function initBootstrap3Tooltip(element) {
        var $element = $(element);

        if (!$.fn.tooltip || $element.data('bs.tooltip')) {
            return;
        }

        var title = $element.attr('title');

        if (!title) {
            return;
        }

        $element.tooltip({
            container: 'body',
            placement: $element.attr('data-placement') || $element.attr('data-bs-placement') || 'top',
            html: true
        });
    }

    function initBootstrap5Tooltip(element) {
        var tooltip = bs5Component('Tooltip');

        // bootstrap.bundle.min.js is not loaded on this page: fall back to the OpenCart 3
        // plugin instead of leaving the hint dead.
        if (!tooltip) {
            initBootstrap3Tooltip(element);
            return;
        }

        // getInstance() keeps repeated calls (ajaxStop, tab switches) idempotent.
        if (tooltip.getInstance && tooltip.getInstance(element)) {
            return;
        }

        if (!element.getAttribute('title') && !element.getAttribute('data-bs-title')) {
            return;
        }

        // Bootstrap 5 never initializes tooltips from data-attributes on its own,
        // so every [data-bs-toggle="tooltip"] has to be constructed explicitly here.
        new tooltip(element, {
            container: 'body',
            html: true,
            placement: element.getAttribute('data-bs-placement') || element.getAttribute('data-placement') || 'top',
            trigger: 'hover focus'
        });
    }

    function initTooltips(root) {
        var $root = $(root || document);

        // Bootstrap 5 wins on every element rendered with data-bs-toggle="tooltip".
        $root.find('[data-bs-toggle="tooltip"]').each(function () {
            destroyBootstrap3Tooltip(this);
            initBootstrap5Tooltip(this);
        });

        // Legacy elements without a Bootstrap 5 counterpart keep the OpenCart behavior.
        $root.find('[data-toggle="tooltip"]').each(function () {
            if (hasBs5Toggle(this, 'tooltip')) {
                return;
            }

            initBootstrap3Tooltip(this);
        });
    }

    /* ---------------------------------------------------------------------
     * Header dropdown (Bootstrap 3 markup, Bootstrap 5 CSS)
     * ------------------------------------------------------------------ */

    function initHeaderDropdown() {
        $(document).on('click', '#header .dropdown-toggle', function (event) {
            // A native Bootstrap 5 dropdown manages itself.
            if (hasBs5Toggle(this, 'dropdown')) {
                return;
            }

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
    }

    /* ---------------------------------------------------------------------
     * Tabs fallback
     * ------------------------------------------------------------------ */

    function initTabFallback() {
        if (bs5Component('Tab')) {
            return;
        }

        $(document).on('click', '[data-bs-toggle="tab"], [data-bs-toggle="pill"]', function (event) {
            var target = this.getAttribute('data-bs-target') || this.getAttribute('href');

            if (!target || target.charAt(0) !== '#') {
                return;
            }

            var $pane = $(target);

            if (!$pane.length) {
                return;
            }

            event.preventDefault();

            var $trigger = $(this);
            var $nav = $trigger.closest('.nav, .list-group');

            // Reset the whole trigger group, not only the clicked item.
            $nav.find('[data-bs-toggle="tab"], [data-bs-toggle="pill"]').each(function () {
                $(this).removeClass('active').attr('aria-selected', 'false');
            });

            $trigger.addClass('active').attr('aria-selected', 'true');

            $pane.parent('.tab-content').children('.tab-pane').each(function () {
                $(this).removeClass('active show');
            });

            $pane.addClass('active show');

            // Bootstrap 5 fires this event too, so module code can listen regardless of who wins.
            $(document).trigger('xd:tab-shown', [$trigger, $pane]);
        });
    }

    $(function () {
        // Tooltips rendered by Bootstrap 5 read the title attribute as html when asked to;
        // language strings are safe, so the default is relaxed once for the whole admin page.
        var tooltip = bs5Component('Tooltip');

        if (tooltip && tooltip.Default) {
            tooltip.Default.html = true;
            tooltip.Default.container = 'body';
        }

        initTooltips();
        initHeaderDropdown();
        initTabFallback();

        // Content injected by OpenCart ajax requests (image manager, pagination, ...).
        $(document).ajaxStop(function () {
            initTooltips();
        });
    });
})(window, document, window.jQuery);
