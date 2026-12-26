<?php
class ControllerExtensionOxyoOxyo extends Controller
{

    private $error = array();
    private $store_id = 0;
    private $settings = null;
    private $enableConvertImagesLog = true;
    private $enableConvertImagesStream = false;
    private $convertImagesProgress = array();

    public function index()
    {
        $model_module_load = 'setting/module';
        $model_module_path = 'model_setting_module';
        $token_prefix = 'user_token';

        // Set store id first (cast once here: it is reused in every query,
        // cache key and redirect below, so it must never stay a raw string).
        if (isset($this->request->get['store_id'])) {
            $data['store_id'] = (int)$this->request->get['store_id'];
        } else if (isset($this->request->post['store_id'])) {
            $data['store_id'] = (int)$this->request->post['store_id'];
        } else {
            $data['store_id'] = 0;
        }

        $this->store_id = $data['store_id'];

        // Check if import demo store
        if (isset($this->request->get['import_demo']) && ($this->request->server['REQUEST_METHOD'] != 'POST') && $this->validate()) {
            $this->load->model('extension/oxyo/demo_stores/' . $this->request->get['import_demo'] . '/installer');
            $selected_store = $this->request->get['import_demo'];
            $path = 'model_extension_oxyo_demo_stores_' . $selected_store . '_installer';
            $this->$path->demoSetup();
        }

        $this->document->addStyle('view/javascript/oxyo/oxyo_panel.css');
        $this->document->addScript('view/javascript/oxyo/js/bootstrap-colorpicker.min.js');
        $this->document->addStyle('view/javascript/oxyo/css/bootstrap-colorpicker.min.css');
        $this->document->addStyle('view/javascript/oxyo/icons_list/fonts/style.css');

        $this->load->language('oxyo/oxyo');

        $this->load->model('setting/setting');
        $this->load->model('extension/oxyo/oxyo');

        $this->load->model('localisation/language');

        $data['languages'] = $this->model_localisation_language->getLanguages();

        $data['text_confirm'] = $this->language->get('text_confirm');

        $this->document->setTitle($this->language->get('heading_title'));

        $data['breadcrumbs'] = array();

        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', $token_prefix . '=' . $this->session->data[$token_prefix], true)
        );

        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('extension/oxyo/oxyo', $token_prefix . '=' . $this->session->data[$token_prefix], true)
        );

        $data['token'] = $this->session->data[$token_prefix];

        // Success and Warning messages
        if (isset($this->error['warning'])) {
            $data['error_warning'] = $this->error['warning'];
        } else {
            $data['error_warning'] = '';
        }

        if (isset($this->session->data['success'])) {
            $data['success'] = $this->session->data['success'];
            unset($this->session->data['success']);
        } else {
            $data['success'] = '';
        }

        // Language strings
        $data['button_add'] = $this->language->get('button_add');
        $data['button_remove'] = $this->language->get('button_remove');
        $data['error_permission'] = $this->language->get('error_permission');

        $data['text_yes'] = $this->language->get('text_yes');
        $data['text_no'] = $this->language->get('text_no');
        $data['text_off'] = $this->language->get('text_off');
        $data['text_on'] = $this->language->get('text_on');

        $data['text_select'] = $this->language->get('text_select');
        $data['text_none'] = $this->language->get('text_none');

        $data['text_show_in_header'] = $this->language->get('text_show_in_header');
        $data['text_show_in_footer'] = $this->language->get('text_show_in_footer');

        // Data strings
        $data['oxyo_theme_version'] = $this->getConfig('oxyo_theme_version');
        $data['theme_default_directory'] = $this->getConfig('theme_default_directory');

        // List Mega Menu Modules
        $this->load->model($model_module_load);
        $data['menu_modules'] = array();
        $menu_modules = $this->$model_module_path->getModulesByCode('oxyo_megamenu');
        foreach ($menu_modules as $menu_module) {
            $data['menu_modules'][] = array(
                'name' => strip_tags($menu_module['name']),
                'module_id' => $menu_module['module_id']
            );
        }

        // Attribute_groups for product pages tab
        $this->load->model('catalog/attribute_group');
        $data['attribute_groups'] = $this->model_catalog_attribute_group->getAttributeGroups();

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
            // var_dump($this->request->post['settings']['oxyo']);
            // exit;
            // Added to delete oxyo fonts from database when they are completely deleted
            if (empty($this->request->post['settings']['oxyo']['oxyo_fonts'])) {
                $this->request->post['settings']['oxyo']['oxyo_fonts'] = array();
            }
            // Added to delete oxyo footer columns from database when they are completely deleted
            if (empty($this->request->post['settings']['oxyo']['oxyo_footer_columns'])) {
                $this->request->post['settings']['oxyo']['oxyo_footer_columns'] = array();
            }
            // Added to delete oxyo header links from database when they are completely deleted
            if (empty($this->request->post['settings']['oxyo']['oxyo_links'])) {
                $this->request->post['settings']['oxyo']['oxyo_links'] = array();
            }
            // Dadata accounts are stored as a serialized array: normalize before the
            // generic save loop below so that a non-array POST value (or a missing
            // key after all accounts were removed) is never written as a scalar.
            if (
                !isset($this->request->post['settings']['oxyo']['oxyo_dadata_accounts'])
                || !is_array($this->request->post['settings']['oxyo']['oxyo_dadata_accounts'])
            ) {
                $this->request->post['settings']['oxyo']['oxyo_dadata_accounts'] = array();
            }

            // Contact details are stored under the core 'config' code. The core
            // editSettingValue() only runs an UPDATE, so the value is silently lost
            // when the row does not exist yet for this store (fresh store, value
            // never saved). saveSettingValue() always rewrites the exact
            // store_id/code/key row, so the value is never dropped.
            $contact_settings = array(
                'main_phone' => 'config_telephone',
                'main_email' => 'config_email',
                'main_address' => 'config_address',
                'working_hours' => 'config_open'
            );

            foreach ($contact_settings as $post_key => $config_key) {
                if (empty($this->request->post['settings']['oxyo'][$post_key])) {
                    continue;
                }

                $contact_value = $this->request->post['settings']['oxyo'][$post_key];

                if (!is_string($contact_value)) {
                    continue;
                }

                $this->model_extension_oxyo_oxyo->saveSettingValue('config', $config_key, $contact_value, $data['store_id']);
            }

            // Every settings key (arrays included) is written by the single loop
            // below through saveSettingValue(), so there is only one write path.
            if (isset($this->request->post['settings']) && is_array($this->request->post['settings'])) {
                foreach ($this->request->post['settings'] as $code => $setting_data) {
                    if (!is_array($setting_data)) {
                        continue;
                    }

                    foreach ($setting_data as $key => $value) {
                        // The row is always rewritten for this exact code/key pair, so the
                        // value is never lost when the same key exists under another code.
                        $this->model_extension_oxyo_oxyo->saveSettingValue($code, $key, $value, $data['store_id']);
                    }
                }
            }

            $this->session->data['success'] = $this->language->get('text_success');

            $this->cache->delete('oxyo_mandatory_css_store_' . $data['store_id']);
            $this->cache->delete('oxyo_styles_cache_store_' . $data['store_id']);
            $this->cache->delete('oxyo_fonts_cache_store_' . $data['store_id']);

            // Bump the assets version: the storefront cache keys contain it, so all
            // generated CSS/fonts are regenerated even when the cache adapter cannot
            // delete keys by prefix or the old keys survived a partial cleanup.
            $this->model_setting_setting->editSetting('oxyo_assets_version', array('oxyo_assets_version' => time()), $data['store_id']);

            $this->response->redirect($this->url->link('extension/oxyo/oxyo', $token_prefix . '=' . $this->session->data[$token_prefix] . '&store_id=' . (int) $data['store_id'], true));
        }

        // Fonts
        $oxyo_fonts_database = $this->getConfig('oxyo_fonts');

        // The settings form submits fonts as settings[oxyo][oxyo_fonts]; the flat
        // oxyo_fonts key is kept for backward compatibility with external callers.
        if (isset($this->request->post['settings']['oxyo']['oxyo_fonts']) && is_array($this->request->post['settings']['oxyo']['oxyo_fonts'])) {
            $oxyo_fonts = $this->request->post['settings']['oxyo']['oxyo_fonts'];
        } elseif (isset($this->request->post['oxyo_fonts']) && is_array($this->request->post['oxyo_fonts'])) {
            $oxyo_fonts = $this->request->post['oxyo_fonts'];
        } elseif (!empty($oxyo_fonts_database) && is_array($oxyo_fonts_database)) {
            $oxyo_fonts = $oxyo_fonts_database;
        } else {
            $oxyo_fonts = array();
        }

        $data['oxyo_fonts'] = array();

        foreach ($oxyo_fonts as $oxyo_font) {
            if (!is_array($oxyo_font)) {
                continue;
            }

            $data['oxyo_fonts'][] = array(
                'import' => isset($oxyo_font['import']) ? $oxyo_font['import'] : '',
                'name' => isset($oxyo_font['name']) ? $oxyo_font['name'] : ''
            );
        }

        // System Fonts //
        $data['system_fonts'] = array(
            "Arial, Helvetica Neue, Helvetica, sans-serif" => "Arial",
            "Comic Sans MS, Comic Sans MS, cursive" => "Comic sans",
            "Courier New, Courier New, monospace" => "Courier New",
            "Georgia, Times, Times New Roman, serif" => "Georgia",
            "Impact, Charcoal, sans-serif" => "Impact",
            "Lucida Sans Typewriter, Lucida Console, Monaco, Bitstream Vera Sans Mono, monospace" => "Lucida Sans Typewriter",
            "Palatino, Palatino Linotype, Palatino LT STD, Book Antiqua, Georgia, serif" => "Palatino Linotype",
            "Tahoma, Verdana, Segoe, sans-serif" => "Tahoma",
            "Times New Roman, Times, Baskerville, Georgia, serif" => "Times New Roman",
            "Trebuchet MS, Lucida Grande, Lucida Sans Unicode, Lucida Sans, Tahoma, sans-serif" => "Trebuchet",
            "Verdana, Geneva, sans-serif" => "Verdana"
        );


        // Images
        $this->load->model('tool/image');

        // The settings form submits images as settings[oxyo][<key>]; the flat
        // post keys are kept for backward compatibility with external callers.
        $image_thumbs = array(
            'popup_thumb' => 'oxyo_popup_note_img',
            'bc_thumb' => 'oxyo_bc_bg_img',
            'body_thumb' => 'oxyo_body_bg_img',
            'payment_thumb' => 'oxyo_payment_img'
        );

        foreach ($image_thumbs as $thumb_key => $image_key) {
            if (isset($this->request->post['settings']['oxyo'][$image_key])) {
                $posted_image = $this->request->post['settings']['oxyo'][$image_key];
            } elseif (isset($this->request->post[$image_key])) {
                $posted_image = $this->request->post[$image_key];
            } else {
                $posted_image = '';
            }

            if (!is_string($posted_image)) {
                $posted_image = '';
            }

            $stored_image = $this->getConfig($image_key);

            if ($posted_image && is_file(DIR_IMAGE . $posted_image)) {
                $data[$thumb_key] = $this->model_tool_image->resize($posted_image, 100, 100);
            } elseif ($stored_image && is_file(DIR_IMAGE . $stored_image)) {
                $data[$thumb_key] = $this->model_tool_image->resize($stored_image, 100, 100);
            } else {
                $data[$thumb_key] = $this->model_tool_image->resize('no_image.png', 100, 100);
            }

            // Keep the rendered value in sync with the submitted one so the form
            // re-renders the user's input after a validation error.
            if ($posted_image) {
                $data[$image_key] = $posted_image;
            }
        }

        $footer_block_1_bg_image = $this->getConfig('footer_block_1_bg_image');
        $posted_footer_block_1_bg_image = isset($this->request->post['settings']['oxyo']['footer_block_1_bg_image'])
            ? $this->request->post['settings']['oxyo']['footer_block_1_bg_image']
            : '';
        if ($posted_footer_block_1_bg_image && is_file(DIR_IMAGE . $posted_footer_block_1_bg_image)) {
            $data['footer_block_1_bg_thumb'] = $this->model_tool_image->resize($posted_footer_block_1_bg_image, 100, 100);
            $data['footer_block_1_bg_image'] = $posted_footer_block_1_bg_image;
        } elseif ($footer_block_1_bg_image && is_file(DIR_IMAGE . $footer_block_1_bg_image)) {
            $data['footer_block_1_bg_thumb'] = $this->model_tool_image->resize($footer_block_1_bg_image, 100, 100);
            $data['footer_block_1_bg_image'] = $footer_block_1_bg_image;
        } else {
            $data['footer_block_1_bg_thumb'] = $this->model_tool_image->resize('no_image.png', 100, 100);
            $data['footer_block_1_bg_image'] = '';
        }

        $data['placeholder'] = $this->model_tool_image->resize('no_image.png', 100, 100);

        // Informations for contact form
        $this->load->model('catalog/information');
        $data['informations'] = $this->model_catalog_information->getInformations();

        // Variables
        $codes = array();

        $codes['config'] = array(
            'config_theme'
        );

        $codes['theme_default'] = array(
            'theme_default_directory',
            'theme_default_product_limit',
            'theme_default_product_description_length',
            'theme_default_image_category_width',
            'theme_default_image_category_height',
            'theme_default_image_thumb_width',
            'theme_default_image_thumb_height',
            'theme_default_image_popup_width',
            'theme_default_image_popup_height',
            'theme_default_image_product_width',
            'theme_default_image_product_height',
            'theme_default_image_additional_width',
            'theme_default_image_additional_height',
            'theme_default_image_related_width',
            'theme_default_image_related_height',
            'theme_default_image_compare_width',
            'theme_default_image_compare_height',
            'theme_default_image_wishlist_width',
            'theme_default_image_wishlist_height',
            'theme_default_image_cart_width',
            'theme_default_image_cart_height',
            'theme_default_image_location_width',
            'theme_default_image_location_height',
        );

        $codes['oxyo_version'] = array(
            'oxyo_theme_version'
        );

        $codes['oxyo'] = array(
            'oxyo_header',
            'use_custom_links',
            'oxyo_list_style',
            'oxyo_promo',
            'primary_menu',
            'secondary_menu',
            'oxyo_links',
            'oxyo_promo2',
            'top_line_style',
            'top_line_width',
            'top_line_height',
            'main_header_width',
            'main_header_height',
            'main_header_height_mobile',
            'main_header_height_sticky',
            'menu_height_normal',
            'menu_height_sticky',
            'logo_maxwidth',
            'main_menu_align',
            'header_login',
            'header_search',
            'oxyo_breadcrumbs_full_path',
            'oxyo_titles_listings',
            'oxyo_titles_product',
            'oxyo_titles_account',
            'oxyo_titles_checkout',
            'oxyo_titles_contact',
            'oxyo_titles_blog',
            'oxyo_titles_default',
            'oxyo_back_btn',
            'product_layout',
            'meta_description_status',
            'oxyo_hover_zoom',
            'full_width_tabs',
            'product_tabs_style',
            'oxyo_share_btn',
            'catalog_mode',
            'oxyo_cart_action',
            'buyoneclick_status',
            'wb_status',
            'wishlist_status',
            'oxyo_wishlist_action',
            'compare_status',
            'oxyo_compare_action',
            'quickview_status',
            'ex_tax_status',
            'countdown_status',
            'items_mobile_fw',
            'category_thumb_status',
            'category_subs_status',
            'oxyo_subs_grid',
            'oxyo_prod_grid',
            'newlabel_status',
            'stock_badge_status',
            'salebadge_status',
            'contact_block_title',
            'contact_block',
            'contact_form',
            'contact_agree_status',
            'oxyo_map_style',
            'oxyo_map_lon',
            'oxyo_map_lat',
            'oxyo_map_api',
            'oxyo_yandex_map',
            'oxyo_yandex_scheme',
            'product_question_status',
            'questions_per_page',
            'questions_new_status',
            'oxyo_rel_prod_grid',
            'product_page_countdown',
            'oxyo_cut_names',
            'overwrite_footer_links',
            'footer_block_1',
            'footer_block_1_bg_image',
            'footer_block_1_display',
            'footer_block_1_full_width',
            'footer_block_1_content_full_width',
            'footer_block_2',
            'footer_infoline_1',
            'footer_infoline_2',
            'footer_infoline_3',
            'oxyo_payment_img',
            'footer_block_title',
            'oxyo_footer_columns',
            'oxyo_copyright',
            'oxyo_popup_note_status',
            'oxyo_popup_note_once',
            'oxyo_popup_note_home',
            'oxyo_popup_note_img',
            'oxyo_popup_note_title',
            'oxyo_popup_note_block',
            'oxyo_popup_note_delay',
            'oxyo_popup_note_w',
            'oxyo_popup_note_h',
            'oxyo_popup_note_m',
            'oxyo_cookie_bar_status',
            'oxyo_cookie_bar_url',
            'oxyo_top_promo_status',
            'oxyo_top_promo_width',
            'oxyo_top_promo_close',
            'oxyo_top_promo_align',
            'oxyo_top_promo_text',
            'oxyo_design_status',
            'oxyo_primary_accent_color',
            'oxyo_top_note_bg',
            'oxyo_top_note_color',
            'oxyo_top_line_bg',
            'oxyo_top_line_color',
            'oxyo_header_bg',
            'oxyo_header_color',
            'oxyo_header_accent',
            'oxyo_header_menu_bg',
            'oxyo_header_menu_color',
            'oxyo_header_menu_accent',
            'oxyo_search_scheme',
            'oxyo_vertical_menu_bg',
            'oxyo_vertical_menu_bg_hover',
            'oxyo_menutag_sale_bg',
            'oxyo_menutag_new_bg',
            'oxyo_bc_color',
            'oxyo_bc_bg_color',
            'oxyo_bc_bg_img',
            'oxyo_bc_bg_img_pos',
            'oxyo_bc_bg_img_repeat',
            'oxyo_bc_bg_img_size',
            'oxyo_bc_bg_img_att',
            'oxyo_body_bg_color',
            'oxyo_body_bg_img',
            'oxyo_body_bg_img_pos',
            'oxyo_body_bg_img_repeat',
            'oxyo_body_bg_img_size',
            'oxyo_body_bg_img_att',
            'oxyo_product_tab_bg',
            'oxyo_default_btn_bg',
            'oxyo_default_btn_color',
            'oxyo_default_btn_bg_hover',
            'oxyo_default_btn_color_hover',
            'oxyo_contrast_btn_bg',
            'oxyo_salebadge_bg',
            'oxyo_salebadge_color',
            'oxyo_newbadge_bg',
            'oxyo_newbadge_color',
            'oxyo_price_color',
            'oxyo_footer_bg',
            'oxyo_footer_color',
            'oxyo_footer_h5_sep',
            'oxyo_sticky_columns',
            'oxyo_sticky_columns_offset',
            'oxyo_main_layout',
            'oxyo_content_width',
            'oxyo_cart_icon',
            'oxyo_typo_status',
            'oxyo_fonts',
            'body_font_fam',
            'body_font_italic_status',
            'body_font_bold_weight',
            'contrast_font_fam',
            'body_font_size_16',
            'body_font_size_15',
            'body_font_size_14',
            'body_font_size_13',
            'body_font_size_12',
            'headings_fam',
            'headings_weight',
            'headings_size_sm',
            'headings_size_lg',
            'h1_inline_fam',
            'h1_inline_size',
            'h1_inline_weight',
            'h1_inline_trans',
            'h1_inline_ls',
            'h1_breadcrumb_fam',
            'h1_breadcrumb_size',
            'h1_breadcrumb_weight',
            'h1_breadcrumb_trans',
            'h1_breadcrumb_ls',
            'widget_sm_fam',
            'widget_sm_size',
            'widget_sm_weight',
            'widget_sm_trans',
            'widget_sm_ls',
            'widget_lg_fam',
            'widget_lg_size',
            'widget_lg_weight',
            'widget_lg_trans',
            'widget_lg_ls',
            'menu_font_fam',
            'menu_font_size',
            'menu_font_weight',
            'menu_font_trans',
            'menu_font_ls',
            'oxyo_sticky_header',
            'oxyo_home_overlay_header',
            'oxyo_widget_title_style',
            'quickview_popup_image_width',
            'quickview_popup_image_height',
            'subcat_image_width',
            'subcat_image_height',
            'oxyo_optimize_images',
            'oxyo_custom_css_status',
            'oxyo_custom_css',
            'oxyo_custom_js_status',
            'oxyo_custom_js',
            'oxyo_thumb_swap',
            'oxyo_price_update',
            'oxyo_sharing_style',
            // Stickers
            'sticker_sale',
            'sticker_new',
            // Attribute groups
            'oxyo_product_attribute_groups',
            // Dadata Integration
            'oxyo_dadata_accounts',
        );



        // Contacts
        $contacts = array(
            'main_phone',
            'max',
            'whatsapp',
            'telegram',
            'vkontakte',
            'callback',
            'main_email',
            'main_address',
            'directions',
            'working_hours',
            'instagram',
            'tiktok',
            'avito'
        );

        $templates = array(
            'header',
            'footer',
            'contact'
        );

        $display_points = array(
            'xs',
            'md',
            'lg',
            'xl'
        );

        foreach ($contacts as $contact) {
            $codes['oxyo'][] = $contact;
        }

        foreach ($contacts as $contact) {
            foreach ($templates as $template) {
                foreach ($display_points as $point) {
                    $codes['oxyo'][] = $contact . '_' . $template . '_' . $point;
                }
            }
        }



        foreach ($codes as $code => $variables) {
            foreach ($variables as $variable) {
                // oxyo_fonts is normalized separately in the Fonts block above.
                if ($variable === 'oxyo_fonts') {
                    continue;
                }

                // The settings form submits values as settings[<code>][<key>]; the
                // flat post keys are kept for backward compatibility with external
                // callers, so re-rendering after a validation error keeps the input.
                if (isset($this->request->post['settings'][$code][$variable])) {
                    $data[$variable] = $this->request->post['settings'][$code][$variable];
                } elseif (isset($this->request->post[$variable])) {
                    $data[$variable] = $this->request->post[$variable];
                } else {
                    $data[$variable] = $this->getConfig($variable);
                }
            }
        }

        // Initialize Dadata accounts with default empty array
        if (empty($data['oxyo_dadata_accounts']) || !is_array($data['oxyo_dadata_accounts'])) {
            $data['oxyo_dadata_accounts'] = array(
                array('email' => '', 'api_key' => '', 'secret_key' => ''),
                array('email' => '', 'api_key' => '', 'secret_key' => '')
            );
        }

        // var_dump($data['sticker_sale']);

        // Stickers
        // $data['oxyo']['sticker_sale'];

        // var_dump($this->request->post['main_phone']);
        // exit;

        // if (isset($this->request->post['main_phone'])) {
        //     $this->model_setting_setting->editSetting('config', array('config_telephone' => $this->request->post['oxyo']['main_phone']), $data['store_id']);
        // }

        // Footer links
        $oxyo_footer_columns = isset($data['oxyo_footer_columns']) && is_array($data['oxyo_footer_columns'])
            ? $data['oxyo_footer_columns']
            : array();
        $data['oxyo_footer_columns'] = array();
        if (!empty($oxyo_footer_columns)) {
            foreach ($oxyo_footer_columns as $oxyo_footer_column) {
                if (!is_array($oxyo_footer_column)) {
                    continue;
                }

                $links = array();
                $i = 0;
                if (isset($oxyo_footer_column['links']) && is_array($oxyo_footer_column['links'])) {
                    foreach ($oxyo_footer_column['links'] as $link) {
                        if (!is_array($link)) {
                            continue;
                        }

                        $link['sort'] = isset($link['sort']) ? (int)$link['sort'] : 0;
                        $links[$i] = $link;
                        $i++;
                    }
                    usort($links, function ($a, $b) {
                        return $a['sort'] - $b['sort'];
                    });
                }
                $data['oxyo_footer_columns'][] = array(
                    'title' => isset($oxyo_footer_column['title']) && is_array($oxyo_footer_column['title']) ? $oxyo_footer_column['title'] : array(),
                    'sort' => isset($oxyo_footer_column['sort']) ? (int)$oxyo_footer_column['sort'] : 0,
                    'links' => $links,
                );
            }
            usort($data['oxyo_footer_columns'], function ($a, $b) {
                return $a['sort'] - $b['sort'];
            });
        }

        // Header static links
        if (isset($data['oxyo_links']) && is_array($data['oxyo_links']) && !empty($data['oxyo_links'])) {
            foreach ($data['oxyo_links'] as $oxyo_links_index => $oxyo_link) {
                if (!is_array($oxyo_link)) {
                    unset($data['oxyo_links'][$oxyo_links_index]);
                    continue;
                }

                $data['oxyo_links'][$oxyo_links_index]['sort'] = isset($oxyo_link['sort']) ? (int)$oxyo_link['sort'] : 0;
            }

            usort($data['oxyo_links'], function ($a, $b) {
                return $a['sort'] - $b['sort'];
            });
        } else {
            $data['oxyo_links'] = array();
        }

        // Theme content start
        $data['heading_title'] = $this->language->get('heading_title');

        $data['button_save'] = $this->language->get('button_save');

        $data['text_disabled'] = $this->language->get('text_disabled');
        $data['text_enabled'] = $this->language->get('text_enabled');
        $data['button_convert_images_force'] = $this->language->get('button_convert_images_force');
        $data['text_convert_images_processing'] = $this->language->get('text_convert_images_processing');
        $data['text_confirm_convert_images'] = $this->language->get('text_confirm_convert_images');
        $data['text_convert_images_done'] = $this->language->get('text_convert_images_done');
        $data['text_convert_images_dry_run_done'] = $this->language->get('text_convert_images_dry_run_done');
        $data['text_convert_images_error'] = $this->language->get('text_convert_images_error');
        $data['text_convert_images_progress_title'] = $this->language->get('text_convert_images_progress_title');
        $data['text_convert_images_progress_started'] = $this->language->get('text_convert_images_progress_started');
        $data['text_convert_images_progress_done_prefix'] = $this->language->get('text_convert_images_progress_done_prefix');
        $data['text_convert_images_progress_error_prefix'] = $this->language->get('text_convert_images_progress_error_prefix');
        $data['text_convert_images_progress_warn_prefix'] = $this->language->get('text_convert_images_progress_warn_prefix');
        $data['text_convert_images_result_renamed'] = $this->language->get('text_convert_images_result_renamed');
        $data['text_convert_images_result_db_updates'] = $this->language->get('text_convert_images_result_db_updates');
        $data['text_convert_images_result_cache_removed'] = $this->language->get('text_convert_images_result_cache_removed');
        $data['text_convert_images_result_errors'] = $this->language->get('text_convert_images_result_errors');
        $data['entry_convert_images_dry_run'] = $this->language->get('entry_convert_images_dry_run');
        $data['entry_convert_images_log'] = $this->language->get('entry_convert_images_log');
        $data['text_footer_block_1_background_image'] = $this->language->get('text_footer_block_1_background_image');
        $data['text_footer_block_1_display'] = $this->language->get('text_footer_block_1_display');
        $data['text_footer_block_1_display_home'] = $this->language->get('text_footer_block_1_display_home');
        $data['text_footer_block_1_display_all'] = $this->language->get('text_footer_block_1_display_all');
        $data['text_footer_block_1_full_width'] = $this->language->get('text_footer_block_1_full_width');
        $data['text_footer_block_1_content_full_width'] = $this->language->get('text_footer_block_1_content_full_width');

        $data['action'] = $this->url->link('extension/oxyo/oxyo', $token_prefix . '=' . $this->session->data[$token_prefix], true);
        $data['action_convert_images'] = $this->url->link('extension/oxyo/oxyo/convertImageFilenames', $token_prefix . '=' . $this->session->data[$token_prefix] . '&store_id=' . (int)$data['store_id'], true);


        // Stores
        $data['stores'] = array();

        $data['stores'][] = array(
            'name' => 'Default',
            'href' => '',
            'store_id' => 0
        );

        $this->load->model('setting/store');
        $stores = $this->model_setting_store->getStores();

        foreach ($stores as $store) {
            $data['stores'][] = $store;
        }

        // One Click Installer
        $data['demo_import_url'] = $this->url->link('extension/oxyo/oxyo', $token_prefix . '=' . $this->session->data[$token_prefix] . '&import_demo=', true);

        $data['demos'] = array();
        $demos = glob(DIR_APPLICATION . 'model/extension/oxyo/demo_stores/*');
        if ($demos) {
            natsort($demos);
            foreach ($demos as $demo) {
                $data['demos'][] = array(
                    'demo_id' => basename($demo),
                    'name' => file_get_contents(DIR_APPLICATION . 'model/extension/oxyo/demo_stores/' . basename($demo) . '/name.txt')
                );
            }
        }

        // Fallback values for the first time
        if (is_null($this->getConfig('theme_default_directory'))) $data['theme_default_directory'] = 'default';
        if (is_null($this->getConfig('oxyo_header'))) $data['oxyo_header'] = 'header1';
        if (is_null($this->getConfig('top_line_style'))) $data['top_line_style'] = '1';
        if (is_null($this->getConfig('top_line_height'))) $data['top_line_height'] = '41';
        if (is_null($this->getConfig('main_header_height'))) $data['main_header_height'] = '104';
        if (is_null($this->getConfig('main_header_height_mobile'))) $data['main_header_height_mobile'] = '70';
        if (is_null($this->getConfig('main_header_height_sticky'))) $data['main_header_height_sticky'] = '70';
        if (is_null($this->getConfig('menu_height_normal'))) $data['menu_height_normal'] = '50';
        if (is_null($this->getConfig('menu_height_sticky'))) $data['menu_height_sticky'] = '47';
        if (is_null($this->getConfig('logo_maxwidth'))) $data['logo_maxwidth'] = '250';
        if (is_null($this->getConfig('oxyo_sticky_header'))) $data['oxyo_sticky_header'] = '1';
        if (is_null($this->getConfig('oxyo_home_overlay_header'))) $data['oxyo_home_overlay_header'] = '0';
        if (is_null($this->getConfig('header_login'))) $data['header_login'] = '1';
        if (is_null($this->getConfig('header_search'))) $data['header_search'] = '1';
        if (is_null($this->getConfig('primary_menu'))) $data['primary_menu'] = 'oc';
        if (is_null($this->getConfig('use_custom_links'))) $data['use_custom_links'] = '0';
        if (is_null($this->getConfig('oxyo_back_btn'))) $data['oxyo_back_btn'] = '0';
        if (is_null($this->getConfig('oxyo_hover_zoom'))) $data['oxyo_hover_zoom'] = '1';
        if (is_null($this->getConfig('meta_description_status'))) $data['meta_description_status'] = '1';
        if (is_null($this->getConfig('product_page_countdown'))) $data['product_page_countdown'] = '0';
        if (is_null($this->getConfig('oxyo_share_btn'))) $data['oxyo_share_btn'] = '1';
        if (is_null($this->getConfig('ex_tax_status'))) $data['ex_tax_status'] = '0';
        if (is_null($this->getConfig('product_question_status'))) $data['product_question_status'] = '0';
        if (is_null($this->getConfig('questions_new_status'))) $data['questions_new_status'] = '0';
        if (is_null($this->getConfig('oxyo_rel_prod_grid'))) $data['oxyo_rel_prod_grid'] = '4';
        if (is_null($this->getConfig('category_thumb_status'))) $data['category_thumb_status'] = '0';
        if (is_null($this->getConfig('category_subs_status'))) $data['category_subs_status'] = '1';
        if (is_null($this->getConfig('oxyo_subs_grid'))) $data['oxyo_subs_grid'] = '5';
        if (is_null($this->getConfig('oxyo_prod_grid'))) $data['oxyo_prod_grid'] = '3';
        if (is_null($this->getConfig('catalog_mode'))) $data['catalog_mode'] = '0';
        if (is_null($this->getConfig('oxyo_cut_names'))) $data['oxyo_cut_names'] = '1';
        if (is_null($this->getConfig('items_mobile_fw'))) $data['items_mobile_fw'] = '1';
        if (is_null($this->getConfig('quickview_status'))) $data['quickview_status'] = '1';
        if (is_null($this->getConfig('salebadge_status'))) $data['salebadge_status'] = '1';
        if (is_null($this->getConfig('stock_badge_status'))) $data['stock_badge_status'] = '1';
        if (is_null($this->getConfig('countdown_status'))) $data['countdown_status'] = '1';
        if (is_null($this->getConfig('buyoneclick_status'))) $data['buyoneclick_status'] = '0';
        if (is_null($this->getConfig('wb_status'))) $data['wb_status'] = '0';
        if (is_null($this->getConfig('wishlist_status'))) $data['wishlist_status'] = '1';
        if (is_null($this->getConfig('compare_status'))) $data['compare_status'] = '1';
        if (is_null($this->getConfig('overwrite_footer_links'))) $data['overwrite_footer_links'] = '0';
        if (is_null($this->getConfig('oxyo_top_promo_status'))) $data['oxyo_top_promo_status'] = '0';
        if (is_null($this->getConfig('oxyo_top_promo_close'))) $data['oxyo_top_promo_close'] = '0';
        if (is_null($this->getConfig('oxyo_cookie_bar_status'))) $data['oxyo_cookie_bar_status'] = '0';
        if (is_null($this->getConfig('oxyo_popup_note_status'))) $data['oxyo_popup_note_status'] = '0';
        if (is_null($this->getConfig('oxyo_popup_note_once'))) $data['oxyo_popup_note_once'] = '0';
        if (is_null($this->getConfig('oxyo_popup_note_home'))) $data['oxyo_popup_note_home'] = '0';
        if (is_null($this->getConfig('oxyo_popup_note_m'))) $data['oxyo_popup_note_m'] = '767';
        if (is_null($this->getConfig('oxyo_cart_icon'))) $data['oxyo_cart_icon'] = 'global-cart-basket';
        if (is_null($this->getConfig('oxyo_main_layout'))) $data['oxyo_main_layout'] = '0';
        if (is_null($this->getConfig('product_tabs_style'))) $data['product_tabs_style'] = 'nav-tabs-lg text-center';
        if (is_null($this->getConfig('oxyo_sticky_columns'))) $data['oxyo_sticky_columns'] = '1';
        if (is_null($this->getConfig('oxyo_design_status'))) $data['oxyo_design_status'] = '0';
        if (is_null($this->getConfig('oxyo_typo_status'))) $data['oxyo_typo_status'] = '0';
        if (is_null($this->getConfig('oxyo_custom_css_status'))) $data['oxyo_custom_css_status'] = '0';
        if (is_null($this->getConfig('oxyo_custom_js_status'))) $data['oxyo_custom_js_status'] = '0';
        if (is_null($this->getConfig('theme_default_product_limit'))) $data['theme_default_product_limit'] = '12';
        if (is_null($this->getConfig('body_font_italic_status'))) $data['body_font_italic_status'] = '1';
        if (is_null($this->getConfig('quickview_popup_image_width'))) $data['quickview_popup_image_width'] = '465';
        if (is_null($this->getConfig('quickview_popup_image_height'))) $data['quickview_popup_image_height'] = '590';
        if (is_null($this->getConfig('subcat_image_width'))) $data['subcat_image_width'] = '200';
        if (is_null($this->getConfig('subcat_image_height'))) $data['subcat_image_height'] = '264';
        if (is_null($this->getConfig('oxyo_optimize_images'))) $data['oxyo_optimize_images'] = '1';
        if (is_null($this->getConfig('oxyo_thumb_swap'))) $data['oxyo_thumb_swap'] = '1';
        if (is_null($this->getConfig('oxyo_price_update'))) $data['oxyo_price_update'] = '1';
        if (is_null($this->getConfig('oxyo_sharing_style'))) $data['oxyo_sharing_style'] = 'small';
        if (is_null($this->getConfig('contact_form'))) $data['contact_form'] = '1';

        // The theme version is only meaningfully "absent" when the key was never
        // saved; is_null() is used here to match the fallback block above and to
        // stay consistent with getConfig(), which returns null for a missing key.
        if (is_null($data['oxyo_theme_version']) || $data['oxyo_theme_version'] === '') {
            $data['theme_default_image_category_width'] = '335';
            $data['theme_default_image_category_height'] = '425';
            $data['theme_default_image_thumb_width'] = '406';
            $data['theme_default_image_thumb_height'] = '516';
            $data['theme_default_image_popup_width'] = '910';
            $data['theme_default_image_popup_height'] = '1155';
            $data['theme_default_image_product_width'] = '262';
            $data['theme_default_image_product_height'] = '334';
            $data['theme_default_image_additional_width'] = '130';
            $data['theme_default_image_additional_height'] = '165';
            $data['theme_default_image_related_width'] = '262';
            $data['theme_default_image_related_height'] = '334';
            $data['theme_default_image_compare_width'] = '130';
            $data['theme_default_image_compare_height'] = '165';
            $data['theme_default_image_wishlist_width'] = '55';
            $data['theme_default_image_wishlist_height'] = '70';
            $data['theme_default_image_cart_width'] = '100';
            $data['theme_default_image_cart_height'] = '127';
            $data['theme_default_image_location_width'] = '268';
            $data['theme_default_image_location_height'] = '50';
            $data['quickview_popup_image_width'] = '465';
            $data['quickview_popup_image_height'] = '590';
            $data['subcat_image_width'] = '200';
            $data['subcat_image_height'] = '264';
        }

        // Breadcrumbs
        $data['bc_titles'] = [
            'listings' => $this->language->get('bc_title_listings'),
            'product'  => $this->language->get('bc_title_product'),
            'account'  => $this->language->get('bc_title_account'),
            'checkout' => $this->language->get('bc_title_checkout'),
            'contact'  => $this->language->get('bc_title_contact'),
            'blog'     => $this->language->get('bc_title_blog'),
            'default'  => $this->language->get('bc_title_default'),
        ];

        $data['bc_tooltips'] = array(
            'listings' => $this->language->get('bc_tooltip_listings'),
            'product' => $this->language->get('bc_tooltip_product'),
            'account' => $this->language->get('bc_tooltip_account'),
            'checkout' => $this->language->get('bc_tooltip_checkout'),
            'contact' => $this->language->get('bc_tooltip_contact'),
            'blog' => $this->language->get('bc_tooltip_blog'),
            'default' => $this->language->get('bc_tooltip_default')
        );

        // Render page
        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/oxyo/oxyo', $data));
    }

    public function convertImageFilenames()
    {
        $this->load->language('oxyo/oxyo');

        if (isset($this->request->get['store_id'])) {
            $this->store_id = (int)$this->request->get['store_id'];
        }

        $json = array();
        $dry_run = !empty($this->request->post['dry_run']);
        $this->enableConvertImagesLog = !empty($this->request->post['enable_convert_log']);
        $this->enableConvertImagesStream = !empty($this->request->post['stream']);
        $this->convertImagesProgress = array();

        if ($this->enableConvertImagesStream) {
            $this->prepareConvertImagesStreamOutput();
        }

        $this->logConvertImages('Request started', array(
            'dry_run' => $dry_run ? 1 : 0,
            'enable_convert_log' => $this->enableConvertImagesLog ? 1 : 0,
            'enable_convert_stream' => $this->enableConvertImagesStream ? 1 : 0,
            'store_id' => (int)$this->store_id,
            'user_id' => isset($this->session->data['user_id']) ? (int)$this->session->data['user_id'] : 0
        ));

        if (!$this->user->hasPermission('modify', 'extension/oxyo/oxyo')) {
            $json['error'] = $this->language->get('error_permission');
            $this->logConvertImages('Permission denied', array('dry_run' => $dry_run ? 1 : 0));
        }

        if (!$json) {
            try {
                $result = $this->runBulkImageFilenameConversion($dry_run);
            } catch (\Throwable $exception) {
                $json['error'] = $this->language->get('text_convert_images_error');
                $json['progress'] = $this->convertImagesProgress;
                $this->logConvertImages('Unhandled exception', array(
                    'message' => $exception->getMessage(),
                    'file' => $exception->getFile(),
                    'line' => $exception->getLine()
                ));

                $this->finishConvertImagesResponse($json);
                return;
            }

            $json['success'] = $dry_run
                ? $this->language->get('text_convert_images_dry_run_done')
                : $this->language->get('text_convert_images_done');
            $json['renamed'] = $result['renamed'];
            $json['db_updates'] = $result['db_updates'];
            $json['cache_removed'] = $result['cache_removed'];
            $json['errors'] = $result['errors'];
            $json['dry_run'] = $dry_run ? 1 : 0;
            $json['progress'] = $this->convertImagesProgress;

            $this->logConvertImages('Request finished', array(
                'dry_run' => $dry_run ? 1 : 0,
                'renamed' => (int)$result['renamed'],
                'db_updates' => (int)$result['db_updates'],
                'cache_removed' => (int)$result['cache_removed'],
                'errors_count' => count($result['errors'])
            ));

            if (!empty($result['errors'])) {
                $this->logConvertImages('Request errors', array('errors' => $result['errors']));
            }
        }

        $this->finishConvertImagesResponse($json);
    }

    private function finishConvertImagesResponse(array $json)
    {
        if ($this->enableConvertImagesStream) {
            echo '__RESULT__ ' . json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
            @ob_flush();
            @flush();
            return;
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    private function prepareConvertImagesStreamOutput()
    {
        if (!headers_sent()) {
            $this->response->addHeader('Content-Type: text/plain; charset=utf-8');
            $this->response->addHeader('Cache-Control: no-cache, no-transform');
            $this->response->addHeader('X-Accel-Buffering: no');
        }

        while (ob_get_level() > 0) {
            @ob_end_flush();
        }

        @ini_set('output_buffering', 'off');
        @ini_set('zlib.output_compression', '0');
        @ob_implicit_flush(true);
    }

    private function runBulkImageFilenameConversion($dry_run = false)
    {
        $result = array(
            'renamed' => 0,
            'db_updates' => 0,
            'cache_removed' => 0,
            'errors' => array()
        );

        $source_root = rtrim(DIR_IMAGE, '/') . '/catalog';
        $mapping = array();
        $planned_renames = array();

        $this->logConvertImages('Step 1 started: scanning image files', array(
            'dry_run' => $dry_run ? 1 : 0,
            'source_root' => $source_root
        ));

        if (!is_dir($source_root)) {
            $this->logConvertImages('Catalog directory not found', array('path' => $source_root));
            return $result;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source_root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        $files = array();
        foreach ($iterator as $file_info) {
            if ($file_info->isFile()) {
                $files[] = $file_info->getPathname();
            }
        }

        $this->logConvertImages('Files scanned', array(
            'dry_run' => $dry_run ? 1 : 0,
            'source_root' => $source_root,
            'files_total' => count($files)
        ));

        $this->logConvertImages('Step 1 finished: scanning image files', array('files_total' => count($files)));

        $this->logConvertImages('Step 2 started: building conversion plan');

        usort($files, function ($a, $b) {
            return strlen($b) - strlen($a);
        });

        foreach ($files as $absolute_path) {
            $filename = $this->safeBasenameForConvert($absolute_path);
            list($original_name, $original_ext) = $this->splitFilenameAndExtension($filename);
            $extension = utf8_strtolower($original_ext);

            if (!in_array($extension, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
                continue;
            }

            $directory = dirname($absolute_path);

            $normalized_name = $this->normalizeFilenameToLatin($filename);

            if ($normalized_name === $filename) {
                continue;
            }

            $target_name = $this->buildUniqueFilenameForDirectory($directory, $normalized_name, $filename);
            $target_path = $directory . '/' . $target_name;

            if ($target_path === $absolute_path) {
                continue;
            }

            $old_relative = str_replace('\\', '/', substr($absolute_path, strlen(rtrim(DIR_IMAGE, '/') . '/')));
            $new_relative = str_replace('\\', '/', substr($target_path, strlen(rtrim(DIR_IMAGE, '/') . '/')));

            $planned_renames[] = $old_relative . ' => ' . $new_relative;

            if ($dry_run) {
                $mapping[$old_relative] = $new_relative;
                $result['renamed']++;
            } else {
                if (@rename($absolute_path, $target_path)) {
                    $mapping[$old_relative] = $new_relative;
                    $result['renamed']++;
                } else {
                    $result['errors'][] = 'rename_failed: ' . $absolute_path;
                    $this->logConvertImages('Rename failed', array('path' => $absolute_path));
                }
            }
        }

        $this->logConvertImagesList('Proposed filenames', $planned_renames);
        $this->logConvertImages('Step 2 finished: conversion plan built', array('planned_total' => count($planned_renames)));

        if (!empty($mapping)) {
            $this->logConvertImages('Step 3 started: database references processing', array(
                'mode' => $dry_run ? 'dry_run_count' : 'rewrite',
                'mapping_total' => count($mapping)
            ));

            if ($dry_run) {
                $result['db_updates'] = $this->countImageReferencesInDatabase($mapping);
            } else {
                $result['db_updates'] = $this->rewriteImageReferencesInDatabase($mapping);
            }

            $this->logConvertImages('Step 3 finished: database references processing', array(
                'db_updates' => (int)$result['db_updates']
            ));
        } else {
            $this->logConvertImages('Step 3 skipped: no files selected for conversion');
        }

        $this->logConvertImages('Step 4 started: image cache processing', array(
            'mode' => $dry_run ? 'dry_run_count' : 'clear'
        ));

        $result['cache_removed'] = $dry_run
            ? $this->countImageCacheFiles()
            : $this->clearImageCacheFiles();

        $this->logConvertImages('Step 4 finished: image cache processing', array(
            'cache_removed' => (int)$result['cache_removed']
        ));

        $this->logConvertImages('Bulk conversion summary', array(
            'dry_run' => $dry_run ? 1 : 0,
            'mapping_count' => count($mapping),
            'renamed' => (int)$result['renamed'],
            'db_updates' => (int)$result['db_updates'],
            'cache_removed' => (int)$result['cache_removed']
        ));

        return $result;
    }

    private function logConvertImages($message, $context = array())
    {
        $line = '[oxyo_convert_images] ' . $message;
        $progress_line = date('H:i:s') . ' | ' . $message;

        if (!empty($context)) {
            $line .= ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $progress_line .= ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $this->convertImagesProgress[] = $progress_line;

        if ($this->enableConvertImagesStream) {
            echo $progress_line . "\n";
            @ob_flush();
            @flush();
        }

        if (count($this->convertImagesProgress) > 5000) {
            $this->convertImagesProgress = array_slice($this->convertImagesProgress, -5000);
        }

        if (empty($this->enableConvertImagesLog)) {
            return;
        }

        try {
            if (isset($this->log) && is_object($this->log) && method_exists($this->log, 'write')) {
                $this->log->write($line);
                return;
            }

            if (defined('DIR_LOGS') && class_exists('Log')) {
                $fallback_log = new Log('error.log');
                $fallback_log->write($line);
            }
        } catch (\Throwable $exception) {
            // Ignore logging exceptions to avoid breaking the main flow.
        }
    }

    private function splitFilenameAndExtension($filename)
    {
        $dot_pos = strrpos($filename, '.');

        if ($dot_pos === false || $dot_pos === 0) {
            return array($filename, '');
        }

        return array(substr($filename, 0, $dot_pos), substr($filename, $dot_pos + 1));
    }

    private function safeBasenameForConvert($path)
    {
        $path = str_replace('\\', '/', (string)$path);

        if ($path === '') {
            return '';
        }

        $parts = explode('/', $path);

        return (string)end($parts);
    }

    private function normalizeFilenameToLatin($filename)
    {
        list($name, $ext) = $this->splitFilenameAndExtension($filename);

        $name = $this->normalizeToUtf8ForConvert($name);
        $name = html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $name = preg_replace('/[\x00-\x1F\x7F]+/', '_', $name);
        $name = str_replace(array(' ', "\t", "\r", "\n"), '_', $name);
        $name = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $name);
        $name = $this->transliterateToLatinForConvert($name);
        $name = preg_replace('/[^A-Za-z0-9_-]+/', '_', $name);
        $name = preg_replace('/_+/', '_', $name);
        $name = preg_replace('/^-+/', '', $name);
        $name = preg_replace('/_+-+/', '_', $name);
        $name = trim($name, '_');
        $name = utf8_strtolower($name);

        if ($name === '') {
            $name = 'file';
        }

        $ext = utf8_strtolower($ext);

        return $name . ($ext !== '' ? '.' . $ext : '');
    }

    private function buildUniqueFilenameForDirectory($directory, $filename, $original_name = '')
    {
        list($name, $ext) = $this->splitFilenameAndExtension($filename);
        $suffix = $ext !== '' ? '.' . $ext : '';
        $candidate = $name . $suffix;
        $i = 1;

        while (file_exists($directory . '/' . $candidate) && $candidate !== $original_name) {
            $candidate = $name . '-' . $i . $suffix;
            $i++;
        }

        return $candidate;
    }

    private function normalizeToUtf8ForConvert($value)
    {
        if (function_exists('mb_check_encoding') && mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }

        $encodings = array('UTF-8', 'Windows-1251', 'CP1251', 'CP866', 'KOI8-R', 'ISO-8859-5');

        $best_value = $value;
        $best_score = -1;

        foreach ($encodings as $encoding) {
            $converted = false;

            if (function_exists('iconv')) {
                $converted = @iconv($encoding, 'UTF-8//IGNORE', $value);
            }

            if (($converted === false || $converted === '') && function_exists('mb_convert_encoding')) {
                $converted = @mb_convert_encoding($value, 'UTF-8', $encoding);
            }

            if ($converted !== false && $converted !== '' && (!function_exists('mb_check_encoding') || mb_check_encoding($converted, 'UTF-8'))) {
                $score = preg_match_all('/[\p{L}\p{N}]/u', $converted, $matches);

                if ($score > $best_score) {
                    $best_score = $score;
                    $best_value = $converted;
                }
            }
        }

        return $best_value;
    }

    private function transliterateToLatinForConvert($value)
    {
        $map = array(
            'А' => 'A',
            'Б' => 'B',
            'В' => 'V',
            'Г' => 'G',
            'Д' => 'D',
            'Е' => 'E',
            'Ё' => 'E',
            'Ж' => 'Zh',
            'З' => 'Z',
            'И' => 'I',
            'Й' => 'Y',
            'К' => 'K',
            'Л' => 'L',
            'М' => 'M',
            'Н' => 'N',
            'О' => 'O',
            'П' => 'P',
            'Р' => 'R',
            'С' => 'S',
            'Т' => 'T',
            'У' => 'U',
            'Ф' => 'F',
            'Х' => 'Kh',
            'Ц' => 'Ts',
            'Ч' => 'Ch',
            'Ш' => 'Sh',
            'Щ' => 'Shch',
            'Ъ' => '',
            'Ы' => 'Y',
            'Ь' => '',
            'Э' => 'E',
            'Ю' => 'Yu',
            'Я' => 'Ya',
            'а' => 'a',
            'б' => 'b',
            'в' => 'v',
            'г' => 'g',
            'д' => 'd',
            'е' => 'e',
            'ё' => 'e',
            'ж' => 'zh',
            'з' => 'z',
            'и' => 'i',
            'й' => 'y',
            'к' => 'k',
            'л' => 'l',
            'м' => 'm',
            'н' => 'n',
            'о' => 'o',
            'п' => 'p',
            'р' => 'r',
            'с' => 's',
            'т' => 't',
            'у' => 'u',
            'ф' => 'f',
            'х' => 'kh',
            'ц' => 'ts',
            'ч' => 'ch',
            'ш' => 'sh',
            'щ' => 'shch',
            'ъ' => '',
            'ы' => 'y',
            'ь' => '',
            'э' => 'e',
            'ю' => 'yu',
            'я' => 'ya'
        );

        $value = strtr($value, $map);

        if (class_exists('Transliterator')) {
            $transliterator = \Transliterator::create('Any-Latin; Latin-ASCII');
            if ($transliterator) {
                $value = $transliterator->transliterate($value);
            }
        } elseif (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($converted !== false) {
                $value = $converted;
            }
        }

        return $value;
    }

    /**
     * Rewrite image references in the database.
     *
     * @see processImageReferencesInDatabase()
     */
    private function rewriteImageReferencesInDatabase($mapping)
    {
        return $this->processImageReferencesInDatabase($mapping, false);
    }

    /**
     * Count the rows a rewrite would change (dry run).
     *
     * @see processImageReferencesInDatabase()
     */
    private function countImageReferencesInDatabase($mapping)
    {
        return $this->processImageReferencesInDatabase($mapping, true);
    }

    /**
     * Apply the whole rename mapping to the database in a single pass per column.
     *
     * The previous implementation ran "UPDATE ... SET col = REPLACE(...)" once per
     * mapping entry and text column, which corrupted data in three ways:
     *
     *  - a blind substring REPLACE cannot tell a path from a longer name that
     *    merely has it as a prefix, so references to files that were never renamed
     *    were rewritten as well;
     *  - each entry was applied to the output of the previous one, so when a new
     *    name contains another old name the path was renamed twice;
     *  - the "image/" and "/image/" variants were redundant: both contain the old
     *    relative path, so the first replacement already covered them (3 UPDATE +
     *    3 COUNT queries per column instead of 1 SELECT over the candidates).
     *
     * The mapping is now applied once per value through a single alternation
     * pattern (longest needle first, path-boundary assertions), and a row is
     * written only if the value really changes, so no path can be renamed twice.
     * The dry run uses the very same transformation, so the reported number is the
     * number of rows that would change - not LIKE hits, which were inflated
     * because the same row matched every variant.
     *
     * @return int changed rows
     */
    private function processImageReferencesInDatabase($mapping, $dry_run)
    {
        $mode = $dry_run ? 'count' : 'rewrite';
        $changed = 0;

        $this->logConvertImages('DB ' . $mode . ' started', array('mapping_total' => count($mapping)));

        $pattern = $this->buildImageReferencePattern($mapping);

        if ($pattern === null) {
            $this->logConvertImages('DB ' . $mode . ' skipped: nothing to replace');
            return $changed;
        }

        $columns = $this->getImageTextColumns();

        if (empty($columns)) {
            $this->logConvertImages('DB ' . $mode . ' skipped: no text columns found');
            return $changed;
        }

        $needles = array_keys((array)$mapping);

        usort($needles, function ($a, $b) {
            return strlen($b) - strlen($a);
        });

        // Chunked only to keep the candidate SELECT within a sane statement length.
        $needle_chunks = array_chunk($needles, 20);

        foreach ($columns as $column) {
            $table = $column['TABLE_NAME'];
            $field = $column['COLUMN_NAME'];

            $primary_key = $this->getTablePrimaryKeyForConvert($table);

            if (empty($primary_key)) {
                // Without a primary key a single row cannot be addressed safely, and
                // a blind "WHERE field = value" update could touch other rows.
                $this->logConvertImages('DB ' . $mode . ' skipped table without primary key', array('table' => $table));
                continue;
            }

            $quoted_field = '`' . str_replace('`', '``', $field) . '`';

            $select_fields = array($quoted_field);

            foreach ($primary_key as $pk_field) {
                $select_fields[] = '`' . str_replace('`', '``', $pk_field) . '`';
            }

            $select_fields = implode(', ', array_unique($select_fields));

            // All candidates are collected before the first UPDATE: rewriting while
            // scanning would let an already rewritten value be matched again.
            $rows = array();

            foreach ($needle_chunks as $chunk) {
                $conditions = array();

                foreach ($chunk as $needle) {
                    $conditions[] = $quoted_field . " LIKE '%" . $this->db->escape($this->escapeLikeForConvert($needle)) . "%'";
                }

                $query = $this->db->query("SELECT " . $select_fields . " FROM `" . $table . "` WHERE " . implode(' OR ', $conditions));

                foreach ($query->rows as $row) {
                    $row_key = '';

                    foreach ($primary_key as $pk_field) {
                        $row_key .= (isset($row[$pk_field]) ? (string)$row[$pk_field] : '') . '|';
                    }

                    if (!isset($rows[$row_key])) {
                        $rows[$row_key] = $row;
                    }
                }
            }

            foreach ($rows as $row) {
                $original = isset($row[$field]) ? (string)$row[$field] : '';

                if ($original === '') {
                    continue;
                }

                $replaced = preg_replace_callback($pattern, function ($matches) use ($mapping) {
                    return isset($mapping[$matches[0]]) ? $mapping[$matches[0]] : $matches[0];
                }, $original);

                // A null result means the pattern failed (e.g. malformed UTF-8);
                // writing it back would blank the value, so the row is left alone.
                if ($replaced === null || $replaced === $original) {
                    continue;
                }

                if (!$dry_run) {
                    $where = array();

                    foreach ($primary_key as $pk_field) {
                        $where[] = '`' . str_replace('`', '``', $pk_field) . "` = '" . $this->db->escape(isset($row[$pk_field]) ? (string)$row[$pk_field] : '') . "'";
                    }

                    $this->db->query("UPDATE `" . $table . "` SET " . $quoted_field . " = '" . $this->db->escape($replaced) . "' WHERE " . implode(' AND ', $where));
                }

                $changed++;

                if ($changed % 100 === 0) {
                    $this->logConvertImages('DB ' . $mode . ' progress', array(
                        'column' => $table . '.' . $field,
                        'changed_rows' => (int)$changed
                    ));
                }
            }

            $this->logConvertImages('DB ' . $mode . ' column finished', array(
                'column' => $table . '.' . $field,
                'changed_rows' => (int)$changed
            ));
        }

        $this->logConvertImages('DB ' . $mode . ' finished', array('changed_rows' => (int)$changed));

        return $changed;
    }

    /**
     * Build one alternation pattern for the whole mapping.
     *
     * Longest needle first, so a full path always wins over its own prefix. The
     * lookbehind/lookahead keep a match on real path boundaries:
     *  - the lookbehind forbids starting inside a longer name, but deliberately
     *    allows "/" and "." so the "image/" and "/image/" prefixes still match;
     *  - the lookahead forbids stopping inside a longer name, including a longer
     *    extension ("x.jpg.bak", "x.jpg.webp") or a numeric suffix ("x.jpg2").
     *
     * No "u" modifier on purpose: byte-wise matching cannot fail on a value stored
     * in a broken encoding, and the generated names are ASCII anyway.
     *
     * @return string|null pattern, or null when there is nothing to replace
     */
    private function buildImageReferencePattern($mapping)
    {
        $needles = array_keys((array)$mapping);

        if (empty($needles)) {
            return null;
        }

        usort($needles, function ($a, $b) {
            $length_diff = strlen($b) - strlen($a);

            return $length_diff !== 0 ? $length_diff : strcmp($a, $b);
        });

        $quoted = array();

        foreach ($needles as $needle) {
            if (!is_string($needle) || $needle === '') {
                continue;
            }

            $quoted[] = preg_quote($needle, '#');
        }

        if (empty($quoted)) {
            return null;
        }

        return '#(?<![0-9A-Za-z_.-])(?:' . implode('|', $quoted) . ')(?![0-9A-Za-z_-]|[.][0-9A-Za-z])#';
    }

    /**
     * Escape LIKE wildcards so "_" and "%" inside a filename match literally.
     */
    private function escapeLikeForConvert($value)
    {
        $backslash = chr(92);

        return str_replace(
            array($backslash, '%', '_'),
            array($backslash . $backslash, $backslash . '%', $backslash . '_'),
            (string)$value
        );
    }

    /**
     * Primary key columns of a table, cached per request.
     *
     * @return array ordered list of column names (empty when there is no key)
     */
    private function getTablePrimaryKeyForConvert($table)
    {
        static $cache = array();

        if (isset($cache[$table])) {
            return $cache[$table];
        }

        $cache[$table] = array();

        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            return $cache[$table];
        }

        $query = $this->db->query("SHOW KEYS FROM `" . $table . "` WHERE Key_name = 'PRIMARY'");

        $seq = array();

        foreach ($query->rows as $row) {
            if (!empty($row['Column_name'])) {
                $seq[(int)$row['Seq_in_index']] = $row['Column_name'];
            }
        }

        ksort($seq);

        $cache[$table] = array_values($seq);

        return $cache[$table];
    }

    private function getImageTextColumns()
    {
        $columns = $this->db->query("SELECT TABLE_NAME, COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '" . $this->db->escape(DB_DATABASE) . "' AND TABLE_NAME LIKE '" . $this->db->escape(DB_PREFIX) . "%' AND DATA_TYPE IN ('char','varchar','text','mediumtext','longtext')");

        return $columns->rows;
    }

    private function countImageCacheFiles()
    {
        $cache_dir = rtrim(DIR_IMAGE, '/') . '/cache';

        $this->logConvertImages('Cache count started', array('cache_dir' => $cache_dir));

        if (!is_dir($cache_dir)) {
            $this->logConvertImages('Cache count skipped: cache dir not found', array('cache_dir' => $cache_dir));
            return 0;
        }

        $count = 0;

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($cache_dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        $processed = 0;

        foreach ($iterator as $file_info) {
            $processed++;
            $count++;

            if ($processed % 250 === 0) {
                $this->logConvertImages('Cache count progress', array(
                    'processed' => $processed,
                    'items_total' => (int)$count
                ));
            }
        }

        $this->logConvertImages('Cache count finished', array('items_total' => (int)$count));

        return $count;
    }

    private function clearImageCacheFiles()
    {
        $cache_dir = rtrim(DIR_IMAGE, '/') . '/cache';

        $this->logConvertImages('Cache clear started', array('cache_dir' => $cache_dir));

        if (!is_dir($cache_dir)) {
            $this->logConvertImages('Cache clear skipped: cache dir not found', array('cache_dir' => $cache_dir));
            return 0;
        }

        $removed = 0;
        $processed = 0;

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($cache_dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file_info) {
            $processed++;
            $path = $file_info->getPathname();

            if ($file_info->isDir()) {
                if (@rmdir($path)) {
                    $removed++;
                }
            } else {
                if (@unlink($path)) {
                    $removed++;
                }
            }

            if ($processed % 250 === 0) {
                $this->logConvertImages('Cache clear progress', array(
                    'processed' => $processed,
                    'removed_items' => (int)$removed
                ));
            }
        }

        $this->logConvertImages('Cache clear finished', array('removed_items' => (int)$removed));

        return $removed;
    }

    private function logConvertImagesList($title, $items)
    {
        if (empty($this->enableConvertImagesLog)) {
            return;
        }

        $this->logConvertImages($title, array('count' => count($items)));

        foreach ($items as $item) {
            $this->logConvertImages($title . ' item', array('value' => $item));
        }
    }

    private function validate()
    {
        if (!$this->user->hasPermission('modify', 'extension/oxyo/oxyo')) {
            $this->error['warning'] = $this->language->get('error_permission');
        }
        return !$this->error;
    }

    /**
     * All settings of the current store, loaded once per request.
     *
     * index() reads ~70 values (the $codes loop, image thumbs, the fallback
     * defaults block); querying the database for each of them meant ~70 round
     * trips plus a repeated $this->load->model() call per value.
     *
     * @return array key => value
     */
    private function getSettings()
    {
        if ($this->settings === null) {
            $this->load->model('extension/oxyo/oxyo');
            $this->settings = $this->model_extension_oxyo_oxyo->getAllSettingValues($this->store_id);
        }

        return $this->settings;
    }

    /**
     * Single setting value of the current store.
     *
     * Reads from the request-level cache filled by getSettings(), so it never
     * triggers a $this->load->model() call or a query on its own.
     *
     * @return mixed null when the key was never saved for this store
     */
    private function getConfig($key)
    {
        $settings = $this->getSettings();

        return array_key_exists($key, $settings) ? $settings[$key] : null;
    }
}
