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
 *  4. Legacy API - Bootstrap 5 replaces $.fn.popover/$.fn.tooltip for the whole admin page,
 *                  but common.js (Image Manager) and filemanager.twig still use the
 *                  Bootstrap 3 calls popover('destroy') / data-dismiss="modal".
 *                  Those are bridged back to Bootstrap 5 here, so the OpenCart 3 core
 *                  keeps working without touching it.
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

            // bootstrap.bundle.min.js already replaced $.fn.tooltip, so the "Bootstrap 3"
            // path would instantiate Bootstrap 5 anyway - call it explicitly to stay idempotent.
            if (bs5Component('Tooltip')) {
                initBootstrap5Tooltip(this);
                return;
            }

            initBootstrap3Tooltip(this);
        });
    }

    /* ---------------------------------------------------------------------
     * Legacy Bootstrap 3 jQuery API (OpenCart 3 core: common.js, filemanager.twig)
     * ------------------------------------------------------------------ */

    var LEGACY_PLUGINS = {
        popover: 'Popover',
        tooltip: 'Tooltip',
        modal: 'Modal'
    };

    var LEGACY_BRIDGED = {};

    function legacyDataKey(name) {
        return 'bs.' + name;
    }

    // Bootstrap 5 keeps its instances in its own Data registry, the Bootstrap 3 plugin used
    // the jQuery data cache. Both are checked, but the component registry always wins so a
    // disposed instance mirrored in jQuery data is never reused.
    function legacyInstance(component, element, name) {
        var instance = null;

        if (component && component.getInstance) {
            instance = component.getInstance(element);
        }

        if (!instance) {
            instance = $(element).data(legacyDataKey(name));
        }

        return instance || null;
    }

    function legacyDispose(component, element, name) {
        var instance = legacyInstance(component, element, name);

        if (instance && typeof instance.dispose === 'function') {
            instance.dispose();
        } else if (instance && typeof instance.destroy === 'function') {
            instance.destroy();
        }

        $(element).removeData(legacyDataKey(name));
    }

    /**
     * Installs a permanent legacy (Bootstrap 3) facade over $.fn[name].
     *
     * The plugin slot is redefined with a getter/setter, so no later assignment can remove
     * the bridge: bootstrap.bundle.min.js / tabler.min.js re-register their jQuery plugins
     * whenever they are loaded (or reloaded after ajax), and a plain assignment would
     * silently restore the broken popover('destroy') call in common.js.
     */
    function installLegacyBridge(name) {
        var componentKey = LEGACY_PLUGINS[name];

        if (!componentKey || LEGACY_BRIDGED[name] || !$.fn) {
            return;
        }

        LEGACY_BRIDGED[name] = true;

        // Whatever lives on $.fn[name] right now: the Bootstrap 5 jQuery interface,
        // the original Bootstrap 3 plugin or nothing at all.
        var state = {
            delegate: typeof $.fn[name] === 'function' ? $.fn[name] : null
        };

        var legacyCreate = function (element, config) {
            var component = bs5Component(componentKey);

            if (!component) {
                return null;
            }

            var instance = new component(element, config || {});

            $(element).data(legacyDataKey(name), instance);

            return instance;
        };

        // Used only when the Bootstrap 5 jQuery interface is missing entirely
        // (e.g. a build without the jQuery plugins): talk to the component directly.
        var legacyInvoke = function (elements, config, args) {
            return elements.each(function () {
                var component = bs5Component(componentKey);

                if (!component) {
                    return;
                }

                if (typeof config === 'string') {
                    var instance = legacyInstance(component, this, name);

                    if (!instance) {
                        instance = legacyCreate(this, {});
                    }

                    if (instance && typeof instance[config] === 'function') {
                        instance[config].apply(instance, args || []);
                    }

                    return;
                }

                legacyDispose(component, this, name);
                legacyCreate(this, typeof config === 'object' && config ? config : {});
            });
        };

        var wrapper = function (config) {
            var component = bs5Component(componentKey);
            var self = this;
            var args = Array.prototype.slice.call(arguments, 1);
            var result;

            // No Bootstrap 5 on this page: the OpenCart 3 plugin owns the element.
            if (!component) {
                return typeof state.delegate === 'function' ? state.delegate.apply(self, arguments) : self;
            }

            // Bootstrap 3 exposes 'destroy', Bootstrap 5 names the same method 'dispose'.
            // common.js calls popover('destroy') before every image thumbnail click.
            if (config === 'destroy' || config === 'dispose') {
                return self.each(function () {
                    legacyDispose(component, this, name);
                });
            }

            if (typeof state.delegate === 'function') {
                result = state.delegate.apply(self, arguments);
            } else {
                result = legacyInvoke(self, config, args);
            }

            // common.js checks $element.data('bs.popover') to know that a popover is already
            // open, so the Bootstrap 5 instance is mirrored into the jQuery data cache.
            if (typeof config !== 'string') {
                self.each(function () {
                    var instance = legacyInstance(component, this, name);

                    if (instance) {
                        $(this).data(legacyDataKey(name), instance);
                    }
                });
            }

            return result === undefined ? self : result;
        };

        wrapper.__xdLegacyBridge = true;

        try {
            Object.defineProperty($.fn, name, {
                configurable: true,
                enumerable: true,
                get: function () {
                    return wrapper;
                },
                set: function (plugin) {
                    // Ignore the bridge itself and empty assignments; everything else becomes
                    // the new delegate (usually the Bootstrap 5 jQuery interface).
                    if (!plugin || plugin.__xdLegacyBridge) {
                        return;
                    }

                    state.delegate = plugin;
                }
            });
        } catch (error) {
            // Engines without a configurable $.fn: plain assignment, best effort.
            $.fn[name] = wrapper;
        }
    }

    function installLegacyBridges() {
        installLegacyBridge('popover');
        installLegacyBridge('tooltip');
        installLegacyBridge('modal');
    }

    function initLegacyDismiss() {
        // OpenCart 3 templates still use data-dismiss="modal", Bootstrap 5 only knows
        // data-bs-dismiss, otherwise the File Manager close button stays dead.
        $(document).on('click', '[data-dismiss="modal"]', function (event) {
            if (this.getAttribute('data-bs-dismiss')) {
                return;
            }

            event.preventDefault();

            var $modal = $(this).closest('.modal');

            if (!$modal.length) {
                return;
            }

            var modal = bs5Component('Modal');
            var instance = modal && modal.getInstance ? modal.getInstance($modal[0]) : null;

            if (instance) {
                instance.hide();

                return;
            }

            $modal.removeClass('show').hide();
            $('body').removeClass('modal-open').find('.modal-backdrop').remove();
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

    // Runs immediately and stays in place: the bridge has to exist before the first Image
    // Manager click, and the getter/setter installed here survives later re-registrations of
    // $.fn.popover / $.fn.tooltip / $.fn.modal by bootstrap.bundle.min.js or tabler.min.js.
    installLegacyBridges();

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
        initLegacyDismiss();

        // Content injected by OpenCart ajax requests (image manager, pagination, ...).
        $(document).ajaxStop(function () {
            initTooltips();
        });
    });
})(window, document, window.jQuery);
