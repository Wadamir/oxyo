<?php
class ControllerExtensionModuleXdBeforeAfter extends Controller
{
    private $error = array();

    public function index()
    {
        $this->load->language('extension/module/xd_before_after');
        $this->document->setTitle($this->language->get('heading_name'));
        // Tabler 1.8 already bundles Bootstrap 5, so bootstrap.min.css is not loaded again.
        // The legacy jQuery colorpicker is loaded after Bootstrap 5 so its dropdown styles win.
        require_once(DIR_APPLICATION . 'controller/extension/module/xd_assets.php');
        XdAssets::register($this->document, array('colorpicker' => true));

        $this->load->model('setting/module');
        $this->load->model('extension/module/xd_before_after');
        $this->load->model('tool/image');

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validateModule()) {
            $settings = isset($this->request->post['xd_before_after']) && is_array($this->request->post['xd_before_after'])
                ? $this->request->post['xd_before_after']
                : array();
            $settings['item_ids'] = $this->syncItems(isset($settings['items']) && is_array($settings['items']) ? $settings['items'] : array());
            $this->request->post['name'] = isset($settings['name']) ? $settings['name'] : '';
            $this->request->post['status'] = isset($settings['status']) ? (int)$settings['status'] : 0;
            $this->request->post['xd_before_after'] = $settings;
            if (!isset($this->request->get['module_id'])) {
                $this->model_setting_module->addModule('xd_before_after', $this->request->post);
                $module_id = $this->db->getLastId();
            } else {
                $this->model_setting_module->editModule($this->request->get['module_id'], $this->request->post);
                $module_id = (int)$this->request->get['module_id'];
            }

            $this->session->data['success'] = $this->language->get('text_success');

            if (!empty($this->request->post['save_continue'])) {
                $this->response->redirect($this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $module_id, true));
            }

