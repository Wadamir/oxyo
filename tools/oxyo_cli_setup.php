<?php

if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}

$project_root = dirname(__DIR__);
chdir($project_root);

function oxyo_load_env($env_file) {
	if (!is_file($env_file)) {
		return;
	}

	$lines = file($env_file, FILE_IGNORE_NEW_LINES);
	if ($lines === false) {
		return;
	}

	foreach ($lines as $line) {
		$line = trim($line);
		if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
			continue;
		}

		list($name, $value) = explode('=', $line, 2);
		$name = trim($name);
		$value = trim($value);

		if ($name === '') {
			continue;
		}

		if (strlen($value) >= 2) {
			$first = $value[0];
			$last = substr($value, -1);
			if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
				$value = substr($value, 1, -1);
			}
		}

		if (getenv($name) === false) {
			putenv($name . '=' . $value);
			$_ENV[$name] = $value;
		}
	}
}

oxyo_load_env($project_root . '/.env');

$demo_store = isset($argv[1]) ? (int)$argv[1] : (int)getenv('DEMO_STORE');
if ($demo_store < 1) {
	$demo_store = 1;
}

if (!is_file($project_root . '/admin/config.php') || !is_file($project_root . '/config.php')) {
	$deploy_script = $project_root . '/deploy.sh';
	if (!is_file($deploy_script)) {
		fwrite(STDERR, "Error: OpenCart is not installed and deploy.sh was not found.\n");
		fwrite(STDERR, "Run the OpenCart installer or place deploy.sh in the project root.\n");
		exit(1);
	}

	if (getenv('OXYO_CLI_BOOTSTRAPPED') === '1') {
		fwrite(STDERR, "Error: deploy.sh did not create a valid OpenCart installation.\n");
		exit(1);
	}

	putenv('OXYO_CLI_BOOTSTRAPPED=1');
	putenv('DEMO_STORE=' . $demo_store);
	putenv('PHP_BIN=' . PHP_BINARY);
	passthru('bash ' . escapeshellarg($deploy_script) . ' start', $bootstrap_status);
	exit($bootstrap_status);
}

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
if (PHP_MAJOR_VERSION < 8 || (PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION < 1)) {
	fwrite(STDERR, "PHP8.1+ Required\n");
	exit(1);
}

