<?php

if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}

$project_root = dirname(__DIR__);
chdir($project_root);

if (!is_file($project_root . '/admin/config.php') || filesize($project_root . '/admin/config.php') === 0) {
	fwrite(STDERR, "Error: admin/config.php not found or empty. Run OpenCart installation first.\n");
	exit(1);
}

require_once $project_root . '/admin/config.php';

$admin_index = @file_get_contents($project_root . '/admin/index.php');
if ($admin_index !== false && preg_match("/define\('VERSION',\s*'([^']+)'\)/", $admin_index, $matches)) {
	define('VERSION', $matches[1]);
} else {
	define('VERSION', '3.0.5.1');
}

require_once DIR_SYSTEM . 'startup.php';

foreach (array(DIR_CACHE, DIR_DOWNLOAD, DIR_LOGS, DIR_MODIFICATION, DIR_SESSION, DIR_UPLOAD) as $directory) {
	if (!is_dir($directory)) {
		mkdir($directory, 0775, true);
	}
}

$demo_store = isset($argv[1]) ? (int)$argv[1] : 1;
if ($demo_store < 1) {
	$demo_store = 1;
}

$registry = new Registry();

$config = new Config();
$config->load('default');
$config->load('admin');
$registry->set('config', $config);

$log = new Log($config->get('error_filename'));
$registry->set('log', $log);

$event = new Event($registry);
$registry->set('event', $event);

$loader = new Loader($registry);
$registry->set('load', $loader);

$request = new Request();
$registry->set('request', $request);

$response = new Response();
$response->addHeader('Content-Type: text/html; charset=utf-8');
$registry->set('response', $response);

$db = new DB(
	$config->get('db_engine'),
	$config->get('db_hostname'),
	$config->get('db_username'),
	$config->get('db_password'),
	$config->get('db_database'),
	$config->get('db_port')
);
$registry->set('db', $db);

$cache = new Cache($config->get('cache_engine'), $config->get('cache_expire'));
$registry->set('cache', $cache);

$url = new Url($config->get('site_url'), $config->get('site_ssl'));
$registry->set('url', $url);

$language = new Language($config->get('language_directory'));
$registry->set('language', $language);

$registry->set('document', new Document());

$session = new Session($config->get('session_engine'), $registry);
$registry->set('session', $session);
$session->start(bin2hex(random_bytes(16)));
$session->data['user_token'] = bin2hex(random_bytes(16));

$loader->model('setting/extension');
$extension = $registry->get('model_setting_extension');
if (!in_array('oxyo', $extension->getInstalled('theme'), true)) {
	$extension->install('theme', 'oxyo');
}

$loader->model('setting/setting');
$setting = $registry->get('model_setting_setting');

$theme_settings = array(
	'theme_oxyo_directory' => 'oxyo',
	'theme_oxyo_status' => 1,
	'theme_oxyo_product_limit' => 24,
	'theme_oxyo_product_limits_1' => '12,24,48,60',
	'theme_oxyo_product_limits_2' => '20,40,60,80',
	'theme_oxyo_product_description_length' => 120,
	'theme_oxyo_image_category_width' => 100,
	'theme_oxyo_image_category_height' => 100,
	'theme_oxyo_image_manufacturer_width' => 140,
	'theme_oxyo_image_manufacturer_height' => 100,
	'theme_oxyo_image_thumb_width' => 500,
	'theme_oxyo_image_thumb_height' => 450,
	'theme_oxyo_image_popup_width' => 1200,
	'theme_oxyo_image_popup_height' => 800,
	'theme_oxyo_image_product_width' => 220,
	'theme_oxyo_image_product_height' => 230,
	'theme_oxyo_image_additional_width' => 80,
	'theme_oxyo_image_additional_height' => 80,
	'theme_oxyo_image_related_width' => 220,
	'theme_oxyo_image_related_height' => 230,
	'theme_oxyo_image_compare_width' => 180,
	'theme_oxyo_image_compare_height' => 160,
	'theme_oxyo_image_wishlist_width' => 180,
	'theme_oxyo_image_wishlist_height' => 160,
	'theme_oxyo_image_cart_width' => 80,
	'theme_oxyo_image_cart_height' => 80,
	'theme_oxyo_image_location_width' => 220,
	'theme_oxyo_image_location_height' => 200
);

$setting->editSetting('theme_oxyo', $theme_settings, 0);
$setting->editSettingValue('config', 'config_theme', 'oxyo');
$setting->editSetting('theme_default', array(
	'theme_default_directory' => 'oxyo',
	'theme_default_status' => 1
), 0);

$loader->model('setting/modification');
$modification = $registry->get('model_setting_modification');
$xml_path = DIR_APPLICATION . 'view/javascript/oxyo/main_ocmod/oxyo_theme_3X.ocmod.xml';
$xml = is_file($xml_path) ? file_get_contents($xml_path) : '';
$modification_info = $modification->getModificationByCode('oxyo_theme');
if (!$modification_info) {
	$modification->addModification(array(
		'name' => 'Oxyo Theme',
		'code' => 'oxyo_theme',
		'extension_install_id' => 'oxyo_theme',
		'author' => 'XDomus.ru',
		'version' => 'v. 1.2.8.0',
		'link' => '',
		'xml' => $xml,
		'status' => 1
	));
}

$loader->controller('extension/module/oxyo_installer/createTables');

$loader->model('user/user_group');
$user_group = $registry->get('model_user_user_group');
$routes = array(
	'extension/oxyo/oxyo',
	'extension/oxyo/product_tabs',
	'extension/oxyo/productgroups',
	'extension/oxyo/question',
	'extension/oxyo/subscriber',
	'extension/oxyo/testimonial',
	'extension/blog/blog',
	'extension/blog/blog_category',
	'extension/blog/blog_comment',
	'extension/blog/blog_setting',
	'extension/module/oxyo_carousel',
	'extension/module/oxyo_categories',
	'extension/module/oxyo_content',
	'extension/module/oxyo_instagram',
	'extension/module/oxyo_layerslider',
	'extension/module/oxyo_megamenu',
	'extension/module/oxyo_products',
	'extension/module/oxyo_sorting',
	'extension/module/blog_latest',
	'extension/module/blog_category',
	'extension/onepagecheckout'
);
foreach ($routes as $route) {
	$user_group->addPermission(1, 'access', $route);
	$user_group->addPermission(1, 'modify', $route);
}

$setting->editSetting('oxyo_assets_version', array('oxyo_assets_version' => time()), 0);
$loader->model('setting/store');
$store_ids = $registry->get('model_setting_store')->getStores();
foreach ($store_ids as $store) {
	$setting->editSetting('oxyo_assets_version', array('oxyo_assets_version' => time()), (int)$store['store_id']);
}

$model_name = 'extension/oxyo/demo_stores/' . $demo_store . '/installer';
$model_path = 'model_extension_oxyo_demo_stores_' . $demo_store . '_installer';
if (!is_file(DIR_APPLICATION . 'model/extension/oxyo/demo_stores/' . $demo_store . '/installer.php')) {
	echo 'Error: Demo store #' . $demo_store . ' is not available.' . PHP_EOL;
	exit(1);
}

$loader->model($model_name);
$installer = $registry->get($model_path);
ob_start();
$installer->demoSetup();
ob_end_clean();

$session->close();
echo 'Oxyo demo store #' . $demo_store . ' has been installed.' . PHP_EOL;
