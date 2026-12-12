<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Model;

/**
 * The shape rules for the stored settings, with no Magento dependency.
 *
 * They mirror the rules Verity itself applies to the same values, so a value
 * saved here renders the same tag Verity would render:
 * - the site key is `pxs_` plus 32 lowercase hex characters;
 * - a search field selector is at most 500 UTF-16 code units and not made of
 *   CSS whitespace only (space, tab, LF, CR, FF);
 * - a OneTrust group id, with surrounding whitespace removed, is 1 to 32
 *   characters from A-Z, a-z, 0-9, `_` and `-`.
 *
 * Every pattern anchors its end with `\z`: a bare `$` also matches before a
 * trailing newline, which the browser-side rules refuse.
 */
class Validation
{
    public const SELECTOR_MAX_UTF16 = 500;

    private const SITE_KEY_PATTERN = '/^pxs_[0-9a-f]{32}\z/';

    private const CSS_BLANK_PATTERN = '/^[ \t\n\r\f]*\z/';

    private const ONETRUST_GROUP_PATTERN = '/^[A-Za-z0-9_-]{1,32}\z/';

    /**
     * Whitespace removed around a OneTrust group id: the set Python's
     * `str.strip()` removes (`str.isspace()`), which is what Verity strips.
     * PHP's `trim()` differs: it strips NUL and keeps form feed.
     */
    private const SURROUNDING_SPACE_PATTERN =
        '/^[\x{0009}-\x{000D}\x{001C}-\x{0020}\x{0085}\x{00A0}\x{1680}\x{2000}-\x{200A}'
        . '\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}]+|[\x{0009}-\x{000D}\x{001C}-\x{0020}'
        . '\x{0085}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}]+\z/u';

    /**
     * Whether the value is a Pixel site key.
     *
     * @param string $value
     * @return bool
     */
    public function isSiteKey(string $value): bool
    {
        return preg_match(self::SITE_KEY_PATTERN, $value) === 1;
    }

    /**
     * Whether the value holds only CSS whitespace (the empty string included).
     *
     * @param string $value
     * @return bool
     */
    public function isCssBlank(string $value): bool
    {
        return preg_match(self::CSS_BLANK_PATTERN, $value) === 1;
    }

    /**
     * The value's length in UTF-16 code units, as a browser's `string.length`.
     *
     * @param string $value valid UTF-8
     * @return int
     */
    public function utf16Length(string $value): int
    {
        return intdiv(strlen(mb_convert_encoding($value, 'UTF-16LE', 'UTF-8')), 2);
    }

    /**
     * Whether the value is a usable search field selector.
     *
     * Valid UTF-8, at most 500 UTF-16 code units and not CSS-blank. Whether it
     * is valid CSS only a browser can tell.
     *
     * @param string $value
     * @return bool
     */
    public function isSelector(string $value): bool
    {
        return mb_check_encoding($value, 'UTF-8')
            && $this->utf16Length($value) <= self::SELECTOR_MAX_UTF16
            && !$this->isCssBlank($value);
    }

    /**
     * Whether the value is a OneTrust group id exactly as stored (no stripping).
     *
     * @param string $value
     * @return bool
     */
    public function isOneTrustGroup(string $value): bool
    {
        return preg_match(self::ONETRUST_GROUP_PATTERN, $value) === 1;
    }

    /**
     * Whether the value is an ISO 4217 currency code as the loader reads it.
     *
     * @param string $value
     * @return bool
     */
    public function isCurrency(string $value): bool
    {
        return preg_match('/^[A-Z]{3}\z/', $value) === 1;
    }

    /**
     * The OneTrust group id without surrounding whitespace, or null when it is not one.
     *
     * The empty string is not a group id; callers treat an empty field as unset.
     *
     * @param string $value
     * @return string|null
     */
    public function normaliseOneTrustGroup(string $value): ?string
    {
        if (!mb_check_encoding($value, 'UTF-8')) {
            return null;
        }
        $stripped = preg_replace(self::SURROUNDING_SPACE_PATTERN, '', $value);
        if (!is_string($stripped) || preg_match(self::ONETRUST_GROUP_PATTERN, $stripped) !== 1) {
            return null;
        }
        return $stripped;
    }
}
