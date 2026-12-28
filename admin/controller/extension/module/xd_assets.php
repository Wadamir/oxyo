<?php

/**
 * Shared asset loader for the XD modules (Bootstrap 5 + Tabler inside the OpenCart 3 shell).
 *
 * The admin shell stays on Bootstrap 3 / jQuery; only the module output uses Bootstrap 5.
 * Keeping the asset list in one place guarantees the same load order on every XD page:
 *
 *   styles : tabler -> vendors -> icons (Bootstrap Icons) -> (legacy jQuery plugins) -> xd overrides -> module css
 *   scripts: bootstrap.bundle (BS5 JS) -> (legacy jQuery plugins) -> xd_bootstrap5 bridge -> module js
 *
 * Usage (plain require, nothing is registered in the OpenCart autoloader):
 *
 *   require_once(DIR_APPLICATION . 'controller/extension/module/xd_assets.php');
 *   XdAssets::register($this->document, array(
 *       'colorpicker' => true,                       // legacy jQuery colorpicker (review / before_after)
 *       'styles'      => array('view/javascript/.../xd_review.css'),
 *       'scripts'     => array('view/javascript/.../xd_review.js'),
 *   ));
 */
class XdAssets
{
    /**
     * @param object $document OpenCart Document instance ($this->document)
     * @param array  $options  bundle, vendors, colorpicker, styles, scripts, skip
     */
    public static function register($document, array $options = array())
    {
        $options = array_merge(array(
            'bundle'      => true,
            'vendors'     => true,
            'icons'       => true,
            'tabler_icons' => false,
            'colorpicker' => false,
            'styles'      => array(),
            'scripts'     => array(),
            'skip'        => array(),
        ), $options);

        $styles = array(
            'tabler'      => 'view/javascript/xd_modules/css/tabler.min.css',
            'vendors'     => 'view/javascript/xd_modules/css/tabler-vendors.min.css',
            // Единственный разрешённый набор иконок в XD-модулях — Bootstrap Icons.
            // Локальная копия: шрифт лежит в view/javascript/xd_modules/css/fonts/.
            'icons'        => 'view/javascript/xd_modules/css/bootstrap-icons.min.css',
            // Legacy-набор Tabler Icons: только для старых страниц, новым модулям не нужен.
            'tabler_icons' => 'view/javascript/xd_modules/css/tabler-icons.min.css',
            'colorpicker'  => 'view/javascript/oxyo/css/bootstrap-colorpicker.min.css',
            'variables'   => 'view/javascript/xd_modules/css/xd_variables.css',
            'bootstrap5'  => 'view/javascript/xd_modules/css/xd_bootstrap5.css',
        );

        $skip = (array)$options['skip'];

        foreach ($styles as $key => $file) {
            if (in_array($key, $skip, true)) {
                continue;
            }

            if ($key === 'vendors' && !$options['vendors']) {
                continue;
            }

            if ($key === 'icons' && !$options['icons']) {
                continue;
            }

            if ($key === 'tabler_icons' && !$options['tabler_icons']) {
                continue;
            }

            if ($key === 'colorpicker' && !$options['colorpicker']) {
                continue;
            }

            $document->addStyle($file);
        }

        // Module stylesheets are always last so they win over Bootstrap 5 / Tabler defaults.
        foreach ((array)$options['styles'] as $file) {
            $document->addStyle($file);
        }

        if ($options['bundle']) {
            $document->addScript('view/javascript/xd_modules/js/bootstrap.bundle.min.js');
        }

        if ($options['colorpicker']) {
            $document->addScript('view/javascript/oxyo/js/bootstrap-colorpicker.min.js');
        }

        $document->addScript('view/javascript/xd_modules/js/xd_bootstrap5.js');

        foreach ((array)$options['scripts'] as $file) {
            $document->addScript($file);
        }
    }
}
