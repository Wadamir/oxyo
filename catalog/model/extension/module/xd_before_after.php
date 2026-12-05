<?php
class ModelExtensionModuleXdBeforeAfter extends Model {
	public function getActiveItems() {
		$query = $this->db->query("
			SELECT *
			FROM `" . DB_PREFIX . "xd_before_after`
			WHERE `status` = '1'
			ORDER BY `sort_order` ASC
		");

		return $query->rows;
	}

	public function getItemsByIds($item_ids) {
		$ids = array();
		foreach ($item_ids as $item_id) {
			$ids[] = (int)$item_id;
		}

		if (!$ids) {
			return array();
		}

		$query = $this->db->query("
			SELECT *
			FROM `" . DB_PREFIX . "xd_before_after`
			WHERE `xd_before_after_id` IN (" . implode(',', $ids) . ")
			AND `status` = '1'
			ORDER BY `sort_order` ASC
		");

		return $query->rows;
	}

	public function getItem($xd_before_after_id) {
		$query = $this->db->query("
			SELECT *
			FROM `" . DB_PREFIX . "xd_before_after`
			WHERE `xd_before_after_id` = '" . (int)$xd_before_after_id . "'
			AND `status` = '1'
			LIMIT 1
		");

		return $query->row;
	}
}
