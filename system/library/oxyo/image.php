<?php

namespace Oxyo;

/**
 * Image filename helpers for the Oxyo theme panel.
 *
 * Extracted from ControllerExtensionOxyoOxyo so the naming rules can be tested
 * and reused outside the admin controller. The class is stateless and becomes
 * autoloadable as Oxyo\Image, because the OpenCart library autoloader maps
 * "Oxyo\Image" to system/library/oxyo/image.php.
 *
 * Behaviour must stay identical to the old controller methods: the dry-run
 * baseline (html/oxyo_baseline/convert_before.json) is compared byte for byte.
 */
class Image
{
    /**
     * Lowercase helper with a fallback for the OpenCart utf8 helper.
     *
     * @param string $value
     *
     * @return string
     */
    public function lower($value)
    {
        if (function_exists('utf8_strtolower')) {
            return utf8_strtolower($value);
        }

        if (function_exists('mb_strtolower')) {
            return mb_strtolower($value, 'UTF-8');
        }

        return strtolower($value);
    }

    /**
     * Split a filename into name and extension.
     *
     * @param string $filename
     *
     * @return array array($name, $extension)
     */
    public function splitFilenameAndExtension($filename)
    {
        $dot_pos = strrpos($filename, '.');

        if ($dot_pos === false || $dot_pos === 0) {
            return array($filename, '');
        }

        return array(substr($filename, 0, $dot_pos), substr($filename, $dot_pos + 1));
    }

    /**
     * Basename that is safe for both unix and windows paths.
     *
     * @param string $path
     *
     * @return string
     */
    public function safeBasenameForConvert($path)
    {
        $path = str_replace('\\', '/', (string)$path);

        if ($path === '') {
            return '';
        }

        $parts = explode('/', $path);

        return (string)end($parts);
    }

    /**
     * Normalize a filename to latin letters, digits, "-" and "_" only.
     *
     * @param string $filename
     *
     * @return string
     */
    public function normalizeFilenameToLatin($filename)
    {
        list($name, $ext) = $this->splitFilenameAndExtension($filename);

        $name = $this->normalizeToUtf8ForConvert($name);
        $name = html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $name = preg_replace('/[\x00-\x1F\x7F]+/', '_', $name);
        $name = str_replace(array(' ', "\t", "\r", "\n"), '_', $name);
        $name = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $name);
        $name = $this->transliterateToLatinForConvert($name);
        $name = preg_replace('/[^A-Za-z0-9_-]+/', '_', $name);
        $name = preg_replace('/_+/', '_', $name);
        $name = preg_replace('/^-+/', '', $name);
        $name = preg_replace('/_+-+/', '_', $name);
        $name = trim($name, '_');
        $name = $this->lower($name);

        if ($name === '') {
            $name = 'file';
        }

        $ext = $this->lower($ext);

