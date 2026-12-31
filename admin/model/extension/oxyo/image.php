<?php

/**
 * Image filename conversion of the Oxyo theme panel (step 4 of the extraction).
 *
 * The admin controller used to own the whole flow: filesystem scan, rename plan,
 * database rewrite and cache purge. All of it now lives here, so it can be tested
 * without OpenCart (no registry, no session) and reused by CLI tools.
 *
 * The class produces no output at all: no echo, no header(), no response object.
 * The single way out is the callback registered with setProgressHandler(); every
 * message and the context array reach the browser (or the log) through it.
 *
 * Behaviour must stay identical to the controller code this was moved from: the
 * dry-run baseline (html/oxyo_baseline/convert_before.json) is compared byte for
 * byte by html/oxyo_dryrun_test.php.
 */
class ModelExtensionOxyoImage extends Model
{
    /**
     * Title of the progress list produced by reportList().
     *
     * The controller needs it to recognise those lines, because they are only
     * written to the log file when logging is enabled.
     *
     * @var string
     */
    const LIST_PROGRESS_TITLE = 'Proposed filenames';

    /**
     * Extensions the converter is allowed to plan a rename for.
     *
     * Mirrors what OpenCart itself accepts for uploads (admin/model/tool/image.php
     * validates against IMAGETYPE_JPEG/PNG/GIF/WEBP), so the converter never plans
     * a rename for a file the file manager could not serve anyway.
     *
     * Lowercase only: the value is compared after $naming->lower() (see convert()),
     * so 'JPG' matches but the literal must never be switched to mixed case.
     * Anything not listed is skipped on purpose: the file stays untouched on disk
     * and no database reference is rewritten for it. Do not add 'svg' here without
     * re-capturing html/oxyo_baseline/convert_before.json first.
     *
     * @var array
     */
    const CONVERTIBLE_EXTENSIONS = array('jpg', 'jpeg', 'png', 'gif', 'webp');

    /**
     * Naming helpers (Oxyo\Image), created lazily.
     *
     * @var \Oxyo\Image|null
     */
    private $naming = null;

    /**
     * Progress sink. The only channel to the outside world.
     *
     * @var callable|null
     */
    private $progress_handler = null;

    /**
     * Primary keys of the scanned tables, cached for the whole process.
     *
     * The old implementation used a function-level "static" cache, which is
     * per-function rather than per-instance; an instance property survives
     * several model objects (the loader can create more than one per request).
     *
     * @var array table => list of column names
     */
    private $primary_key_cache = array();

    /**
     * @param object|null $registry OpenCart registry, optional for CLI use
     */
    public function __construct($registry = null)
    {
        if ($registry !== null) {
            parent::__construct($registry);
        }
    }

    /**
     * Register the progress sink.
     *
     * @param callable|null $handler function($message, array $context)
     *
     * @return void
     */
    public function setProgressHandler($handler = null)
    {
        $this->progress_handler = $handler;
    }

    /**
     * Send one progress message to the registered handler.
     *
     * A handler that throws (a log write failing on a full disk, a closed output
     * buffer) must never abort the conversion: the exception is swallowed here,
     * which is exactly what the old logConvertImages() did around Log::write().
     *
     * @param string $message
     * @param array  $context
     *
     * @return void
     */
    public function report($message, $context = array())
    {
        if ($this->progress_handler === null) {
            return;
        }

        try {
            call_user_func($this->progress_handler, $message, (array)$context);
        } catch (\Throwable $exception) {
            // Ignore progress sink exceptions to avoid breaking the main flow.
        }
    }

