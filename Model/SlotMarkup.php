<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Model;

/**
 * The personalisation slot and variant markers (ADR-0693): which handle, key and
 * label may be written into the storefront HTML.
 *
 * The names, patterns and label cap are the slot markup contract in the Verity
 * monorepo (packages/pixel-sdk/test/fixtures/slot_markup_contract.json), which the
 * backend reader and the slot script read as well; the unit tests keep these
 * constants equal to it. A handle or key outside its pattern renders NO marker,
 * never an unmarked block: the reader would skip it without a word.
 */
class SlotMarkup
{
    /** The attribute that marks a slot; its value is the handle. */
    public const SLOT_ATTRIBUTE = 'data-vrt-slot';

    /** The attribute that marks a variant; its value is the key. */
    public const VARIANT_ATTRIBUTE = 'data-vrt-variant';

    /** The attribute that carries a variant's label for the Verity UI. */
    public const LABEL_ATTRIBUTE = 'data-vrt-label';

    /** A slot handle: the backend's SLOT_HANDLE_RE, matched in full. */
    public const HANDLE_PATTERN = '^[A-Za-z0-9_\-]{1,64}$';

    /** A variant key: the backend's CONTENT_VALUE_RE, matched in full. */
    public const KEY_PATTERN = '^[A-Za-z0-9_\-]{1,128}$';

    /** The reader keeps at most this many characters of a label. */
    public const MAX_LABEL_CHARS = 200;

    /**
     * Whitespace as Python's str.split() sees it (the reader collapses with it):
     * Unicode white space plus the separators U+001C-U+001F and U+0085.
     */
    private const WHITESPACE = '/[\s\x{1c}-\x{1f}\x{85}]+/u';

    /**
     * Whether a value is a valid slot handle.
     *
     * @param string $value
     * @return bool
     */
    public function isHandle(string $value): bool
    {
        return self::fullMatch(self::HANDLE_PATTERN, $value);
    }

    /**
     * Whether a value is a valid variant key.
     *
     * @param string $value
     * @return bool
     */
    public function isKey(string $value): bool
    {
        return self::fullMatch(self::KEY_PATTERN, $value);
    }

    /**
     * A label as the reader stores it: whitespace collapsed, trimmed, cut to 200 characters.
     *
     * An empty result means "no label attribute". A label that is not valid UTF-8
     * is dropped (the label is optional; the escaper would refuse it).
     *
     * @param string $value
     * @return string
     */
    public function label(string $value): string
    {
        $parts = preg_split(self::WHITESPACE, $value, -1, PREG_SPLIT_NO_EMPTY);
        if ($parts === false) {
            return '';
        }
        return mb_substr(implode(' ', $parts), 0, self::MAX_LABEL_CHARS, 'UTF-8');
    }

    /**
     * A full match: the D modifier keeps `$` from matching before a trailing newline.
     *
     * @param string $pattern
     * @param string $value
     * @return bool
     */
    private static function fullMatch(string $pattern, string $value): bool
    {
        return preg_match('/' . $pattern . '/D', $value) === 1;
    }
}