        return $name . ($ext !== '' ? '.' . $ext : '');
    }

    /**
     * Pick a free filename inside the directory, adding -1, -2, ... if needed.
     *
     * @param string $directory
     * @param string $filename
     * @param string $original_name
     *
     * @return string
     */
    public function buildUniqueFilenameForDirectory($directory, $filename, $original_name = '')
    {
        list($name, $ext) = $this->splitFilenameAndExtension($filename);
        $suffix = $ext !== '' ? '.' . $ext : '';
        $candidate = $name . $suffix;
        $i = 1;

        while (file_exists($directory . '/' . $candidate) && $candidate !== $original_name) {
            $candidate = $name . '-' . $i . $suffix;
            $i++;
        }

        return $candidate;
    }

    /**
     * Best effort conversion of a possibly broken string into valid UTF-8.
     *
     * @param string $value
     *
     * @return string
     */
    public function normalizeToUtf8ForConvert($value)
    {
        if (function_exists('mb_check_encoding') && mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }

        $encodings = array('UTF-8', 'Windows-1251', 'CP1251', 'CP866', 'KOI8-R', 'ISO-8859-5');

        $best_value = $value;
        $best_score = -1;

        foreach ($encodings as $encoding) {
            $converted = false;

            if (function_exists('iconv')) {
                $converted = @iconv($encoding, 'UTF-8//IGNORE', $value);
            }

            if (($converted === false || $converted === '') && function_exists('mb_convert_encoding')) {
                $converted = @mb_convert_encoding($value, 'UTF-8', $encoding);
            }

            if ($converted !== false && $converted !== '' && (!function_exists('mb_check_encoding') || mb_check_encoding($converted, 'UTF-8'))) {
                $score = preg_match_all('/[\p{L}\p{N}]/u', $converted, $matches);

                if ($score > $best_score) {
                    $best_score = $score;
                    $best_value = $converted;
                }
            }
        }

        return $best_value;
    }

    /**
     * Cyrillic to latin transliteration, with intl/iconv as a second pass.
     *
     * @param string $value
     *
     * @return string
     */
    public function transliterateToLatinForConvert($value)
    {
        $value = strtr($value, $this->transliterationMap());

        if (class_exists('Transliterator')) {
            $transliterator = \Transliterator::create('Any-Latin; Latin-ASCII');
            if ($transliterator) {
                $value = $transliterator->transliterate($value);
            }
        } elseif (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($converted !== false) {
                $value = $converted;
            }
        }

        return $value;
    }

    /**
     * Build one alternation pattern for the whole rename mapping.
     *
     * Longest needle first, so a full path always wins over its own prefix. The
     * lookbehind/lookahead keep a match on real path boundaries:
     *  - the lookbehind forbids starting inside a longer name, but deliberately
     *    allows "/" and "." so the "image/" and "/image/" prefixes still match;
     *  - the lookahead forbids stopping inside a longer name, including a longer
     *    extension ("x.jpg.bak", "x.jpg.webp") or a numeric suffix ("x.jpg2").
     *
     * No "u" modifier on purpose: byte-wise matching cannot fail on a value stored
     * in a broken encoding, and the generated names are ASCII anyway.
     *
     * @param array $mapping old relative path => new relative path
     *
     * @return string|null pattern, or null when there is nothing to replace
     */
    public function buildImageReferencePattern($mapping)
    {
        $quoted = array();

        foreach ($this->sortedImageReferenceNeedles($mapping) as $needle) {
            $quoted[] = preg_quote($needle, '#');
        }

        if (empty($quoted)) {
            return null;
        }

        return '#(?<![0-9A-Za-z_.-])(?:' . implode('|', $quoted) . ')(?![0-9A-Za-z_-]|[.][0-9A-Za-z])#';
    }

    /**
     * Apply the whole mapping to a single stored value in one pass.
     *
     * A blind str_replace/substring REPLACE cannot tell a path from a longer name
     * that merely has it as a prefix, and applying the entries one after another
     * renames a path twice when a new name contains another old name. Matching the
     * value once against the alternation pattern avoids both problems.
     *
     * @param string $value
     * @param array  $mapping
     * @param string $pattern optional prebuilt pattern (see buildImageReferencePattern())
     *
     * @return string|null null when the pattern failed (e.g. malformed UTF-8)
     */
    public function replaceImageReferencesInValue($value, $mapping, $pattern = null)
    {
        if ($pattern === null) {
            $pattern = $this->buildImageReferencePattern($mapping);
        }

        if ($pattern === null) {
            return $value;
        }

        $result = preg_replace_callback($pattern, function ($matches) use ($mapping) {
            return isset($mapping[$matches[0]]) ? $mapping[$matches[0]] : $matches[0];
        }, (string)$value);

        return $result;
    }

    /**
     * Mapping keys sorted by length, longest first, with a stable tie-break.
     *
     * @param array $mapping
     *
     * @return array list of non-empty string needles
     */
    public function sortedImageReferenceNeedles($mapping)
    {
        $needles = array();

        foreach (array_keys((array)$mapping) as $needle) {
            if (is_string($needle) && $needle !== '') {
                $needles[] = $needle;
            }
        }

        usort($needles, function ($a, $b) {
            $length_diff = strlen($b) - strlen($a);

            return $length_diff !== 0 ? $length_diff : strcmp($a, $b);
        });

        return $needles;
    }

    /**
     * Character map used by transliterateToLatinForConvert().
     *
     * Note: "ъ" and "ь" map to an empty string, so "съезд" becomes "sezd".
     *
     * @return array
     */
    public function transliterationMap()
    {
        static $map = null;

        if ($map !== null) {
            return $map;
        }

        $map = array(
            'А' => 'A',
            'Б' => 'B',
            'В' => 'V',
            'Г' => 'G',
            'Д' => 'D',
            'Е' => 'E',
            'Ё' => 'E',
            'Ж' => 'Zh',
            'З' => 'Z',
            'И' => 'I',
            'Й' => 'Y',
            'К' => 'K',
            'Л' => 'L',
            'М' => 'M',
            'Н' => 'N',
            'О' => 'O',
            'П' => 'P',
            'Р' => 'R',
            'С' => 'S',
            'Т' => 'T',
            'У' => 'U',
            'Ф' => 'F',
            'Х' => 'Kh',
            'Ц' => 'Ts',
            'Ч' => 'Ch',
            'Ш' => 'Sh',
            'Щ' => 'Shch',
            'Ъ' => '',
            'Ы' => 'Y',
            'Ь' => '',
            'Э' => 'E',
            'Ю' => 'Yu',
            'Я' => 'Ya',
            'а' => 'a',
            'б' => 'b',
            'в' => 'v',
            'г' => 'g',
            'д' => 'd',
            'е' => 'e',
            'ё' => 'e',
            'ж' => 'zh',
            'з' => 'z',
            'и' => 'i',
            'й' => 'y',
            'к' => 'k',
            'л' => 'l',
            'м' => 'm',
            'н' => 'n',
            'о' => 'o',
            'п' => 'p',
            'р' => 'r',
            'с' => 's',
            'т' => 't',
            'у' => 'u',
            'ф' => 'f',
            'х' => 'kh',
            'ц' => 'ts',
            'ч' => 'ch',
            'ш' => 'sh',
            'щ' => 'shch',
            'ъ' => '',
            'ы' => 'y',
            'ь' => '',
            'э' => 'e',
            'ю' => 'yu',
            'я' => 'ya'
        );

        return $map;
    }
}
