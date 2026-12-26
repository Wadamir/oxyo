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
            $this->db->query("INSERT INTO " . DB_PREFIX . "setting SET "
                . "store_id = '" . $store_id . "', "
                . "`code` = '" . $this->db->escape($code) . "', "
                . "`key` = '" . $this->db->escape($key) . "', "
                . "`value` = '" . $this->db->escape(is_scalar($value) || $value === null ? (string)$value : '') . "'");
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

    /**
     * Text columns of the prefixed tables that may hold image references.
     *
     * @return array rows with TABLE_NAME and COLUMN_NAME
     */
    public function getImageTextColumns()
    {
        $query = $this->db->query("SELECT TABLE_NAME, COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = '" . $this->db->escape(DB_DATABASE) . "' AND TABLE_NAME LIKE '" . $this->db->escape(DB_PREFIX) . "%' AND DATA_TYPE IN ('char','varchar','text','mediumtext','longtext')");
        return $query->rows;
    }

    /**
     * Primary key columns of a table, cached per request.
     *
     * @return array ordered list of column names (empty when there is no key)
     */
    public function getTablePrimaryKeyForConvert($table)
    {
        static $cache = array();
        if (isset($cache[$table])) {
            return $cache[$table];
        }
        $cache[$table] = array();
        // The name is interpolated into "SHOW KEYS", so only plain identifiers pass.
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            return $cache[$table];
        }
        $query = $this->db->query("SHOW KEYS FROM `" . $table . "` WHERE Key_name = 'PRIMARY'");
        $seq = array();
        foreach ($query->rows as $row) {
            if (!empty($row['Column_name'])) {
                $seq[(int)$row['Seq_in_index']] = $row['Column_name'];
            }
        }
        ksort($seq);
        $cache[$table] = array_values($seq);
        return $cache[$table];
    }

    /**
     * Rows of one column whose value may contain any of the given needles.
     *
     * The SELECT is chunked (20 needles per statement) and every value is read
     * before the first UPDATE: rewriting while scanning would let an already
     * rewritten value be matched again. Rows are keyed by their primary key, so
     * a row matched by several chunks is returned once.
     *
     * @return array rows (field plus primary key columns)
     */
    public function getImageReferenceCandidates($table, $field, array $primary_key, array $needles)
    {
        $rows = array();
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || empty($primary_key) || empty($needles)) {
            return $rows;
        }
        $quoted_field = '`' . str_replace('`', '``', $field) . '`';
        $select_fields = array($quoted_field);
        foreach ($primary_key as $pk_field) {
            $select_fields[] = '`' . str_replace('`', '``', $pk_field) . '`';
        }
        $select_fields = implode(', ', array_unique($select_fields));
        foreach (array_chunk($needles, 20) as $chunk) {
            $conditions = array();
            foreach ($chunk as $needle) {
                $conditions[] = $quoted_field . " LIKE '%" . $this->db->escape($this->escapeLikeWildcards($needle)) . "%'";
            }
            $query = $this->db->query("SELECT " . $select_fields . " FROM `" . $table . "` WHERE " . implode(' OR ', $conditions));
            foreach ($query->rows as $row) {
                $row_key = '';
                foreach ($primary_key as $pk_field) {
                    $row_key .= (isset($row[$pk_field]) ? (string)$row[$pk_field] : '') . '|';
                }
                if (!isset($rows[$row_key])) {
                    $rows[$row_key] = $row;
                }
            }
        }
        return $rows;
    }

    /**
     * Write one rewritten value back, addressed by the full primary key.
     *
     * A missing primary key column aborts the write: "WHERE field = value" would
     * otherwise be able to touch unrelated rows.
     */
    public function updateImageReferenceValue($table, $field, array $primary_key, array $row, $value)
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || empty($primary_key)) {
            return false;
        }
        $where = array();
        foreach ($primary_key as $pk_field) {
            if (!array_key_exists($pk_field, $row)) {
                return false;
            }
            $where[] = '`' . str_replace('`', '``', $pk_field) . "` = '" . $this->db->escape((string)$row[$pk_field]) . "'";
        }
        $quoted_field = '`' . str_replace('`', '``', $field) . '`';
        $this->db->query("UPDATE `" . $table . "` SET " . $quoted_field . " = '" . $this->db->escape((string)$value) . "' WHERE " . implode(' AND ', $where));
        return true;
    }

    /**
     * Escape LIKE wildcards so "_" and "%" inside a filename match literally.
     */
    private function escapeLikeWildcards($value)
    {
        $backslash = chr(92);
        return str_replace(
            array($backslash, '%', '_'),
            array($backslash . $backslash, $backslash . '%', $backslash . '_'),
            (string)$value
        );
    }
}