foreach (array(DIR_CACHE, DIR_DOWNLOAD, DIR_LOGS, DIR_MODIFICATION, DIR_SESSION, DIR_UPLOAD) as $directory) {
	if (!is_dir($directory)) {
		mkdir($directory, 0775, true);
	}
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
$request->server['REMOTE_ADDR'] = '127.0.0.1';
$registry->set('request', $request);

$response = new Response();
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
$session->data['user_id'] = 1;

require_once DIR_SYSTEM . 'library/cart/user.php';
$registry->set('user', new \Cart\User($registry));

$db->query("DELETE FROM `" . DB_PREFIX . "extension` WHERE (`code` = 'hpmodel' OR `code` LIKE '%hpmodel%' OR `code` LIKE '%hyper%')");
$db->query("DELETE FROM `" . DB_PREFIX . "module` WHERE (`code` = 'hpmodel' OR `code` LIKE '%hpmodel%' OR `code` LIKE '%hyper%')");
$db->query("DELETE FROM `" . DB_PREFIX . "extension` WHERE `type` = 'module' AND `code` = 'oxyo_installer'");
$db->query("DELETE FROM `" . DB_PREFIX . "module` WHERE `code` = 'oxyo_installer'");
$db->query("DELETE FROM `" . DB_PREFIX . "modification` WHERE (`code` = 'hpmodel' OR `code` LIKE '%hpmodel%' OR `code` LIKE '%hyper%' OR `xml` LIKE '%hpmodel%' OR `xml` LIKE '%hyper_multi_product_models%')");
$db->query("DELETE FROM `" . DB_PREFIX . "event` WHERE (`code` = 'hpmodel' OR `code` LIKE '%hpmodel%' OR `code` LIKE '%hyper%')");

$show_tables = $db->query("SHOW TABLES");
foreach ($show_tables->rows as $row) {
	$table_name = reset($row);
	if (stripos($table_name, DB_PREFIX . 'hpmodel') === 0 || stripos($table_name, DB_PREFIX . 'hyper') === 0) {
		$db->query("DROP TABLE IF EXISTS `" . $db->escape($table_name) . "`");
	}
}

$user_groups = $db->query("SELECT user_group_id, permission FROM `" . DB_PREFIX . "user_group`");
foreach ($user_groups->rows as $group) {
	$permission = json_decode($group['permission'], true);
	if (!is_array($permission)) {
		continue;
	}
	foreach (array('access', 'modify') as $permission_type) {
		if (!isset($permission[$permission_type]) || !is_array($permission[$permission_type])) {
			continue;
		}
		$permission[$permission_type] = array_values(array_filter(
			$permission[$permission_type],
			function ($route) {
				return stripos($route, 'hpmodel') === false && stripos($route, 'hyper') === false;
			}
		));
	}
	$db->query(
		"UPDATE `" . DB_PREFIX . "user_group` SET permission = '" .
		$db->escape(json_encode($permission)) .
		"' WHERE user_group_id = '" . (int)$group['user_group_id'] . "'"
	);
}

$cache->delete('extension');
$cache->delete('module');

$hyper_tables = array(
	'hpmodel_links',
	'hpmodel_product_hidden',
	'hpmodel_to_store',
	'hpmodel_type'
);
foreach ($hyper_tables as $table) {
	$table_name = DB_PREFIX . $table;
	$table_exists = $db->query("SHOW TABLES LIKE '" . $db->escape($table_name) . "'");
	if ($table_exists->num_rows) {
		$db->query("DROP TABLE IF EXISTS `" . $table_name . "`");
	}
}

$hyper_paths = array(
	$project_root . '/admin/controller/extension/module/hpmodel.php',
	$project_root . '/admin/language/en-gb/extension/module/hpmodel.php',
	$project_root . '/admin/language/ru-ru/extension/module/hpmodel.php',
	$project_root . '/admin/language/uk-ua/extension/module/hpmodel.php',
	$project_root . '/admin/model/extension/module/hpmodel.php',
	$project_root . '/admin/view/template/extension/module/hpmodel.twig',
	$project_root . '/admin/view/template/extension/module/hpmodel_edit_type.twig',
	$project_root . '/admin/view/template/extension/module/hpmodel_list.twig',
	$project_root . '/catalog/controller/extension/module/hpmodel',
	$project_root . '/catalog/model/extension/module/hpmodel.php',
	$project_root . '/catalog/view/javascript/hpmodel',
	$project_root . '/catalog/view/theme/default/template/extension/module/hpmodel',
	$project_root . '/admin/view/javascript/hpmodel',
	$project_root . '/system/hyper_multi_product_models.ocmod.xml'
);
foreach ($hyper_paths as $path) {
	if (is_file($path) || is_link($path)) {
		unlink($path);
	} elseif (is_dir($path)) {
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
			RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ($iterator as $item) {
			if ($item->isDir()) {
				rmdir($item->getPathname());
			} else {
				unlink($item->getPathname());
			}
		}
		rmdir($path);
	}
}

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
$store_logo = 'catalog/oxyo-demo/sample-logo.png';
$edit_store_logo = function ($store_id) use ($db, $store_logo) {
	$logo_setting = $db->query(
		"SELECT `setting_id` FROM `" . DB_PREFIX . "setting` " .
		"WHERE `store_id` = '" . (int)$store_id . "' " .
		"AND `code` = 'config' " .
		"AND `key` = 'config_logo'"
	);
	if ($logo_setting->num_rows) {
		$db->query(
			"UPDATE `" . DB_PREFIX . "setting` " .
			"SET `value` = '" . $db->escape($store_logo) . "', `serialized` = '0' " .
			"WHERE `store_id` = '" . (int)$store_id . "' " .
			"AND `code` = 'config' " .
			"AND `key` = 'config_logo'"
		);
	} else {
		$db->query(
			"INSERT INTO `" . DB_PREFIX . "setting` " .
			"SET `store_id` = '" . (int)$store_id . "', `code` = 'config', " .
			"`key` = 'config_logo', `value` = '" . $db->escape($store_logo) . "', `serialized` = '0'"
		);
	}
};
$edit_store_logo(0);
$blog_settings = array(
	'blog_setting_post_date_added' => '1',
	'blog_setting_post_comments_count' => '1',
	'blog_setting_post_page_view' => '1',
	'blog_setting_post_author' => '1',
	'blog_setting_share' => '1',
	'blog_setting_post_thumb' => '1',
	'blog_setting_date_added' => '1',
	'blog_setting_comments_count' => '1',
	'blog_setting_page_view' => '1',
	'blog_setting_author' => '1',
	'blog_setting_rel_thumb' => '0',
	'blog_setting_rel_blog_per_row' => '2',
	'blog_setting_rel_prod_per_row' => '3',
	'blog_setting_rel_thumbs_w' => '570',
	'blog_setting_rel_thumbs_h' => '350',
	'blog_setting_rel_prod_height' => '334',
	'blog_setting_rel_prod_width' => '262',
	'blog_setting_blogs_per_page' => '5',
	'blog_setting_thumbs_w' => '1140',
	'blog_setting_thumbs_h' => '700',
	'blog_setting_layout' => '1'
);
foreach ($blog_settings as $key => $value) {
	$db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '0' AND `code` = 'blogsetting' AND `key` = '" . $db->escape($key) . "'");
	$db->query("INSERT INTO `" . DB_PREFIX . "setting` SET `store_id` = '0', `code` = 'blogsetting', `key` = '" . $db->escape($key) . "', `value` = '" . $db->escape($value) . "', `serialized` = '0'");
}

$loader->model('setting/modification');
$modification = $registry->get('model_setting_modification');
$xml_path = DIR_APPLICATION . 'view/javascript/oxyo/main_ocmod/oxyo_theme_3X.ocmod.xml';
$xml = is_file($xml_path) ? file_get_contents($xml_path) : '';
$system_ocmod = DIR_SYSTEM . 'oxyo_theme_3X.ocmod.xml';
if (is_file($system_ocmod)) {
	unlink($system_ocmod);
}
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
} else {
	$db->query(
		"UPDATE `" . DB_PREFIX . "modification` SET " .
		"`name` = 'Oxyo Theme', " .
		"`xml` = '" . $db->escape($xml) . "', " .
		"`status` = '1' " .
		"WHERE `code` = 'oxyo_theme'"
	);
}


