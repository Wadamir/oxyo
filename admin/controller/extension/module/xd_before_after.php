<?php
class ControllerExtensionModuleXdBeforeAfter extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('extension/module/xd_before_after');
		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/module');
		$this->load->model('extension/module/xd_before_after');
		$this->load->model('tool/image');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validateModule()) {
			if (!isset($this->request->get['module_id'])) {
				$this->model_setting_module->addModule('xd_before_after', $this->request->post);
			} else {
				$this->model_setting_module->editModule($this->request->get['module_id'], $this->request->post);
			}

			$this->session->data['success'] = $this->language->get('text_success');
			$this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true));
		}

		$data['error_warning'] = isset($this->error['warning']) ? $this->error['warning'] : '';
		$data['error_name'] = isset($this->error['name']) ? $this->error['name'] : '';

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
		$data['selected_items'] = isset($this->request->post['item_ids']) ? $this->request->post['item_ids'] : (!empty($module_info['item_ids']) ? $module_info['item_ids'] : array());
		if (!is_array($data['selected_items'])) {
			$data['selected_items'] = array();
		}

		$data['items'] = array();
		foreach ($this->model_extension_module_xd_before_after->getItems(array('start' => 0, 'limit' => 1000)) as $item) {
			$data['items'][] = array(
				'xd_before_after_id' => $item['xd_before_after_id'],
				'title' => $item['title'],
				'before_image' => $item['before_image'] ? $this->model_tool_image->resize($item['before_image'], 50, 50) : '',
				'after_image' => $item['after_image'] ? $this->model_tool_image->resize($item['after_image'], 50, 50) : '',
				'status' => $item['status'],
				'edit' => $this->url->link('extension/module/xd_before_after/editItem', 'user_token=' . $this->session->data['user_token'] . '&xd_before_after_id=' . (int)$item['xd_before_after_id'] . (isset($this->request->get['module_id']) ? '&module_id=' . (int)$this->request->get['module_id'] : ''), true),
				'delete' => $this->url->link('extension/module/xd_before_after/deleteItem', 'user_token=' . $this->session->data['user_token'] . '&xd_before_after_id=' . (int)$item['xd_before_after_id'] . (isset($this->request->get['module_id']) ? '&module_id=' . (int)$this->request->get['module_id'] : ''), true)
			);
		}

		$module_id_param = isset($this->request->get['module_id']) ? '&module_id=' . (int)$this->request->get['module_id'] : '';
		$data['add_item'] = $this->url->link('extension/module/xd_before_after/addItem', 'user_token=' . $this->session->data['user_token'] . $module_id_param, true);

		$data['heading_title'] = $this->language->get('heading_title');
		$data['text_edit'] = $this->language->get('text_edit');
		$data['text_enabled'] = $this->language->get('text_enabled');
		$data['text_disabled'] = $this->language->get('text_disabled');
		$data['text_no_results'] = $this->language->get('text_no_results');
		$data['text_delete'] = $this->language->get('text_delete');
		$data['entry_name'] = $this->language->get('entry_name');
		$data['entry_status'] = $this->language->get('entry_status');
		$data['entry_items'] = $this->language->get('entry_items');
		$data['column_title'] = $this->language->get('column_title');
		$data['column_before_image'] = $this->language->get('column_before_image');
		$data['column_after_image'] = $this->language->get('column_after_image');
		$data['column_status'] = $this->language->get('column_status');
		$data['column_action'] = $this->language->get('column_action');
		$data['button_save'] = $this->language->get('button_save');
		$data['button_cancel'] = $this->language->get('button_cancel');
		$data['button_add'] = $this->language->get('button_add');

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];
			unset($this->session->data['success']);
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/module/xd_before_after', $data));
	}

	public function addItem() {
		$this->loadItemForm();
	}

	public function editItem() {
		$this->loadItemForm();
	}

	public function deleteItem() {
		$this->load->language('extension/module/xd_before_after');
		$this->load->model('extension/module/xd_before_after');

		if ($this->request->server['REQUEST_METHOD'] == 'POST' && isset($this->request->get['xd_before_after_id'])) {
			if (!$this->user->hasPermission('modify', 'extension/module/xd_before_after')) {
				$this->session->data['error'] = $this->language->get('error_permission');
			} else {
				$this->model_extension_module_xd_before_after->deleteItem((int)$this->request->get['xd_before_after_id']);
				$this->session->data['success'] = $this->language->get('text_deleted');
			}
		}

		$module_id_param = isset($this->request->get['module_id']) ? '&module_id=' . (int)$this->request->get['module_id'] : '';
		$this->response->redirect($this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token'] . $module_id_param, true));
	}

	public function upload() {
		$this->load->language('extension/module/xd_before_after');
		$json = array();

		if (!empty($this->request->files['file'])) {
			$file = $this->request->files['file'];
			$allowed = array('jpg', 'jpeg', 'png', 'gif', 'webp');
			$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

			if (!in_array($ext, $allowed)) {
				$json['error'] = $this->language->get('error_invalid_file');
			} else {
				$filename = 'xd_before_after_' . uniqid() . '.' . $ext;
				$path = DIR_IMAGE . 'catalog/xd_before_after/';
				if (!is_dir($path)) {
					mkdir($path, 0755, true);
				}
				if (move_uploaded_file($file['tmp_name'], $path . $filename)) {
					$json['success'] = $this->language->get('text_uploaded');
					$json['image'] = 'catalog/xd_before_after/' . $filename;
				} else {
					$json['error'] = $this->language->get('error_upload_failed');
				}
			}
	} else {
			$json['error'] = $this->language->get('error_no_file');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	private function loadItemForm() {
		$this->load->language('extension/module/xd_before_after');
		$this->document->setTitle($this->language->get('heading_title'));
		$this->load->model('extension/module/xd_before_after');
		$this->load->model('tool/image');

		if ($this->request->server['REQUEST_METHOD'] == 'POST' && $this->validateItem()) {
			if (!isset($this->request->get['xd_before_after_id'])) {
				$this->model_extension_module_xd_before_after->addItem($this->request->post);
			} else {
				$this->model_extension_module_xd_before_after->editItem((int)$this->request->get['xd_before_after_id'], $this->request->post);
			}
			$this->session->data['success'] = $this->language->get('text_success');
			$module_id_param = isset($this->request->get['module_id']) ? '&module_id=' . (int)$this->request->get['module_id'] : '';
			$this->response->redirect($this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token'] . $module_id_param, true));
		}

		$data = array();
		$data['heading_title'] = $this->language->get('heading_title');
		$data['text_edit'] = $this->language->get('text_edit');
		$data['text_add'] = $this->language->get('text_add');
		$data['text_enabled'] = $this->language->get('text_enabled');
		$data['text_disabled'] = $this->language->get('text_disabled');
		$data['entry_title'] = $this->language->get('entry_title');
		$data['entry_description'] = $this->language->get('entry_description');
		$data['entry_before_image'] = $this->language->get('entry_before_image');
		$data['entry_after_image'] = $this->language->get('entry_after_image');
		$data['entry_status'] = $this->language->get('entry_status');
		$data['entry_sort_order'] = $this->language->get('entry_sort_order');
		$data['button_save'] = $this->language->get('button_save');
		$data['button_cancel'] = $this->language->get('button_cancel');
		$data['error_warning'] = isset($this->error['warning']) ? $this->error['warning'] : '';

		$item = array();
		if (isset($this->request->get['xd_before_after_id']) && $this->request->server['REQUEST_METHOD'] != 'POST') {
			$item = $this->model_extension_module_xd_before_after->getItem((int)$this->request->get['xd_before_after_id']);
		}

		$data['title'] = isset($this->request->post['title']) ? $this->request->post['title'] : (!empty($item['title']) ? $item['title'] : '');
		$data['description'] = isset($this->request->post['description']) ? $this->request->post['description'] : (!empty($item['description']) ? $item['description'] : '');
		$data['before_image'] = isset($this->request->post['before_image']) ? $this->request->post['before_image'] : (!empty($item['before_image']) ? $item['before_image'] : '');
		$data['after_image'] = isset($this->request->post['after_image']) ? $this->request->post['after_image'] : (!empty($item['after_image']) ? $item['after_image'] : '');
		$data['sort_order'] = isset($this->request->post['sort_order']) ? (int)$this->request->post['sort_order'] : (!empty($item['sort_order']) ? (int)$item['sort_order'] : 0);
		$data['status'] = isset($this->request->post['status']) ? (int)$this->request->post['status'] : (isset($item['status']) ? (int)$item['status'] : 1);
		$data['before_image_thumb'] = $data['before_image'] ? $this->model_tool_image->resize($data['before_image'], 200, 200) : '';
		$data['after_image_thumb'] = $data['after_image'] ? $this->model_tool_image->resize($data['after_image'], 200, 200) : '';

		$module_id_param = isset($this->request->get['module_id']) ? '&module_id=' . (int)$this->request->get['module_id'] : '';
		if (isset($this->request->get['xd_before_after_id'])) {
			$data['action'] = $this->url->link('extension/module/xd_before_after/editItem', 'user_token=' . $this->session->data['user_token'] . '&xd_before_after_id=' . (int)$this->request->get['xd_before_after_id'] . $module_id_param, true);
		} else {
			$data['action'] = $this->url->link('extension/module/xd_before_after/addItem', 'user_token=' . $this->session->data['user_token'] . $module_id_param, true);
		}
		$data['cancel'] = $this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token'] . $module_id_param, true);
		$data['upload'] = $this->url->link('extension/module/xd_before_after/upload', 'user_token=' . $this->session->data['user_token'], true);

		$data['breadcrumbs'] = array();
		$data['breadcrumbs'][] = array('text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true));
		$data['breadcrumbs'][] = array('text' => $this->language->get('text_extension'), 'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true));
		$data['breadcrumbs'][] = array('text' => $this->language->get('heading_title'), 'href' => $data['cancel']);

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/module/xd_before_after_form', $data));
	}

	private function validateModule() {
		if (!$this->user->hasPermission('modify', 'extension/module/xd_before_after')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}
		if (!isset($this->request->post['name']) || utf8_strlen(trim($this->request->post['name'])) < 3 || utf8_strlen($this->request->post['name']) > 64) {
			$this->error['name'] = $this->language->get('error_name');
		}
		return !$this->error;
	}

	private function validateItem() {
		if (!$this->user->hasPermission('modify', 'extension/module/xd_before_after')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}
		if (empty($this->request->post['title'])) {
			$this->error['warning'] = $this->language->get('error_title');
		}
		if (empty($this->request->post['before_image'])) {
			$this->error['warning'] = $this->language->get('error_before_image');
		}
		if (empty($this->request->post['after_image'])) {
			$this->error['warning'] = $this->language->get('error_after_image');
		}
		return !$this->error;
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
