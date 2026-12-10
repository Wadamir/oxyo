<?php
class ControllerExtensionModuleXdBeforeAfter extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('extension/module/xd_before_after');
		$this->document->setTitle($this->language->get('heading_title'));
		$this->document->addStyle('view/javascript/oxyo/css/bootstrap-colorpicker.min.css');
		$this->document->addScript('view/javascript/oxyo/js/bootstrap-colorpicker.min.js');
		$this->document->addStyle('view/javascript/xd_modules/css/bootstrap.min.css');
		$this->document->addStyle('view/javascript/xd_modules/css/tabler.min.css');
		$this->document->addStyle('view/javascript/xd_modules/css/tabler-vendors.min.css');
		$this->document->addStyle('view/javascript/xd_modules/css/tabler-icons.min.css');
		$this->document->addStyle('view/javascript/xd_modules/css/xd_variables.css');
		$this->document->addStyle('view/javascript/xd_modules/css/xd_bootstrap5.css');
		$this->document->addScript('view/javascript/xd_modules/js/xd_bootstrap5.js');

		$this->load->model('setting/module');
		$this->load->model('extension/module/xd_before_after');
		$this->load->model('tool/image');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validateModule()) {
			$this->request->post['item_ids'] = $this->syncItems(isset($this->request->post['xd_item']) ? $this->request->post['xd_item'] : array());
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
			'text' => $this->language->get('heading_title'),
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

		$data['name'] = isset($this->request->post['name']) ? $this->request->post['name'] : (!empty($module_info['name']) ? $module_info['name'] : '');
		$data['status'] = isset($this->request->post['status']) ? $this->request->post['status'] : (!empty($module_info['status']) ? $module_info['status'] : 1);
		$data['width'] = isset($this->request->post['width']) ? (int)$this->request->post['width'] : (!empty($module_info['width']) ? (int)$module_info['width'] : 430);
		$data['height'] = isset($this->request->post['height']) ? (int)$this->request->post['height'] : (!empty($module_info['height']) ? (int)$module_info['height'] : 430);
		$data['background_color'] = isset($this->request->post['background_color']) ? trim($this->request->post['background_color']) : (isset($module_info['background_color']) ? trim($module_info['background_color']) : '');
		$data['text_color'] = isset($this->request->post['text_color']) ? trim($this->request->post['text_color']) : (isset($module_info['text_color']) ? trim($module_info['text_color']) : '');
		$data['full_width'] = isset($this->request->post['full_width']) ? (int)$this->request->post['full_width'] : (!isset($module_info['full_width']) ? 1 : (int)$module_info['full_width']);
		$data['background_color_enabled'] = isset($this->request->post['background_color_enabled']) ? (int)$this->request->post['background_color_enabled'] : (!isset($module_info['background_color_enabled']) ? 1 : (int)$module_info['background_color_enabled']);
		$data['background_image_enabled'] = isset($this->request->post['background_image_enabled']) ? (int)$this->request->post['background_image_enabled'] : (!empty($module_info['background_image_enabled']) ? 1 : 0);
		$data['content_full_width'] = isset($this->request->post['content_full_width']) ? (int)$this->request->post['content_full_width'] : (!isset($module_info['content_full_width']) ? 1 : (int)$module_info['content_full_width']);
		$data['background_image'] = isset($this->request->post['background_image']) ? $this->request->post['background_image'] : (!empty($module_info['background_image']) ? $module_info['background_image'] : '');
		$data['background_image_thumb'] = $data['background_image'] ? $this->model_tool_image->resize($data['background_image'], 100, 100) : $this->model_tool_image->resize('no_image.png', 100, 100);

		if (isset($this->request->post['module_description'])) {
			$data['module_description'] = $this->request->post['module_description'];
		} elseif (!empty($module_info['module_description'])) {
			$data['module_description'] = $module_info['module_description'];
		} else {
			$data['module_description'] = array();
		}

		$this->load->model('localisation/language');
		$data['languages'] = $this->model_localisation_language->getLanguages();

		$data['items'] = array();
		if (isset($this->request->post['xd_item'])) {
			$source_items = $this->request->post['xd_item'];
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
		$data['text_enabled'] = $this->language->get('text_enabled');
		$data['text_disabled'] = $this->language->get('text_disabled');
		$data['text_no_results'] = $this->language->get('text_no_results');
		$data['text_delete'] = $this->language->get('text_delete');
		$data['entry_name'] = $this->language->get('entry_name');
		$data['entry_heading'] = $this->language->get('entry_heading');
		$data['entry_width'] = $this->language->get('entry_width');
		$data['entry_height'] = $this->language->get('entry_height');
		$data['entry_photo_sizes'] = $this->language->get('entry_photo_sizes');
		$data['entry_background_color'] = $this->language->get('entry_background_color');
		$data['entry_background_color_enabled'] = $this->language->get('entry_background_color_enabled');
		$data['entry_background_image_enabled'] = $this->language->get('entry_background_image_enabled');
		$data['entry_background_image'] = $this->language->get('entry_background_image');
		$data['entry_colors'] = $this->language->get('entry_colors');
		$data['entry_background_color_short'] = $this->language->get('entry_background_color_short');
		$data['entry_content_full_width'] = $this->language->get('entry_content_full_width');
		$data['entry_text_color'] = $this->language->get('entry_text_color');
		$data['entry_full_width'] = $this->language->get('entry_full_width');
		$data['entry_stretch'] = $this->language->get('entry_stretch');
		$data['entry_status'] = $this->language->get('entry_status');
		$data['entry_module_status'] = $this->language->get('entry_module_status');
		$data['text_module_enabled'] = $this->language->get('text_module_enabled');
		$data['text_module_disabled'] = $this->language->get('text_module_disabled');
		$data['entry_items'] = $this->language->get('entry_items');
		$data['column_title'] = $this->language->get('column_title');
		$data['column_before_image'] = $this->language->get('column_before_image');
		$data['column_after_image'] = $this->language->get('column_after_image');
		$data['column_status'] = $this->language->get('column_status');
		$data['column_action'] = $this->language->get('column_action');
		$data['button_save'] = $this->language->get('button_save');
		$data['button_save_continue'] = $this->language->get('button_save_continue');
		$data['button_save_and_cancel'] = $this->language->get('button_save_and_cancel');
		$data['button_cancel'] = $this->language->get('button_cancel');
		$data['button_add'] = $this->language->get('button_add');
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

	private function validateModule() {
		if (!$this->user->hasPermission('modify', 'extension/module/xd_before_after')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}
		if (!isset($this->request->post['name']) || utf8_strlen(trim($this->request->post['name'])) < 3 || utf8_strlen($this->request->post['name']) > 64) {
			$this->error['name'] = $this->language->get('error_name');
		}
		if (empty($this->request->post['width']) || (int)$this->request->post['width'] < 100 || (int)$this->request->post['width'] > 2000) {
			$this->error['width'] = $this->language->get('error_width');
		}
		if (empty($this->request->post['height']) || (int)$this->request->post['height'] < 100 || (int)$this->request->post['height'] > 2000) {
			$this->error['height'] = $this->language->get('error_height');
		}
		if (isset($this->request->post['xd_item']) && is_array($this->request->post['xd_item'])) {
			foreach ($this->request->post['xd_item'] as $row) {
				if (empty($row['before_image']) || empty($row['after_image'])) {
					$this->error['warning'] = $this->language->get('error_pair_images');
					break;
				}
			}
		}
		return !$this->error;
	}

	private function syncItems($rows) {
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

	public function install() {
		$this->load->model('extension/module/xd_before_after');
		$this->model_extension_module_xd_before_after->install();
	}

	public function uninstall() {
		$this->load->model('extension/module/xd_before_after');
		$this->model_extension_module_xd_before_after->uninstall();
	}
}