$loader->model('user/user_group');
$user_group = $registry->get('model_user_user_group');
$user_group->addPermission(1, 'access', 'marketplace/modification');
$user_group->addPermission(1, 'modify', 'marketplace/modification');

try {
	$table_sql = array(
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "newsletter` (`id` int(11) NOT NULL AUTO_INCREMENT, `email` varchar(96) DEFAULT NULL, PRIMARY KEY (`id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "testimonial` (`testimonial_id` int(11) NOT NULL AUTO_INCREMENT, `name` varchar(64) NOT NULL, `image` varchar(255) NOT NULL, `org` varchar(64) DEFAULT NULL, `status` int(1) NOT NULL DEFAULT '0', PRIMARY KEY (`testimonial_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "testimonial_description` (`testimonial_id` int(11) NOT NULL, `language_id` int(11) NOT NULL, `description` text NOT NULL, PRIMARY KEY (`testimonial_id`,`language_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "testimonial_to_store` (`testimonial_id` int(11) NOT NULL, `store_id` int(11) NOT NULL, PRIMARY KEY (`testimonial_id`,`store_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "product_tabs` (`tab_id` int(11) NOT NULL AUTO_INCREMENT, `sort_order` int(3) NOT NULL DEFAULT '0', `status` tinyint(1) NOT NULL, `global` tinyint(1) NOT NULL, PRIMARY KEY (`tab_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "product_tabs_description` (`tab_id` int(11) NOT NULL, `language_id` int(11) NOT NULL, `name` varchar(128) NOT NULL, `description` text NOT NULL, PRIMARY KEY (`tab_id`,`language_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "product_tabs_to_category` (`tab_id` int(11) NOT NULL, `category_id` int(11) NOT NULL, PRIMARY KEY (`tab_id`,`category_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "product_tabs_to_product` (`tab_id` int(11) NOT NULL, `product_id` int(11) NOT NULL, PRIMARY KEY (`tab_id`,`product_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "question` (`question_id` int(11) NOT NULL AUTO_INCREMENT, `product_id` int(11) NOT NULL, `customer_id` int(11) NOT NULL, `author` varchar(255) NOT NULL, `email` varchar(255) NOT NULL, `text` text NOT NULL, `answer` text NOT NULL, `status` tinyint(1) NOT NULL, `notify` tinyint(1) NOT NULL DEFAULT '1', `date_added` datetime DEFAULT NULL, `date_modified` datetime DEFAULT NULL, PRIMARY KEY (`question_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "mega_menu` (`id` int(11) unsigned NOT NULL AUTO_INCREMENT, `parent_id` int(11) NOT NULL, `rang` int(11) NOT NULL, `icon` varchar(255) NOT NULL DEFAULT '', `name` text, `module_id` int(11), `link` text, `description` text, `new_window` int(11) NOT NULL DEFAULT '0', `status` int(11) NOT NULL DEFAULT '0', `disp_mobile_item` int(11) NOT NULL DEFAULT '1', `item_type` int(11) NOT NULL DEFAULT '1', `show_title` int(11) NOT NULL DEFAULT '0', `position` text, `submenu_width` text, `submenu_type` int(11) NOT NULL DEFAULT '0', `content_width` int(11) NOT NULL DEFAULT '12', `content_type` int(11) NOT NULL DEFAULT '0', `content` text, `icon_font` varchar(255) NOT NULL DEFAULT '', `class_menu` varchar(255), PRIMARY KEY (`id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog` (`blog_id` int(11) NOT NULL AUTO_INCREMENT, `allow_comment` int(1) NOT NULL DEFAULT '1', `count_read` int(11) NOT NULL DEFAULT '0', `sort_order` int(3) NOT NULL, `status` int(1) NOT NULL DEFAULT '1', `author` varchar(255) DEFAULT NULL, `date_added` datetime NOT NULL DEFAULT '0000-00-00 00:00:00', `image` varchar(255) DEFAULT NULL, `vk_video` text DEFAULT NULL, PRIMARY KEY (`blog_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_description` (`blog_id` int(11) NOT NULL, `language_id` int(11) NOT NULL, `title` varchar(128) NOT NULL, `page_title` varchar(255) NOT NULL, `meta_keyword` varchar(255) NOT NULL, `meta_description` varchar(255) NOT NULL, `short_description` text NOT NULL, `description` text NOT NULL, `tags` varchar(255) NOT NULL) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_category` (`blog_category_id` int(11) NOT NULL AUTO_INCREMENT, `parent_id` int(11) NOT NULL DEFAULT '0', `sort_order` int(3) NOT NULL DEFAULT '0', `date_added` datetime NOT NULL DEFAULT '0000-00-00 00:00:00', `status` int(1) NOT NULL DEFAULT '1', PRIMARY KEY (`blog_category_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_category_description` (`blog_category_id` int(11) NOT NULL, `language_id` int(11) NOT NULL, `name` varchar(255) NOT NULL, `page_title` varchar(255) NOT NULL, `meta_keywords` varchar(255) NOT NULL, `meta_description` varchar(255) NOT NULL, `description` text NOT NULL, PRIMARY KEY (`blog_category_id`,`language_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_category_to_layout` (`blog_category_id` int(11) NOT NULL, `store_id` int(11) NOT NULL, `layout_id` int(11) NOT NULL, PRIMARY KEY (`blog_category_id`,`store_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_category_to_store` (`blog_category_id` int(11) NOT NULL, `store_id` int(11) NOT NULL, PRIMARY KEY (`blog_category_id`,`store_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_comment` (`blog_comment_id` int(11) NOT NULL AUTO_INCREMENT, `blog_id` int(11) NOT NULL DEFAULT '0', `name` varchar(255) NOT NULL, `email` varchar(255) NOT NULL, `comment` text NOT NULL, `date_added` datetime DEFAULT NULL, `status` int(1) NOT NULL DEFAULT '1', PRIMARY KEY (`blog_comment_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_related` (`parent_blog_id` int(11) NOT NULL DEFAULT '0', `child_blog_id` int(11) NOT NULL DEFAULT '0') ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_related_products` (`blog_id` int(11) NOT NULL, `related_id` int(11) NOT NULL, PRIMARY KEY (`blog_id`,`related_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_to_category` (`blog_id` int(11) NOT NULL, `blog_category_id` int(11) NOT NULL, PRIMARY KEY (`blog_id`,`blog_category_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_to_layout` (`blog_id` int(11) NOT NULL, `store_id` int(11) NOT NULL, `layout_id` int(11) NOT NULL, PRIMARY KEY (`blog_id`,`store_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8",
		"CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blog_to_store` (`blog_id` int(11) NOT NULL, `store_id` int(11) NOT NULL) ENGINE=MyISAM DEFAULT CHARSET=utf8"
	);
	foreach ($table_sql as $sql) {
		$db->query($sql);
	}
	$mega_columns = array(
		'disp_mobile_item' => "ALTER TABLE `" . DB_PREFIX . "mega_menu` ADD `disp_mobile_item` int(11) NOT NULL DEFAULT '1'",
		'item_type' => "ALTER TABLE `" . DB_PREFIX . "mega_menu` ADD `item_type` int(11) NOT NULL DEFAULT '1'",
		'show_title' => "ALTER TABLE `" . DB_PREFIX . "mega_menu` ADD `show_title` int(11) NOT NULL DEFAULT '0'",
		'position' => "ALTER TABLE `" . DB_PREFIX . "mega_menu` ADD `position` text",
		'submenu_width' => "ALTER TABLE `" . DB_PREFIX . "mega_menu` ADD `submenu_width` text",
		'submenu_type' => "ALTER TABLE `" . DB_PREFIX . "mega_menu` ADD `submenu_type` int(11) NOT NULL DEFAULT '0'",
		'content_width' => "ALTER TABLE `" . DB_PREFIX . "mega_menu` ADD `content_width` int(11) NOT NULL DEFAULT '12'",
		'content_type' => "ALTER TABLE `" . DB_PREFIX . "mega_menu` ADD `content_type` int(11) NOT NULL DEFAULT '0'",
		'content' => "ALTER TABLE `" . DB_PREFIX . "mega_menu` ADD `content` text",
		'icon_font' => "ALTER TABLE `" . DB_PREFIX . "mega_menu` ADD `icon_font` varchar(255) NOT NULL DEFAULT ''",
		'class_menu' => "ALTER TABLE `" . DB_PREFIX . "mega_menu` ADD `class_menu` varchar(255)"
	);
	foreach ($mega_columns as $column => $alter_sql) {
		$column_exists = $db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "mega_menu` LIKE '" . $db->escape($column) . "'");
		if (!$column_exists->num_rows) {
			$db->query($alter_sql);
		}
	}
	echo 'Oxyo core tables created.' . PHP_EOL;
} catch (Throwable $exception) {
	fwrite(STDERR, 'Error: Oxyo table creation failed.' . PHP_EOL);
	fwrite(STDERR, get_class($exception) . ': ' . $exception->getMessage() . PHP_EOL);
	exit(1);
}

$db->query("UPDATE `" . DB_PREFIX . "modification` SET `status` = '0' WHERE `code` IN ('seogenerator-pro-oc3', 'RCSV OC3.0', 'RCSV simple (floor)')");

$loader->model('user/user_group');
$user_group = $registry->get('model_user_user_group');
$user_group->addPermission(1, 'access', 'marketplace/modification');
$user_group->addPermission(1, 'modify', 'marketplace/modification');
$setting->editSettingValue('config', 'config_limit_admin', 20);
$config->set('config_limit_admin', 20);
$modification_statuses = array();
$active_modifications = $db->query("SELECT `modification_id`, `code`, `status` FROM `" . DB_PREFIX . "modification`");
foreach ($active_modifications->rows as $active_modification) {
	$modification_statuses[$active_modification['modification_id']] = (int)$active_modification['status'];
	if ($active_modification['code'] !== 'oxyo_theme') {
		$db->query("UPDATE `" . DB_PREFIX . "modification` SET `status` = '0' WHERE `modification_id` = '" . (int)$active_modification['modification_id'] . "'");
	}
}
$db->query("UPDATE `" . DB_PREFIX . "modification` SET `status` = '1' WHERE `code` = 'oxyo_theme'");
$cli_response = $registry->get('response');
$registry->set('response', new class {
	public function redirect($url, $status = 302) {
		return;
	}
	public function setOutput($output) {
		return;
	}
});
try {
	$loader->controller('marketplace/modification/refresh', array('redirect' => 'common/dashboard'));
	echo 'Oxyo modification cache rebuilt.' . PHP_EOL;
} catch (Throwable $exception) {
	fwrite(STDERR, 'Warning: Automatic modification rebuild failed: ' . get_class($exception) . ': ' . $exception->getMessage() . PHP_EOL);
	fwrite(STDERR, 'Location: ' . $exception->getFile() . ':' . $exception->getLine() . PHP_EOL);
}
$registry->set('response', $cli_response);
foreach ($modification_statuses as $modification_id => $status) {
	$db->query("UPDATE `" . DB_PREFIX . "modification` SET `status` = '" . (int)$status . "' WHERE `modification_id` = '" . (int)$modification_id . "'");
}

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

$user_groups = $db->query("SELECT user_group_id, permission FROM `" . DB_PREFIX . "user_group`");
foreach ($user_groups->rows as $group) {
	$permission = json_decode($group['permission'], true);
	if (!is_array($permission)) {
		continue;
	}
	foreach (array('access', 'modify') as $permission_type) {
		if (isset($permission[$permission_type]) && is_array($permission[$permission_type])) {
			$permission[$permission_type] = array_values(array_unique($permission[$permission_type]));
		}
	}
	$db->query(
		"UPDATE `" . DB_PREFIX . "user_group` SET permission = '" .
		$db->escape(json_encode($permission)) .
		"' WHERE user_group_id = '" . (int)$group['user_group_id'] . "'"
	);
}

$setting->editSetting('oxyo_assets_version', array('oxyo_assets_version' => time()), 0);
$loader->model('setting/store');
$store_ids = $registry->get('model_setting_store')->getStores();
foreach ($store_ids as $store) {
	$setting->editSetting('oxyo_assets_version', array('oxyo_assets_version' => time()), (int)$store['store_id']);
	$edit_store_logo((int)$store['store_id']);
}

$model_name = 'extension/oxyo/demo_stores/' . $demo_store . '/installer';
$model_path = 'model_extension_oxyo_demo_stores_' . $demo_store . '_installer';
if (!is_file(DIR_APPLICATION . 'model/extension/oxyo/demo_stores/' . $demo_store . '/installer.php')) {
	echo 'Error: Demo store #' . $demo_store . ' is not available.' . PHP_EOL;
	exit(1);
}

try {
	$loader->model('catalog/product');
	$loader->model('catalog/category');
	$loader->model('catalog/manufacturer');
	$product_model = $registry->get('model_catalog_product');
	$category_model = $registry->get('model_catalog_category');
	$manufacturer_model = $registry->get('model_catalog_manufacturer');
	$product_ids = $db->query("SELECT `product_id` FROM `" . DB_PREFIX . "product`");
	foreach ($product_ids->rows as $product) {
		$product_model->deleteProduct((int)$product['product_id']);
	}
	$category_ids = $db->query("SELECT `category_id` FROM `" . DB_PREFIX . "category`");
	foreach ($category_ids->rows as $category) {
		$category_model->deleteCategory((int)$category['category_id']);
	}
	$manufacturer_ids = $db->query("SELECT `manufacturer_id` FROM `" . DB_PREFIX . "manufacturer`");
	foreach ($manufacturer_ids->rows as $manufacturer) {
		$manufacturer_model->deleteManufacturer((int)$manufacturer['manufacturer_id']);
	}
	echo 'Default catalog cleaned.' . PHP_EOL;
} catch (Throwable $exception) {
	fwrite(STDERR, 'Error: Default catalog cleanup failed.' . PHP_EOL);
	fwrite(STDERR, get_class($exception) . ': ' . $exception->getMessage() . PHP_EOL);
	exit(1);
}

$loader->model($model_name);
$installer = $registry->get($model_path);
try {
	$cli_response = $registry->get('response');
	$registry->set('response', new class {
		public function redirect($url, $status = 302) {
			return;
		}
		public function setOutput($output) {
			return;
		}
	});
	$installer->demoSetup();
} catch (Throwable $exception) {
	fwrite(STDERR, 'Error: Demo store #' . $demo_store . ' import failed.' . PHP_EOL);
	fwrite(STDERR, get_class($exception) . ': ' . $exception->getMessage() . PHP_EOL);
	fwrite(STDERR, 'File: ' . $exception->getFile() . ':' . $exception->getLine() . PHP_EOL);
	exit(1);
}

$db->query("DELETE FROM `" . DB_PREFIX . "extension` WHERE `type` = 'module' AND `code` = 'oxyo_installer'");
$db->query("DELETE FROM `" . DB_PREFIX . "module` WHERE `code` = 'oxyo_installer'");

$session->close();
echo 'Oxyo demo store #' . $demo_store . ' has been installed.' . PHP_EOL;
