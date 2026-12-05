<?php
class ControllerExtensionModuleXdBeforeAfter extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('extension/module/xd_before_after');
		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('extension/module/xd_before_after');
		$this->load->model('tool/image');

		// Получаем список элементов
		$filter_data = array();

		if (isset($this->request->get['page'])) {
			$filter_data['start'] = ($this->request->get['page'] - 1) * 20;
		} else {
			$filter_data['start'] = 0;
		}

		$filter_data['limit'] = 20;

		$items = $this->model_extension_module_xd_before_after->getItems($filter_data);
		$total = $this->model_extension_module_xd_before_after->getTotalItems();

		$data['items'] = array();

		foreach ($items as $item) {
			$data['items'][] = array(
				'xd_before_after_id' => $item['xd_before_after_id'],
				'title' => $item['title'],
				'before_image' => $item['before_image'] ? $this->model_tool_image->resize($item['before_image'], 50, 50) : '',
				'after_image' => $item['after_image'] ? $this->model_tool_image->resize($item['after_image'], 50, 50) : '',
				'status' => ($item['status'] ? $this->language->get('text_enabled') : $this->language->get('text_disabled')),
				'edit' => $this->url->link('extension/module/xd_before_after/edit', 'user_token=' . $this->session->data['user_token'] . '&xd_before_after_id=' . $item['xd_before_after_id']),
				'delete' => $this->url->link('extension/module/xd_before_after/delete', 'user_token=' . $this->session->data['user_token'] . '&xd_before_after_id=' . $item['xd_before_after_id'])
			);
		}

		$data['heading_title'] = $this->language->get('heading_title');
		$data['text_add'] = $this->language->get('text_add');
		$data['text_edit'] = $this->language->get('text_edit');
		$data['text_delete'] = $this->language->get('text_delete');
		$data['text_no_results'] = $this->language->get('text_no_results');
		$data['column_title'] = $this->language->get('column_title');
		$data['column_before_image'] = $this->language->get('column_before_image');
		$data['column_after_image'] = $this->language->get('column_after_image');
		$data['column_status'] = $this->language->get('column_status');
		$data['column_action'] = $this->language->get('column_action');
		$data['button_add'] = $this->language->get('button_add');

		$data['add'] = $this->url->link('extension/module/xd_before_after/add', 'user_token=' . $this->session->data['user_token']);
		$data['user_token'] = $this->session->data['user_token'];

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];
			unset($this->session->data['success']);
		}

		if (isset($this->session->data['error'])) {
			$data['error'] = $this->session->data['error'];
			unset($this->session->data['error']);
		}

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'user_token=' . $this->session->data['user_token']),
			'separator' => false
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module'),
			'separator' => ' :: '
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token']),
			'separator' => ' :: '
		);

		$data['header'] = $this->load->controller('common/header');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/module/xd_before_after', $data));
	}

	public function add() {
		$this->load->language('extension/module/xd_before_after');
		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('extension/module/xd_before_after');

		if ($this->request->method == 'POST' && $this->validateForm()) {
			$this->model_extension_module_xd_before_after->addItem($this->request->post);
			$this->session->data['success'] = $this->language->get('text_success');
			$this->response->redirect($this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token']));
		}

		$this->getForm();
	}

	public function edit() {
		$this->load->language('extension/module/xd_before_after');
		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('extension/module/xd_before_after');

		if ($this->request->method == 'POST' && $this->validateForm()) {
			$this->model_extension_module_xd_before_after->editItem($this->request->get['xd_before_after_id'], $this->request->post);
			$this->session->data['success'] = $this->language->get('text_success');
			$this->response->redirect($this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token']));
		}

		$this->getForm();
	}

	public function delete() {
		$this->load->language('extension/module/xd_before_after');

		$this->load->model('extension/module/xd_before_after');

		if ($this->request->method == 'POST') {
			$this->model_extension_module_xd_before_after->deleteItem($this->request->get['xd_before_after_id']);
			$this->session->data['success'] = $this->language->get('text_deleted');
			$this->response->redirect($this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token']));
		}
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

	protected function getForm() {
		$this->load->model('tool/image');

		$data['heading_title'] = $this->language->get('heading_title');
		$data['text_edit'] = $this->language->get('text_edit');
		$data['text_add'] = $this->language->get('text_add');
		$data['text_home'] = $this->language->get('text_home');
		$data['text_extension'] = $this->language->get('text_extension');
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
		$data['cancel'] = $this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token']);

		$data['error'] = $this->error;

		if (!isset($this->request->get['xd_before_after_id'])) {
			$data['action'] = $this->url->link('extension/module/xd_before_after/add', 'user_token=' . $this->session->data['user_token']);
			$data['xd_before_after_id'] = '';
			$data['title'] = '';
			$data['description'] = '';
			$data['before_image'] = '';
			$data['after_image'] = '';
			$data['sort_order'] = 0;
			$data['status'] = 1;
		} else {
			$data['action'] = $this->url->link('extension/module/xd_before_after/edit', 'user_token=' . $this->session->data['user_token'] . '&xd_before_after_id=' . $this->request->get['xd_before_after_id']);

			$item = $this->model_extension_module_xd_before_after->getItem($this->request->get['xd_before_after_id']);

			if ($item) {
				$data['xd_before_after_id'] = $item['xd_before_after_id'];
				$data['title'] = $item['title'];
				$data['description'] = $item['description'];
				$data['before_image'] = $item['before_image'];
				$data['after_image'] = $item['after_image'];
				$data['before_image_thumb'] = $item['before_image'] ? $this->model_tool_image->resize($item['before_image'], 200, 200) : '';
				$data['after_image_thumb'] = $item['after_image'] ? $this->model_tool_image->resize($item['after_image'], 200, 200) : '';
				$data['sort_order'] = $item['sort_order'];
				$data['status'] = $item['status'];
			}
		}

		if (!isset($data['before_image_thumb'])) {
			$data['before_image_thumb'] = '';
		}

		if (!isset($data['after_image_thumb'])) {
			$data['after_image_thumb'] = '';
		}

		$data['upload'] = $this->url->link('extension/module/xd_before_after/upload', 'user_token=' . $this->session->data['user_token']);

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'user_token=' . $this->session->data['user_token']),
			'separator' => false
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module'),
			'separator' => ' :: '
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/module/xd_before_after', 'user_token=' . $this->session->data['user_token']),
			'separator' => ' :: '
		);

		$data['header'] = $this->load->controller('common/header');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/module/xd_before_after_form', $data));
	}

	protected function validateForm() {
		if (!isset($this->request->post['title']) || empty($this->request->post['title'])) {
			$this->error[] = $this->language->get('error_title');
		}

		if (!isset($this->request->post['before_image']) || empty($this->request->post['before_image'])) {
			$this->error[] = $this->language->get('error_before_image');
		}

		if (!isset($this->request->post['after_image']) || empty($this->request->post['after_image'])) {
			$this->error[] = $this->language->get('error_after_image');
		}

		if (!isset($this->request->post['sort_order'])) {
			$this->request->post['sort_order'] = 0;
		}

		if (!isset($this->request->post['status'])) {
			$this->request->post['status'] = 0;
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
