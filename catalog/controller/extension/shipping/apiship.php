<?php
class ControllerExtensionShippingApiship extends Controller {

	//public function __construct($params) {
	//	parent::__construct($params);

	//	$this->shipping_apiship_mode = $this->config->get('shipping_apiship_mode');

	//}

	private function writeExportLog($message) {
		$this->log->write($message);
		error_log('ApiShip: ' . $message);

		$candidates = array(
			DIR_LOGS . 'error.log',
			dirname(DIR_APPLICATION) . '/storage/logs/error.log',
			dirname(DIR_APPLICATION) . '/system/storage/logs/error.log',
			dirname(dirname(DIR_APPLICATION)) . '/storage/logs/error.log',
			(isset($_SERVER['DOCUMENT_ROOT']) ? rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/storage/logs/error.log' : ''),
			(isset($_SERVER['DOCUMENT_ROOT']) ? rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/system/storage/logs/error.log' : ''),
			'/var/www/hairpro/data/www/storage/logs/error.log',
			'/var/www/hairpro/data/www/hairpro.pro/system/storage/logs/error.log',
			'/var/www/hairpro/data/www/public_html/system/storage/logs/error.log'
		);

		foreach (array_unique($candidates) as $log_file) {
			$log_directory = dirname($log_file);

			if (is_dir($log_directory) && is_writable($log_directory)) {
				file_put_contents(
					$log_file,
					date('Y-m-d H:i:s') . ' - ' . $message . PHP_EOL,
					FILE_APPEND
				);
				break;
			}
		}
	}

	private function check_key() {
		$this->load->language('extension/shipping/apiship');
		$results = 	['status' => 'error', 'error' => 'Invalid key'];
		if (isset($this->request->get['key'])) 
		{
			if ($this->request->get['key'] == $this->config->get('shipping_apiship_cron_key'))
			{
				$results['status'] = 'ok';				
			}
		} 
		if ($results['status'] === 'error') {
			$this->writeExportLog(
				'ApiShip export invalid key: key_provided=' . (isset($this->request->get['key']) ? 'yes' : 'no')
			);
		}
		return $results;
	}


	public function set_point() {
		$this->load->model('extension/shipping/apiship');
		return $this->model_extension_shipping_apiship->set_point(); 
	}

	public function get_points() {
		$this->load->model('extension/shipping/apiship');
		return $this->model_extension_shipping_apiship->get_points(); 
	}

	public function export_order() {
		register_shutdown_function(function () {
			$error = error_get_last();
			if ($error && in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR), true)) {
				$this->writeExportLog(
					'ApiShip export fatal: ' . $error['message'] .
					' in ' . $error['file'] .
					' on line ' . $error['line']
				);
			}
		});

		$this->writeExportLog(
			'ApiShip export request: route=' . (isset($this->request->get['route']) ? $this->request->get['route'] : '') .
			', params=' . json_encode($this->request->get)
		);

		$results = $this->check_key();
		if ($results['status'] == 'ok') 
		{
			try {
				$this->load->model('extension/shipping/apiship');
				$results = $this->model_extension_shipping_apiship->export_order();
			} catch (\Throwable $exception) {
				$this->writeExportLog(
					'ApiShip export controller exception: ' . get_class($exception) .
					': ' . $exception->getMessage() .
					' in ' . $exception->getFile() .
					' on line ' . $exception->getLine() .
					PHP_EOL . $exception->getTraceAsString()
				);

				$results = array('error' => $this->language->get('shipping_apiship_error_timeout'));
			}
		}

		$this->response->addHeader('Content-Type: application/json');		
		$this->response->setOutput(json_encode($results)); 
	}

	public function cancel_order() {
		$results = $this->check_key();
		if ($results['status'] == 'ok') 
		{
			$this->load->model('extension/shipping/apiship');
			$results = $this->model_extension_shipping_apiship->cancel_order(); 
		}
		$this->response->addHeader('Content-Type: application/json');		
		$this->response->setOutput(json_encode($results)); 
	}

	public function import_orders() {
		$results = $this->check_key();
		if ($results['status'] == 'ok') 
		{
			$this->load->model('extension/shipping/apiship');
			$results = $this->model_extension_shipping_apiship->import_orders(); 
		}

		$this->response->addHeader('Content-Type: application/json');		
		$this->response->setOutput(json_encode($results)); 
	}

	public function export_orders() {
		$results = $this->check_key();
		if ($results['status'] == 'ok') 
		{
			$this->load->model('extension/shipping/apiship');
			$results = $this->model_extension_shipping_apiship->export_orders(); 
		}

		$this->response->addHeader('Content-Type: application/json');		
		$this->response->setOutput(json_encode($results)); 
	}

	public function get_label() {
		$this->load->model('extension/shipping/apiship');
		$results = $this->model_extension_shipping_apiship->get_label(); 
		$this->response->addHeader('Content-Type: application/json');		
		$this->response->setOutput(json_encode($results)); 

	}

	public function get_waybill() {
		$this->load->model('extension/shipping/apiship');
		$results = $this->model_extension_shipping_apiship->get_waybill(); 
		$this->response->addHeader('Content-Type: application/json');		
		$this->response->setOutput(json_encode($results)); 

	}

	public function get_order_params() {
		$this->load->model('extension/shipping/apiship');
		$results = $this->model_extension_shipping_apiship->get_order_params(); 
		$this->response->addHeader('Content-Type: application/json');		
		$this->response->setOutput(json_encode($results)); 

	}

	public function get_delivery_cost_original() {
		$this->load->model('extension/shipping/apiship');
		$results = $this->model_extension_shipping_apiship->get_delivery_cost_original(); 
		$this->response->addHeader('Content-Type: application/json');		
		$this->response->setOutput(json_encode($results)); 

	}

	public function get_last_tracing_id() {
		$this->load->model('extension/shipping/apiship');
		$results = $this->model_extension_shipping_apiship->get_last_tracing_id(); 
		$this->response->addHeader('Content-Type: application/json');		
		$this->response->setOutput(json_encode('x_tracing_id:' . $results)); 

	}

	public function get_point() {
		$this->load->model('extension/shipping/apiship');
		$results = $this->model_extension_shipping_apiship->get_point(); 
		$this->response->addHeader('Content-Type: application/json');		
		$this->response->setOutput(json_encode($results));
	}


}