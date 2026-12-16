# Security and Patterns

## Unicode security

Arabic text may contain invisible controls, zero-width marks, and bidirectional controls. These characters may be valid Unicode, but they can be unsafe in usernames, filenames, public comments, and imported text.

```php
use ArabicSupport\Cleaning\UnicodeSecurityCleaner;

$cleaner = new UnicodeSecurityCleaner();

$cleaner->hasBidiControls($text);
$cleaner->hasInvisibleCharacters($text);
$cleaner->clean($text);
```

## ArabicPatterns

`ArabicPatterns` centralizes reusable regex fragments and complete patterns.

```php
use ArabicSupport\Patterns\ArabicPatterns;

preg_match(ArabicPatterns::arabic(), $text);
preg_replace(ArabicPatterns::diacritics(), '', $text);
preg_match(ArabicPatterns::slug(), 'دليل-المستخدم');
```

Keep regex definitions in `ArabicPatterns` and behavior in cleaner/normalizer classes.

## HTML cleaning contract

`Arabic::clean()` and `Arabic::stripHtml()` return **plain text**. HTML entities are decoded before tags are stripped, so escaped markup such as `&lt;script&gt;` is removed instead of becoming real markup. The contents of `<script>` and `<style>` elements are dropped, and stripping repeats until the text is stable.

Plain text must still be escaped when it is printed into HTML (`{{ $text }}` in Blade, `|e` in Twig). This package is not an HTML sanitizer for rich text; use a dedicated allow-list sanitizer such as HTML Purifier when you must keep markup.

`WhitespaceNormalizer` (used by every policy) never decodes entities except non-breaking-space entities, and keeps the zero-width joiner and non-joiner unless `ArabicPolicy::Security` is used.

## Invalid UTF-8

All regex-based helpers scrub invalid UTF-8 bytes and continue instead of returning an empty string, and a `"0"` input is never turned into an empty string.
