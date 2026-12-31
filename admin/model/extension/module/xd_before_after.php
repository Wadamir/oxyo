<?php
class ModelExtensionModuleXdBeforeAfter extends Model
{
    public function getItems($data = array())
    {
        $sql = "SELECT * FROM `" . DB_PREFIX . "xd_before_after`";

        if (isset($data['filter_title']) && !empty($data['filter_title'])) {
            $sql .= " WHERE `title` LIKE '%" . $this->db->escape($data['filter_title']) . "%'";
        }

        $sql .= " ORDER BY `sort_order` ASC";

        if (isset($data['start']) || isset($data['limit'])) {
            if ($data['start'] < 0) {
                $data['start'] = 0;
            }

            if ($data['limit'] < 1) {
                $data['limit'] = 20;
            }

            $sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
        }

        $query = $this->db->query($sql);

        return $query->rows;
    }

    public function getItem($xd_before_after_id)
    {
        $query = $this->db->query("
			SELECT *
			FROM `" . DB_PREFIX . "xd_before_after`
			WHERE `xd_before_after_id` = '" . (int)$xd_before_after_id . "'
			LIMIT 1
		");

        return $query->row;
    }

    public function getTotalItems($data = array())
    {
        $sql = "SELECT COUNT(*) as total FROM `" . DB_PREFIX . "xd_before_after`";

        if (isset($data['filter_title']) && !empty($data['filter_title'])) {
            $sql .= " WHERE `title` LIKE '%" . $this->db->escape($data['filter_title']) . "%'";
        }

        $query = $this->db->query($sql);

        return $query->row['total'];
    }

    public function addItem($data)
    {
        $this->db->query("
			INSERT INTO `" . DB_PREFIX . "xd_before_after` (
				`title`,
				`description`,
				`before_image`,
				`after_image`,
				`sort_order`,
				`status`,
				`date_added`,
				`date_modified`
			) VALUES (
				'" . $this->db->escape($data['title']) . "',
				'',
				'" . $this->db->escape($data['before_image']) . "',
				'" . $this->db->escape($data['after_image']) . "',
				'" . (int)$data['sort_order'] . "',
				'" . (int)$data['status'] . "',
				NOW(),
				NOW()
			)
		");

        return $this->db->getLastId();
    }

    public function editItem($xd_before_after_id, $data)
    {
        $this->db->query("
			UPDATE `" . DB_PREFIX . "xd_before_after` SET
				`title` = '" . $this->db->escape($data['title']) . "',
				`description` = '',
				`before_image` = '" . $this->db->escape($data['before_image']) . "',
				`after_image` = '" . $this->db->escape($data['after_image']) . "',
				`sort_order` = '" . (int)$data['sort_order'] . "',
				`status` = '" . (int)$data['status'] . "',
				`date_modified` = NOW()
			WHERE `xd_before_after_id` = '" . (int)$xd_before_after_id . "'
		");
    }

    public function deleteItem($xd_before_after_id)
    {
        $this->db->query("
			DELETE FROM `" . DB_PREFIX . "xd_before_after`
			WHERE `xd_before_after_id` = '" . (int)$xd_before_after_id . "'
		");
    }

    public function install()
    {
        $this->db->query("
			CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "xd_before_after` (
				`xd_before_after_id` int(11) NOT NULL AUTO_INCREMENT,
				`title` varchar(255) NOT NULL,
				`description` text,
				`before_image` varchar(255) NOT NULL,
				`after_image` varchar(255) NOT NULL,
				`sort_order` int(11) NOT NULL DEFAULT 0,
				`status` tinyint(1) NOT NULL DEFAULT 1,
				`date_added` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				`date_modified` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (`xd_before_after_id`),
				INDEX `status` (`status`),
				INDEX `sort_order` (`sort_order`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
		");

        // Create directory for images if it doesn't exist
        $path = DIR_IMAGE . 'catalog/xd_before_after/';
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
    }

    public function uninstall()
    {
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "xd_before_after`");
    }
}