    /**
     * Run the whole conversion: files 1, database 2, cache 3.
     *
     * The order of the four steps is load bearing: references are rewritten only
     * after every rename succeeded, and the cache is dropped last, because the
     * cache keys are built from the old filenames.
     *
     * @param bool $dry_run count instead of touching the filesystem/database
     *
     * @return array renamed, db_updates, cache_removed, errors
     */
    public function convert($dry_run = false)
    {
        $result = array(
            'renamed' => 0,
            'db_updates' => 0,
            'cache_removed' => 0,
            'errors' => array()
        );

        $image_root = rtrim(DIR_IMAGE, '/');
        $source_root = $image_root . '/catalog';
        $mapping = array();
        $planned_renames = array();

        $this->report('Step 1 started: scanning image files', array(
            'dry_run' => $dry_run ? 1 : 0,
            'source_root' => $source_root
        ));

        if (!is_dir($source_root)) {
            $this->report('Catalog directory not found', array('path' => $source_root));

            return $result;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source_root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        $files = array();

        foreach ($iterator as $file_info) {
            if ($file_info->isFile()) {
                $files[] = $file_info->getPathname();
            }
        }

        $this->report('Files scanned', array(
            'dry_run' => $dry_run ? 1 : 0,
            'source_root' => $source_root,
            'files_total' => count($files)
        ));

        $this->report('Step 1 finished: scanning image files', array('files_total' => count($files)));
        $this->report('Step 2 started: building conversion plan');

        // Longest path first, so a directory is renamed after its own children
        // and a name that only differs by case cannot be planned twice.
        usort($files, function ($a, $b) {
            return strlen($b) - strlen($a);
        });

        $naming = $this->getNameHelper();

        foreach ($files as $absolute_path) {
            $filename = $naming->safeBasenameForConvert($absolute_path);
            list($original_name, $original_ext) = $naming->splitFilenameAndExtension($filename);
            $extension = $naming->lower($original_ext);

            if (!in_array($extension, self::CONVERTIBLE_EXTENSIONS)) {
                continue;
            }

            $directory = dirname($absolute_path);

            $normalized_name = $naming->normalizeFilenameToLatin($filename);

            if ($normalized_name === $filename) {
                continue;
            }

            $target_name = $naming->buildUniqueFilenameForDirectory($directory, $normalized_name, $filename);
            $target_path = $directory . '/' . $target_name;

            if ($target_path === $absolute_path) {
                continue;
            }

            $old_relative = str_replace('\\', '/', substr($absolute_path, strlen($image_root . '/')));
            $new_relative = str_replace('\\', '/', substr($target_path, strlen($image_root . '/')));

            $planned_renames[] = $old_relative . ' => ' . $new_relative;

            if ($dry_run) {
                $mapping[$old_relative] = $new_relative;
                $result['renamed']++;
            } else {
                if (@rename($absolute_path, $target_path)) {
                    $mapping[$old_relative] = $new_relative;
                    $result['renamed']++;
                } else {
                    $result['errors'][] = 'rename_failed: ' . $absolute_path;
                    $this->report('Rename failed', array('path' => $absolute_path));
                }
            }
        }

        $this->reportList(self::LIST_PROGRESS_TITLE, $planned_renames);
        $this->report('Step 2 finished: conversion plan built', array('planned_total' => count($planned_renames)));

        if (!empty($mapping)) {
            $this->report('Step 3 started: database references processing', array(
                'mode' => $dry_run ? 'dry_run_count' : 'rewrite',
                'mapping_total' => count($mapping)
            ));

            if ($dry_run) {
                $result['db_updates'] = $this->countReferences($mapping);
            } else {
                $result['db_updates'] = $this->rewriteReferences($mapping);
            }

            $this->report('Step 3 finished: database references processing', array(
                'db_updates' => (int)$result['db_updates']
            ));
        } else {
            $this->report('Step 3 skipped: no files selected for conversion');
        }

        $this->report('Step 4 started: image cache processing', array(
            'mode' => $dry_run ? 'dry_run_count' : 'clear'
        ));

        $result['cache_removed'] = $dry_run
            ? $this->countCacheFiles()
            : $this->clearCacheFiles();

        $this->report('Step 4 finished: image cache processing', array(
            'cache_removed' => (int)$result['cache_removed']
        ));

        $this->report('Bulk conversion summary', array(
            'dry_run' => $dry_run ? 1 : 0,
            'mapping_count' => count($mapping),
            'renamed' => (int)$result['renamed'],
            'db_updates' => (int)$result['db_updates'],
            'cache_removed' => (int)$result['cache_removed']
        ));

        return $result;
    }

    /**
     * Report a list as one "count" line plus one line per item.
     *
     * This replaces the old controller-side logConvertImagesList(), which only ran
     * when the file log was enabled. The enable flag is not known here on purpose:
     * the controller decides inside the progress handler, so the number and the
     * order of the lines stay exactly the same.
     *
     * @param string $title
     * @param array  $items
     *
     * @return void
     */
    private function reportList($title, $items)
    {
        $this->report($title, array('count' => count($items)));

        foreach ($items as $item) {
            $this->report($title . ' item', array('value' => $item));
        }
    }

    /**
     * Rewrite image references in the database.
     *
     * @see processReferences()
     */
    public function rewriteReferences($mapping)
    {
        return $this->processReferences($mapping, false);
    }

    /**
     * Count the rows a rewrite would change (dry run).
     *
     * @see processReferences()
     */
    public function countReferences($mapping)
    {
        return $this->processReferences($mapping, true);
    }

    /**
     * Apply the whole rename mapping to the database in a single pass per column.
     *
     * The previous implementation ran "UPDATE ... SET col = REPLACE(...)" once per
     * mapping entry and text column, which corrupted data in three ways:
     *
     *  - a blind substring REPLACE cannot tell a path from a longer name that
     *    merely has it as a prefix, so references to files that were never renamed
     *    were rewritten as well;
     *  - each entry was applied to the output of the previous one, so when a new
     *    name contains another old name the path was renamed twice;
     *  - the "image/" and "/image/" variants were redundant: both contain the old
     *    relative path, so the first replacement already covered them (3 UPDATE +
     *    3 COUNT queries per column instead of 1 SELECT over the candidates).
     *
     * The mapping is now applied once per value through a single alternation
     * pattern (longest needle first, path-boundary assertions), and a row is
     * written only if the value really changes, so no path can be renamed twice.
     * The dry run uses the very same transformation, so the reported number is the
     * number of rows that would change - not LIKE hits, which were inflated
     * because the same row matched every variant.
     *
     * @return int changed rows
     */
    public function processReferences($mapping, $dry_run)
    {
        $mode = $dry_run ? 'count' : 'rewrite';
        $changed = 0;
        $naming = $this->getNameHelper();

        $this->report('DB ' . $mode . ' started', array('mapping_total' => count($mapping)));

        $pattern = $naming->buildImageReferencePattern($mapping);

        if ($pattern === null) {
            $this->report('DB ' . $mode . ' skipped: nothing to replace');

            return $changed;
        }

        $columns = $this->getImageTextColumns();

        if (empty($columns)) {
            $this->report('DB ' . $mode . ' skipped: no text columns found');

            return $changed;
        }

        $needles = $naming->sortedImageReferenceNeedles($mapping);

        if (empty($needles)) {
            $this->report('DB ' . $mode . ' skipped: nothing to search');

            return $changed;
        }

        foreach ($columns as $column) {
            $table = $column['TABLE_NAME'];
            $field = $column['COLUMN_NAME'];
            $primary_key = $this->getTablePrimaryKeyForConvert($table);

            if (empty($primary_key)) {
                // Without a primary key a single row cannot be addressed safely, and
                // a blind "WHERE field = value" update could touch other rows.
                $this->report('DB ' . $mode . ' skipped table without primary key', array('table' => $table));
                continue;
            }

            // All candidates are collected before the first UPDATE: rewriting while
            // scanning would let an already rewritten value be matched again.
            $rows = $this->getImageReferenceCandidates($table, $field, $primary_key, $needles);

            foreach ($rows as $row) {
                $original = isset($row[$field]) ? (string)$row[$field] : '';

                if ($original === '') {
                    continue;
                }

                $replaced = $naming->replaceImageReferencesInValue($original, $mapping, $pattern);

                // A null result means the pattern failed (e.g. malformed UTF-8);
                // writing it back would blank the value, so the row is left alone.
                if ($replaced === null || $replaced === $original) {
                    continue;
                }

                if (!$dry_run) {
                    $this->updateImageReferenceValue($table, $field, $primary_key, $row, $replaced);
                }

                $changed++;

                if ($changed % 100 === 0) {
                    $this->report('DB ' . $mode . ' progress', array(
                        'column' => $table . '.' . $field,
                        'changed_rows' => (int)$changed
                    ));
                }
            }

            $this->report('DB ' . $mode . ' column finished', array(
                'column' => $table . '.' . $field,
                'changed_rows' => (int)$changed
            ));
        }

        $this->report('DB ' . $mode . ' finished', array('changed_rows' => (int)$changed));

        return $changed;
    }

    /**
     * Number of entries in the image cache directory (dry run of step 4).
     *
     * @return int
     */
    public function countCacheFiles()
    {
        $cache_dir = rtrim(DIR_IMAGE, '/') . '/cache';

        $this->report('Cache count started', array('cache_dir' => $cache_dir));

        if (!is_dir($cache_dir)) {
            $this->report('Cache count skipped: cache dir not found', array('cache_dir' => $cache_dir));

            return 0;
        }

        $count = 0;
        $processed = 0;

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($cache_dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file_info) {
            $processed++;
            $count++;

            if ($processed % 250 === 0) {
                $this->report('Cache count progress', array(
                    'processed' => $processed,
                    'items_total' => (int)$count
                ));
            }
        }

        $this->report('Cache count finished', array('items_total' => (int)$count));

        return $count;
    }

    /**
     * Delete the image cache. OpenCart rebuilds it on demand, and every cached
     * thumbnail is keyed by the old filename, so a rename invalidates all of it.
     *
     * @return int removed files and directories
     */
    public function clearCacheFiles()
    {
        $cache_dir = rtrim(DIR_IMAGE, '/') . '/cache';

        $this->report('Cache clear started', array('cache_dir' => $cache_dir));

        if (!is_dir($cache_dir)) {
            $this->report('Cache clear skipped: cache dir not found', array('cache_dir' => $cache_dir));

            return 0;
        }

        $removed = 0;
        $processed = 0;

        // CHILD_FIRST so a directory is only removed after its content is gone.
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($cache_dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file_info) {
            $processed++;
            $path = $file_info->getPathname();

            if ($file_info->isDir()) {
                if (@rmdir($path)) {
                    $removed++;
                }
            } else {
                if (@unlink($path)) {
                    $removed++;
                }
            }

            if ($processed % 250 === 0) {
                $this->report('Cache clear progress', array(
                    'processed' => $processed,
                    'removed_items' => (int)$removed
                ));
            }
        }

        $this->report('Cache clear finished', array('removed_items' => (int)$removed));

        return $removed;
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
     * Primary key columns of a table, cached per process.
     *
     * @return array ordered list of column names (empty when there is no key)
     */
    public function getTablePrimaryKeyForConvert($table)
    {
        if (isset($this->primary_key_cache[$table])) {
            return $this->primary_key_cache[$table];
        }

        $this->primary_key_cache[$table] = array();

        // The name is interpolated into "SHOW KEYS", so only plain identifiers pass.
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            return $this->primary_key_cache[$table];
        }

        try {
            $query = $this->db->query("SHOW KEYS FROM `" . $table . "` WHERE Key_name = 'PRIMARY'");
        } catch (\Throwable $exception) {
            // The table can disappear between the INFORMATION_SCHEMA scan and this
            // call (and a wrong name simply does not exist): treat it as "no key"
            // instead of letting SHOW KEYS' SQL error abort the whole conversion.
            return $this->primary_key_cache[$table];
        }

        $seq = array();

        foreach ($query->rows as $row) {
            if (!empty($row['Column_name'])) {
                $seq[(int)$row['Seq_in_index']] = $row['Column_name'];
            }
        }

        ksort($seq);
        $this->primary_key_cache[$table] = array_values($seq);

        return $this->primary_key_cache[$table];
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

    /**
     * Naming helper, created on first use.
     *
     * The OpenCart autoloader maps "Oxyo\Image" to system/library/oxyo/image.php,
     * but CLI scripts that do not boot startup.php have no autoloader, hence the
     * explicit require as a fallback.
     *
     * @return \Oxyo\Image
     */
    private function getNameHelper()
    {
        if ($this->naming === null) {
            if (!class_exists('\Oxyo\Image')) {
                require_once DIR_SYSTEM . 'library/oxyo/image.php';
            }

            $this->naming = new \Oxyo\Image();
        }

        return $this->naming;
    }
}
