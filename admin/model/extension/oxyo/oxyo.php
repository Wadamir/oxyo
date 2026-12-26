<?php
class ModelExtensionOxyoOxyo extends Model
{

    public function getSettingValue($key, $store_id = 0)
    {
        $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "setting WHERE store_id = '" . (int)$store_id . "' AND `key` = '" . $this->db->escape($key) . "'");

        if ($query->num_rows) {
            $result = $query->row;

            if (!empty($result['serialized'])) {
                $result['value'] = json_decode($result['value'], true);
            }

            return $result['value'];
        } else {
            return null;
        }
    }

    /**
     * Load every setting row of a store with a single query.
     *
     * The panel reads ~70 values per page render; loading them one by one means
     * one query per value. The returned map is keyed by `key` (not by `code`),
     * exactly like getSettingValue(), which also ignores `code` when reading.
     *
     * @return array key => value (serialized rows are json_decode()d)
     */
    public function getAllSettingValues($store_id = 0)
    {
        $settings = array();

        $query = $this->db->query("SELECT `key`, `value`, `serialized` FROM " . DB_PREFIX . "setting WHERE store_id = '" . (int)$store_id . "'");

        foreach ($query->rows as $row) {
            // The first row wins, so a duplicated key coming from another `code`
            // resolves the same way getSettingValue() does (single row, no merge).
            if (array_key_exists($row['key'], $settings)) {
                continue;
            }

            $value = $row['value'];

            if (!empty($row['serialized'])) {
                $value = json_decode($value, true);
            }

            $settings[$row['key']] = $value;
        }

        return $settings;
    }

    /**
     * Save a single setting value for the given store/code/key pair.
     *
     * The row is always replaced (DELETE + INSERT) so the value is written for
     * this exact code: relying on an UPDATE alone would silently lose the value
     * when the same key is stored under a different code.
     */
    public function saveSettingValue($code, $key, $value, $store_id = 0)
    {
        $store_id = (int)$store_id;

        if (!is_string($code) || $code === '' || !is_string($key) || $key === '') {
            return false;
        }

        $this->db->query("DELETE FROM " . DB_PREFIX . "setting "
            . "WHERE store_id = '" . $store_id . "' "
            . "AND `code` = '" . $this->db->escape($code) . "' "
            . "AND `key` = '" . $this->db->escape($key) . "'");

        if (!is_array($value)) {
            // serialized = '0' is required: this schema has no default for the
            // column, so omitting it fails with "Field 'serialized' doesn't have
            // a default value" on a strict sql_mode.
            $this->db->query("INSERT INTO " . DB_PREFIX . "setting SET "
                . "store_id = '" . $store_id . "', "
                . "`code` = '" . $this->db->escape($code) . "', "
                . "`key` = '" . $this->db->escape($key) . "', "
                . "`value` = '" . $this->db->escape(is_scalar($value) || $value === null ? (string)$value : '') . "', "
                . "serialized = '0'");
        } else {
            // The second json_encode() argument is a bitmask of flags, not an
            // "associative" switch: never pass true there. Fall back to
            // JSON_INVALID_UTF8_SUBSTITUTE so a single malformed byte cannot turn
            // the whole value into an empty string (a silently wiped array).
            $encoded = json_encode($value);

            if ($encoded === false && defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
                $encoded = json_encode($value, JSON_INVALID_UTF8_SUBSTITUTE);
            }

            if ($encoded === false) {
                $encoded = '[]';
            }

            $this->db->query("INSERT INTO " . DB_PREFIX . "setting SET "
                . "store_id = '" . $store_id . "', "
                . "`code` = '" . $this->db->escape($code) . "', "
                . "`key` = '" . $this->db->escape($key) . "', "
                . "`value` = '" . $this->db->escape($encoded) . "', "
                . "serialized = '1'");
        }

        return true;
    }
}
