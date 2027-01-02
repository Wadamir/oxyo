-- Oxyo product tabs migration

CREATE TABLE IF NOT EXISTS `oc_product_tabs` (
	`tab_id` int(11) NOT NULL AUTO_INCREMENT,
	`sort_order` int(3) NOT NULL DEFAULT '0',
	`status` tinyint(1) NOT NULL,
	`global` tinyint(1) NOT NULL,
	PRIMARY KEY (`tab_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `oc_product_tabs_description` (
	`tab_id` int(11) NOT NULL,
	`language_id` int(11) NOT NULL,
	`name` varchar(128) NOT NULL,
	`description` text NOT NULL,
	PRIMARY KEY (`tab_id`,`language_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `oc_product_tabs_to_category` (
	`tab_id` int(11) NOT NULL,
	`category_id` int(11) NOT NULL,
	PRIMARY KEY (`tab_id`,`category_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `oc_product_tabs_to_product` (
	`tab_id` int(11) NOT NULL,
	`product_id` int(11) NOT NULL,
	PRIMARY KEY (`tab_id`,`product_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;
