<?php
class ControllerExtensionModuleXdBeforeAfter extends Controller {
	public function index($setting = array()) {
		$this->load->language('extension/module/xd_before_after');
		$this->load->model('extension/module/xd_before_after');
		$this->load->model('tool/image');

		$this->document->addStyle('catalog/view/javascript/xd_before_after/xd_before_after.css');
		$this->document->addScript('catalog/view/javascript/xd_before_after/xd_before_after.js');

		$data['text_before'] = $this->language->get('text_before');
		$data['text_after'] = $this->language->get('text_after');
		$data['text_no_results'] = $this->language->get('text_no_results');
		$data['text_heading'] = $this->language->get('text_heading');

		$item_ids = !empty($setting['item_ids']) && is_array($setting['item_ids']) ? $setting['item_ids'] : array();
		if ($item_ids) {
			$items = $this->model_extension_module_xd_before_after->getItemsByIds($item_ids);
		} else {
			$items = $this->model_extension_module_xd_before_after->getActiveItems();
		}

		$data['items'] = array();

		foreach ($items as $item) {
			$data['items'][] = array(
				'xd_before_after_id' => $item['xd_before_after_id'],
				'title' => $item['title'],
				'description' => $item['description'],
				'before_image' => $this->model_tool_image->resize($item['before_image'], 600, 600),
				'after_image' => $this->model_tool_image->resize($item['after_image'], 600, 600),
			);
		}

		return $this->load->view('extension/module/xd_before_after', $data);
	}
}
