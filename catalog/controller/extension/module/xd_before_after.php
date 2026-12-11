<?php
class ControllerExtensionModuleXdBeforeAfter extends Controller {
	public function index($setting = array()) {
		$this->load->language('extension/module/xd_before_after');
		$this->load->model('extension/module/xd_before_after');
		$this->load->model('tool/image');
		$setting = isset($setting['xd_before_after']) && is_array($setting['xd_before_after'])
			? $setting['xd_before_after']
			: $setting;

		$this->document->addStyle('catalog/view/javascript/xd_before_after/xd_before_after.css');
		$this->document->addScript('catalog/view/javascript/xd_before_after/xd_before_after.js');

		$data['text_before'] = $this->language->get('text_before');
		$data['text_after'] = $this->language->get('text_after');
		$data['text_no_results'] = $this->language->get('text_no_results');
		$data['text_heading'] = $this->language->get('text_heading');
		$width = !empty($setting['width']) ? (int)$setting['width'] : 430;
		$height = !empty($setting['height']) ? (int)$setting['height'] : 430;
		$data['width'] = max(100, min(2000, $width));
		$data['height'] = max(100, min(2000, $height));
		$background_color = isset($setting['background_color']) ? trim($setting['background_color']) : '';
		$text_color = isset($setting['text_color']) ? trim($setting['text_color']) : '';
		$valid_color = '/^(?:#[0-9a-f]{6}|rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}(?:\s*,\s*(?:0|1|0?\.\d+))?\s*\))$/i';
		$data['background_color'] = $background_color === '' || preg_match($valid_color, $background_color) ? $background_color : '';
		$data['text_color'] = $text_color === '' || preg_match($valid_color, $text_color) ? $text_color : '';
		$data['full_width'] = !isset($setting['full_width']) || (int)$setting['full_width'] === 1 ? '1' : '0';
		$data['background_color_enabled'] = '1';
		$data['background_image'] = !empty($setting['background_image']) ? $setting['background_image'] : '';
		$server = $this->config->get('config_ssl');
		if (!$this->config->get('config_secure')) {
			$server = $this->config->get('config_url');
		}
		$data['background_image_url'] = $data['background_image']
			? $server . 'image/' . $data['background_image']
			: '';
		$data['content_full_width'] = !isset($setting['content_full_width']) || (int)$setting['content_full_width'] === 1 ? '1' : '0';

		if (!empty($setting['module_description'][$this->config->get('config_language_id')]['heading'])) {
			$data['text_heading'] = html_entity_decode(
				$setting['module_description'][$this->config->get('config_language_id')]['heading'],
				ENT_QUOTES,
				'UTF-8'
			);
		}

		$item_ids = !empty($setting['item_ids']) && is_array($setting['item_ids']) ? $setting['item_ids'] : array();
		if ($item_ids) {
			$items = $this->model_extension_module_xd_before_after->getItemsByIds($item_ids);
		} else {
			$items = $this->model_extension_module_xd_before_after->getActiveItems();
		}

		$data['items'] = array();

		foreach ($items as $item) {
			$title = $item['title'];
			if (is_string($title) && $decoded_title = json_decode($title, true)) {
				$title = isset($decoded_title[$this->config->get('config_language_id')])
					? $decoded_title[$this->config->get('config_language_id')]
					: reset($decoded_title);
			}

			$data['items'][] = array(
				'xd_before_after_id' => $item['xd_before_after_id'],
				'title' => $title,
				'before_image' => $this->model_tool_image->resize($item['before_image'], $data['width'], $data['height']),
				'after_image' => $this->model_tool_image->resize($item['after_image'], $data['width'], $data['height']),
			);
		}

		return $this->load->view('extension/module/xd_before_after', $data);
	}
}
