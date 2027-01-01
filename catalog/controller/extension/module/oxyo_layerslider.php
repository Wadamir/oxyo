<?php
class ControllerExtensionModuleOxyoLayerslider extends Controller
{
    public function index($setting)
    {
        static $module = 0;

        $language_id = (int)$this->config->get('config_language_id');
        $scalar = function ($value) use ($language_id) {
            if (!is_array($value)) {
                return $value;
            }
            if (isset($value[$language_id])) {
                return $value[$language_id];
            }
            if (isset($value[1])) {
                return $value[1];
            }
            $value = array_values($value);
            return isset($value[0]) ? $value[0] : '';
        };

        // Add required sources
        $this->document->addScript('catalog/view/theme/oxyo/js/masterslider.js');

        if ($this->request->server['HTTPS']) {
            $server = $this->config->get('config_ssl');
            $base_url = HTTPS_SERVER;
        } else {
            $server = $this->config->get('config_url');
            $base_url = HTTP_SERVER;
        }

        // Load Google Fonts		
        if (isset($setting['g_fonts'])) {
            $data['g_fonts'] = array();
            $import = '';
            foreach ($setting['g_fonts'] as $g_font) {
                $import .= $g_font['import'] . '%7C';
            }
            $this->document->addStyle('//fonts.googleapis.com/css?family=' . $import);
        }

        // General Settings
        $data['width'] = $scalar(isset($setting['width']) ? $setting['width'] : '');
        $data['height'] = $scalar(isset($setting['height']) ? $setting['height'] : '');
        $data['min_height'] = $scalar(isset($setting['min_height']) ? $setting['min_height'] : '320');
        $data['full_width'] = $scalar(isset($setting['full_width']) ? $setting['full_width'] : '1');
        $data['margin_bottom'] = $scalar(isset($setting['margin_bottom']) ? $setting['margin_bottom'] : '0');
        $data['loop'] = $scalar(isset($setting['loop']) ? $setting['loop'] : '0');
        $data['speed'] = $scalar(isset($setting['speed']) ? $setting['speed'] : '25');
        $data['nav_buttons'] = !empty($setting['nav_buttons']) ? 1 : '';
        $data['slide_transition'] = $scalar(isset($setting['slide_transition']) ? $setting['slide_transition'] : 'basic');
        $data['nav_timer_bar'] = $scalar(isset($setting['nav_timer_bar']) ? $setting['nav_timer_bar'] : '0');
        $data['nav_bullets'] = $scalar(isset($setting['nav_bullets']) ? $setting['nav_bullets'] : '0');

        // Slides & Layers
        if (isset($setting['sections'])) {
            $data['sections'] = array();

            //$section_row = 0;
            function sortSlides($a, $b)
            {
                return strcmp($a['sort_order'], $b['sort_order']);
            }
            foreach ($setting['sections'] as &$section_sort) {
                $section_sort['sort_order'] = $scalar(isset($section_sort['sort_order']) ? $section_sort['sort_order'] : '0');
            }
            unset($section_sort);
            usort($setting['sections'], 'sortSlides');
            foreach ($setting['sections'] as $section) {

                $groups = array();
                //$group_row = 0;

                if (isset($section['groups'])) {
                    foreach ($section['groups'] as $group) {
                        // var_dump($group);
                        $escape_attr = function ($value) {
                            return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
                        };

                        if (isset($group['description'][$this->config->get('config_language_id')])) {
                            $description = html_entity_decode($group['description'][$this->config->get('config_language_id')], ENT_QUOTES, 'UTF-8');
                        } else {
                            $description = false;
                        }

                        if (isset($group['image'][$this->config->get('config_language_id')])) {
                            $image = $base_url . 'image/' . $group['image'][$this->config->get('config_language_id')];
                        } else {
                            $image = false;
                        }

                        $left = (isset($group['left'])) ? $scalar($group['left']) : '';
                        $right = (isset($group['right'])) ? $scalar($group['right']) : '';
                        $top = (isset($group['top'])) ? $scalar($group['top']) : '';
                        $bottom = (isset($group['bottom'])) ? $scalar($group['bottom']) : '';

                        $font = (isset($group['font'])) ? $scalar($group['font']) : '';
                        $font_weight = (isset($group['font_weight'])) ? $scalar($group['font_weight']) : '';
                        $font_size_value = (isset($group['font_size'])) ? $scalar($group['font_size']) : '';
                        $font_size = $font_size_value !== '' ? $font_size_value . 'px' : '';
                        $color = (isset($group['color'])) ? $scalar($group['color']) : '';
                        $min_height_value = (isset($group['min_height'])) ? $scalar($group['min_height']) : '';
                        $min_height = $min_height_value !== '' ? $min_height_value . 'px' : '';
                        $bg_color = (isset($group['bg_color'])) ? $scalar($group['bg_color']) : '';
                        $padding = (isset($group['padding'])) ? $scalar($group['padding']) : '';
                        $border_radius = (isset($group['border_radius'])) ? $scalar($group['border_radius']) : '';

                        if (isset($group['customcss'])) {
                            $customcss = $scalar($group['customcss']);
                        } else {
                            $customcss = '';
                        }

                        if (isset($group['start'])) {
                            $start = $scalar($group['start']);
                        } else {
                            $start = '300';
                        }
                        if (isset($group['end'])) {
                            $end = $scalar($group['end']);
                        } else {
                            $end = '5700';
                        }
                        if (isset($group['durationin'])) {
                            $durationin = $scalar($group['durationin']);
                        } else {
                            $durationin = '500';
                        }
                        if (isset($group['durationout'])) {
                            $durationout = $scalar($group['durationout']);
                        } else {
                            $durationout = '500';
                        }
                        if (isset($group['easingin'])) {
                            $easingin = $scalar($group['easingin']);
                        } else {
                            $easingin = 'linear';
                        }
                        if (isset($group['easingout'])) {
                            $easingout = $scalar($group['easingout']);
                        } else {
                            $easingout = 'linear';
                        }
                        if (isset($group['easingout'])) {
                            $easingout = $scalar($group['easingout']);
                        } else {
                            $easingout = 'linear';
                        }
                        if (isset($group['transitionin'])) {
                            $transitionin = $scalar($group['transitionin']);
                        } else {
                            $transitionin = '';
                        }
                        if (isset($group['transitionout'])) {
                            $transitionout = $scalar($group['transitionout']);
                        } else {
                            $transitionout = '';
                        }

                        $group_attributes = array(
                            'data-origin="ml"',
                            'data-type="' . $escape_attr($group['type']) . '"',
                            'data-resize="false"',
                            'data-offset-x="' . $escape_attr($left) . '"',
                            'data-offset-y="' . $escape_attr($top) . '"',
                            // 'data-parallax="' . $escape_attr($p_index) . '"',
                            'data-duration="' . $escape_attr($durationin) . '"',
                            'data-delay="' . $escape_attr($start) . '"'
                        );

                        if ($transitionin && $transitionin !== 'none') {
                            $group_attributes[] = 'data-effect="' . $escape_attr($transitionin) . '"';
                        }

                        if ($easingin && $easingin !== 'none') {
                            $group_attributes[] = 'data-ease="' . $escape_attr($easingin) . '"';
                        }

                        if ($transitionout && $transitionout !== 'none') {
                            $group_attributes[] = 'data-hide-effect="' . $escape_attr($transitionout) . '"';
                            $group_attributes[] = 'data-hide-duration="' . $escape_attr($durationout) . '"';
                            $group_attributes[] = 'data-hide-time="' . $escape_attr($end) . '"';
                        }

                        if ($easingout && $easingout !== 'none') {
                            $group_attributes[] = 'data-hide-ease="' . $escape_attr($easingout) . '"';
                        }
                        if (isset($group['button_class'])) {
                            $button_class = $scalar($group['button_class']);
                        } else {
                            $button_class = 'ls_btn ls_btn_dark';
                        }
                        if (isset($group['button_target'])) {
                            $button_target = $scalar($group['button_target']);
                        } else {
                            $button_target = false;
                        }
                        if (isset($group['button_href'])) {
                            $button_href = $scalar($group['button_href']);
                        } else {
                            $button_href = '#';
                        }
                        if (isset($group['p_index'])) {
                            $p_index = $scalar($group['p_index']);
                        } else {
                            $p_index = '0';
                        }
                        if (isset($group['sort_order'])) {
                            $sort_order = $scalar($group['sort_order']);
                        } else {
                            $sort_order = '0';
                        }

                        // Group Style
                        $group_style = '';
                        $group_style .= ($left) ? 'left:' . $left . ';' : '';
                        $group_style .= ($right) ? 'right:' . $right . ';' : '';
                        $group_style .= ($top) ? 'top:' . $top . ';' : '';
                        $group_style .= ($bottom) ? 'bottom:' . $bottom . ';' : '';
                        $group_style .= ($font) ? 'font-family:' . $font . ';' : '';
                        $group_style .= ($font_weight) ? 'font-weight:' . $font_weight . ';' : '';
                        $group_style .= ($font_size) ? 'font-size:' . $font_size . ';' : '';
                        $group_style .= ($color) ? 'color:' . $color . ';' : '';
                        $group_style .= ($bg_color) ? 'background-color:' . $bg_color . ';' : '';
                        $group_style .= ($padding) ? 'padding:' . $padding . ';' : '';
                        $group_style .= ($border_radius) ? 'border-radius:' . $border_radius . ';' : '';

                        //$group_row++;

                        //$groups[$group['sort_order']] = array(
                        $groups[] = array(
                            //'id'          		=> $group_row,
                            'type'                  => $scalar(isset($group['type']) ? $group['type'] : ''),
                            'description'           => $description,
                            'image'                 => $image,
                            'left'                  => $left,
                            'right'                 => $right,
                            'top'                   => $top,
                            'bottom'                => $bottom,
                            'font'                  => $font,
                            'p_index'               => $p_index,
                            'sort_order'            => $sort_order,
                            'min_height'            => $min_height,
                            'font_weight'           => $font_weight,
                            'font_size'             => $font_size,
                            'color'                 => $color,
                            'bg_color'              => $bg_color,
                            'padding'               => $padding,
                            'border_radius'         => $border_radius,
                            'customcss'             => $customcss,
                            'start'                 => $start,
                            'end'                   => $end,
                            'durationin'            => $durationin,
                            'durationout'           => $durationout,
                            'easingin'              => $easingin,
                            'easingout'             => $easingout,
                            'transitionin'          => $transitionin,
                            'transitionout'         => $transitionout,
                            'group_attributes'      => implode(' ', $group_attributes),
                            'button_class'          => $button_class,
                            'button_target'         => $button_target,
                            'button_href'           => $button_href,
                            'group_style'           => $group_style
                        );
                    }
                }

                usort($groups, function ($a, $b) {
                    return $a['sort_order'] - $b['sort_order'];
                });

                //$section_row++;

                //$data['sections'][$section['sort_order']] = array(
                $slide_style_array = array();
                $section_bg_color = $scalar(isset($section['bg_color']) ? $section['bg_color'] : '');
                $section_thumb_image = $scalar(isset($section['thumb_image']) ? $section['thumb_image'] : '');
                $section_kenburns = $scalar(isset($section['slide_kenburns']) ? $section['slide_kenburns'] : (isset($section['slide_kenburn']) ? $section['slide_kenburn'] : ''));
                $section_link = $scalar(isset($section['link']) ? $section['link'] : '');
                $section_link_new_window = $scalar(isset($section['link_new_window']) ? $section['link_new_window'] : '0');
                $section_duration = $scalar(isset($section['duration']) ? $section['duration'] : '10');
                $section_sort_order = $scalar(isset($section['sort_order']) ? $section['sort_order'] : '0');
                if ($section_bg_color) {
                    $slide_style_array[] = 'background-color:' . $section_bg_color . ';';
                }
                if ($section_thumb_image) {
                    $slide_style_array[] = 'background-image:url(' . $base_url . 'image/' . $section_thumb_image . ');';
                }
                $slide_style = implode('; ', $slide_style_array);
                $data['sections'][] = array(
                    'link'              => $section_link,
                    'link_new_window'   => $section_link_new_window,
                    'duration'          => $section_duration,
                    'slide_kenburns'    => $section_kenburns,
                    'bg_color'          => $section_bg_color,
                    'style'             => $slide_style,
                    'is_bg'             => $section_thumb_image,
                    'thumb_image'       => $section_thumb_image ? $base_url . 'image/' . $section_thumb_image : '',
                    'sort_order'        => $section_sort_order,
                    'groups'            => $groups
                );
            }

            usort($data['sections'], function ($a, $b) {
                return $a['sort_order'] - $b['sort_order'];
            });

            $data['active_slides_count'] = 0;
            foreach ($data['sections'] as $section_data) {
                if ((int)$section_data['sort_order'] > 0) {
                    $data['active_slides_count']++;
                }
            }

            //ksort($data['sections']);

            $data['module'] = $module++;

            if ($this->config->get('theme_default_directory') == 'oxyo')
                return $this->load->view('extension/module/oxyo_layerslider', $data);
        }
    }
}