            $this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true));
        }

        $data['error_warning'] = isset($this->error['warning']) ? $this->error['warning'] : '';
        $data['error_name'] = isset($this->error['name']) ? $this->error['name'] : '';
        $data['error_width'] = isset($this->error['width']) ? $this->error['width'] : '';
        $data['error_height'] = isset($this->error['height']) ? $this->error['height'] : '';

        $data['breadcrumbs'] = array();
        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
        );
        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('text_extension'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true)
        );
        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('heading_name'),
            'href' => $this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token'], true)
        );

        if (!isset($this->request->get['module_id'])) {
            $data['action'] = $this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token'], true);
        } else {
            $data['action'] = $this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . (int)$this->request->get['module_id'], true);
        }

        $data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true);

        $module_info = array();
        if (isset($this->request->get['module_id']) && $this->request->server['REQUEST_METHOD'] != 'POST') {
            $module_info = $this->model_setting_module->getModule((int)$this->request->get['module_id']);
        }

        $settings = isset($this->request->post['xd_before_after']) && is_array($this->request->post['xd_before_after'])
            ? $this->request->post['xd_before_after']
            : (isset($module_info['xd_before_after']) && is_array($module_info['xd_before_after'])
                ? $module_info['xd_before_after']
                : $module_info);
        $data['name'] = isset($settings['name']) ? $settings['name'] : (!empty($module_info['name']) ? $module_info['name'] : '');
        $data['status'] = isset($settings['status']) ? (int)$settings['status'] : (!empty($module_info['status']) ? (int)$module_info['status'] : 1);
        $data['width'] = isset($settings['width']) ? (int)$settings['width'] : (!empty($module_info['width']) ? (int)$module_info['width'] : 430);
        $data['height'] = isset($settings['height']) ? (int)$settings['height'] : (!empty($module_info['height']) ? (int)$module_info['height'] : 430);
        $data['background_color'] = isset($settings['background_color']) ? trim($settings['background_color']) : (isset($module_info['background_color']) ? trim($module_info['background_color']) : '');
        $data['text_color'] = isset($settings['text_color']) ? trim($settings['text_color']) : (isset($module_info['text_color']) ? trim($module_info['text_color']) : '');
        $data['full_width'] = isset($settings['full_width']) ? (int)$settings['full_width'] : (!isset($module_info['full_width']) ? 1 : (int)$module_info['full_width']);
        $data['background_color_enabled'] = isset($settings['background_color_enabled']) ? (int)$settings['background_color_enabled'] : (!isset($module_info['background_color_enabled']) ? 1 : (int)$module_info['background_color_enabled']);

        $data['content_full_width'] = isset($settings['content_full_width']) ? (int)$settings['content_full_width'] : (!isset($module_info['content_full_width']) ? 1 : (int)$module_info['content_full_width']);
        $data['background_image'] = isset($settings['background_image']) ? $settings['background_image'] : (!empty($module_info['background_image']) ? $module_info['background_image'] : '');
        $data['background_image_thumb'] = $data['background_image'] ? $this->model_tool_image->resize($data['background_image'], 100, 100) : $this->model_tool_image->resize('no_image.png', 100, 100);

        if (isset($settings['module_description']) && is_array($settings['module_description'])) {
            $data['module_description'] = $settings['module_description'];
        } elseif (!empty($module_info['module_description'])) {
            $data['module_description'] = $module_info['module_description'];
        } else {
            $data['module_description'] = array();
        }

        $this->load->model('localisation/language');
        $data['languages'] = $this->model_localisation_language->getLanguages();

        $data['items'] = array();
        if (isset($settings['items']) && is_array($settings['items'])) {
            $source_items = $settings['items'];
        } else {
            $source_items = $this->model_extension_module_xd_before_after->getItems(array('start' => 0, 'limit' => 1000));
        }

        foreach ($source_items as $item) {
            $id = isset($item['xd_before_after_id']) ? (int)$item['xd_before_after_id'] : 0;
            $data['items'][] = array(
                'xd_before_after_id' => $id,
                'before_image' => isset($item['before_image']) ? $item['before_image'] : '',
                'before_thumb' => !empty($item['before_image']) ? $this->model_tool_image->resize($item['before_image'], 100, 100) : '',
                'after_image' => isset($item['after_image']) ? $item['after_image'] : '',
                'after_thumb' => !empty($item['after_image']) ? $this->model_tool_image->resize($item['after_image'], 100, 100) : '',
                'sort_order' => isset($item['sort_order']) ? (int)$item['sort_order'] : 0,
                'status' => isset($item['status']) ? (int)$item['status'] : 1
            );
        }

        $data['heading_title'] = $this->language->get('heading_title');
        $data['text_edit'] = $this->language->get('text_edit');
        $data['entry_name'] = $this->language->get('entry_name');
        $data['entry_heading'] = $this->language->get('entry_heading');
        $data['entry_width'] = $this->language->get('entry_width');
        $data['entry_height'] = $this->language->get('entry_height');
        $data['entry_photo_sizes'] = $this->language->get('entry_photo_sizes');
        $data['entry_background_color'] = $this->language->get('entry_background_color');
        $data['entry_background_image'] = $this->language->get('entry_background_image');
        $data['entry_colors'] = $this->language->get('entry_colors');
        $data['entry_background_color_short'] = $this->language->get('entry_background_color_short');
        $data['entry_content_full_width'] = $this->language->get('entry_content_full_width');
        $data['entry_text_color'] = $this->language->get('entry_text_color');
        $data['entry_full_width'] = $this->language->get('entry_full_width');
        $data['entry_stretch'] = $this->language->get('entry_stretch');
        $data['entry_module_status'] = $this->language->get('entry_module_status');
        $data['text_module_enabled'] = $this->language->get('text_module_enabled');
        $data['text_module_disabled'] = $this->language->get('text_module_disabled');
        $data['entry_items'] = $this->language->get('entry_items');
        $data['column_before_image'] = $this->language->get('column_before_image');
        $data['column_after_image'] = $this->language->get('column_after_image');
        $data['button_save_continue'] = $this->language->get('button_save_continue');
        $data['button_save_and_cancel'] = $this->language->get('button_save_and_cancel');
        $data['button_cancel'] = $this->language->get('button_cancel');
        $data['button_remove'] = $this->language->get('button_remove');
        $data['button_reset_color'] = $this->language->get('button_reset_color');
        $data['button_image_add'] = $this->language->get('button_image_add');
        $data['entry_before_image'] = $this->language->get('entry_before_image');
        $data['entry_after_image'] = $this->language->get('entry_after_image');
        $data['entry_sort_order'] = $this->language->get('entry_sort_order');
        $data['placeholder'] = $this->model_tool_image->resize('no_image.png', 100, 100);

        if (isset($this->session->data['success'])) {
            $data['success'] = $this->session->data['success'];
            unset($this->session->data['success']);
        }

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/module/xd_before_after', $data));
    }

    private function validateModule()
    {
        if (!$this->user->hasPermission('modify', 'extension/module/xd_before_after')) {
            $this->error['warning'] = $this->language->get('error_permission');
        }
        $settings = isset($this->request->post['xd_before_after']) && is_array($this->request->post['xd_before_after'])
            ? $this->request->post['xd_before_after']
            : array();
        if (!isset($settings['name']) || utf8_strlen(trim($settings['name'])) < 3 || utf8_strlen($settings['name']) > 64) {
            $this->error['name'] = $this->language->get('error_name');
        }
        if (empty($settings['width']) || (int)$settings['width'] < 100 || (int)$settings['width'] > 2000) {
            $this->error['width'] = $this->language->get('error_width');
        }
        if (empty($settings['height']) || (int)$settings['height'] < 100 || (int)$settings['height'] > 2000) {
            $this->error['height'] = $this->language->get('error_height');
        }
        if (isset($settings['items']) && is_array($settings['items'])) {
            foreach ($settings['items'] as $row) {
                if (empty($row['before_image']) || empty($row['after_image'])) {
                    $this->error['warning'] = $this->language->get('error_pair_images');
                    break;
                }
            }
        }
        return !$this->error;
    }

    private function syncItems($rows)
    {
        $submitted_ids = array();
        $item_ids = array();

        foreach ($rows as $row) {
            $id = isset($row['xd_before_after_id']) ? (int)$row['xd_before_after_id'] : 0;
            $item = array(
                'title' => '',
                'before_image' => isset($row['before_image']) ? $row['before_image'] : '',
                'after_image' => isset($row['after_image']) ? $row['after_image'] : '',
                'sort_order' => isset($row['sort_order']) ? (int)$row['sort_order'] : 0,
                'status' => 1
            );

            if ($id) {
                $this->model_extension_module_xd_before_after->editItem($id, $item);
                $submitted_ids[] = $id;
                $item_ids[] = $id;
            } else if ($item['before_image'] && $item['after_image']) {
                $id = $this->model_extension_module_xd_before_after->addItem($item);
                $item_ids[] = $id;
            }
        }

        $existing_items = $this->model_extension_module_xd_before_after->getItems(array('start' => 0, 'limit' => 1000));
        foreach ($existing_items as $existing_item) {
            if (!in_array((int)$existing_item['xd_before_after_id'], $submitted_ids) && !in_array((int)$existing_item['xd_before_after_id'], $item_ids)) {
                $this->model_extension_module_xd_before_after->deleteItem((int)$existing_item['xd_before_after_id']);
            }
        }

        return $item_ids;
    }

    public function install()
    {
        $this->load->model('extension/module/xd_before_after');
        $this->model_extension_module_xd_before_after->install();
    }

    public function uninstall()
    {
        $this->load->model('extension/module/xd_before_after');
        $this->model_extension_module_xd_before_after->uninstall();
    }
}
