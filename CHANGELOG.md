# Changelog

## [0.2.2] - 2026-12-26

### Fixed

- Normalize horizontal whitespace inside straight double quotes and guillemets in `ArabicPunctuation::addSpaceAfterPunctuation()`.
- Preserve separator whitespace outside quotation marks.

## [0.2.0] - 2026-12-16

### Added

- **Number-to-words (تفقيط):** `Arabic::numberToWords()`, `Arabic::ordinal()` and `Arabic::currencyToWords()` with gender agreement, grammatical case, correct noun forms after numerals, 20 built-in currencies, custom currencies, and half-up decimal rounding.
- **Hijri dates:** `HijriDate`, `Arabic::toHijri()`, `Arabic::fromHijri()`, `Arabic::isHijriDate()`, Umm al-Qura (embedded table for 1300–1600 AH, verified day-by-day against ICU) and Civil calendars, moon-sighting day adjustment.
- **Date formatting:** `Arabic::formatDate()` with Arabic month and weekday names and Standard, Levant and Maghreb month sets; `Arabic::hijriMonthName()`, `monthName()`, `weekdayName()`.
- **Plural forms:** `Arabic::plural()` and `Arabic::pluralCategory()` using the six CLDR categories, compatible with the `zero|one|two|few|many|other` order of `trans_choice()`.
- **Presentation forms:** `Arabic::normalizePresentationForms()`; applied automatically by the `Display`, `Search` and `Slug` policies and by transliteration.
- **Keyboard layout fixing:** `Arabic::fixKeyboardLayout()` (`hgsghl` ⇄ `السلام`).
- **Phonetic keys:** `Arabic::phoneticKey()` and `Arabic::soundsLike()` for fuzzy name matching.
- **Profanity filter options:** `collapseRepeats` and `ignoreSeparators`, `Arabic::badWords()`.
- **Laravel:** rules `GraphemeLength`, `NoExcessiveRepetition`, `ArabicNumeric`, `NoPresentationForms`, `HijriDate`; Arabic and English validation messages with publishable language files; new `Str` macros; `arabicPhoneticColumns()` in `HasArabicSearchKeys`; `currency` and extra `profanity` config keys; container alias `ArabicSupport\ArabicManager`.
- **Twig:** optional `ArabicSupport\Twig\ArabicExtension`.
- `TransliterationEngine` enum (`Builtin`, `Icu`).
- Test suite (PHPUnit), GitHub Actions CI (PHP 8.2–8.4, prefer-lowest/stable, with and without `ext-intl`), generators for embedded data, `SECURITY.md`, `UPGRADE.md`.

### Changed

- **ASCII transliteration is now deterministic.** The built-in table is used on every server; ICU is opt-in through `TransliterationEngine::Icu`. Slugs generated with `ext-intl` may differ from earlier versions because ICU drops short vowels and varies by ICU version (for example `alrby` with ICU 74 versus `alarby` from the built-in table). See `UPGRADE.md`.
- `ArabicManager::containsBadWords()` now actually reads `php-arabic-support.profanity.words` when no list is passed.
- `HasArabicSlug` reads `slug.*` config values (mode, separator, max words, max length).
- Whitespace normalization keeps ZWNJ/ZWJ, the Arabic number signs, and emoji tag characters, and no longer treats unassigned code points as whitespace.
- `StringSupport::trim()` behaves the same on every PHP version (Unicode whitespace) and matches custom characters as code points.
- Name normalization rules apply at the start of a word only.
- Removed the unused `normalization` and `security` config keys that no code read.

### Fixed

- The README ASCII-slug example showed `dlil-almstkhdm-alarby-2026`, which neither engine ever produced; the documented output is now `dlyl-almstkhdm-alarby-2026`.
- **Security:** `Arabic::clean()` could turn escaped markup (`&lt;script&gt;`) back into real tags because whitespace normalization decoded HTML entities. Entities are now decoded before tags are stripped, `<script>`/`<style>` contents are dropped, and stripping repeats until stable.
- **Data loss:** `preg_replace(...) ?: ''` replaced the input `"0"` with an empty string and wiped text containing invalid UTF-8. All regex helpers now scrub invalid bytes and keep `"0"`.
- `fixPunctuation()` turned `example.com` into `example. com`, `10:30` into `10: 30`, `1,000` into `1, 000` and `https://` into `https: //`.
- `stripOrderedListPrefixes()` removed leading numbers such as `2026 تقرير` and `3.14`, and could swallow line breaks.
- `TextExcerpt` dropped a whole word when the cut fell on a word boundary and decoded entities twice.
- `safeFilename()` could exceed 255 bytes for long Arabic names and could return reserved Windows names (`con`, `nul`).
- `ArabicSlugger` mishandled multi-character separators.
- `UniqueSlugger` could loop forever with a callback that always reports a collision.
- `HasArabicSlug` ignored soft-deleted rows when checking uniqueness.
- `WhitespaceNormalizer::deepTrim($text, true)` removed the new lines it was told to keep.
- `ArabicInspector` ran one regex per character; it now counts with a single pass.
- Decomposed hamza/madda letters (alef + combining hamza) are composed even without `ext-intl`.

## [0.1.0]

Initial release: slugs, normalization policies, search keys, digits, cleaning, filenames, excerpts, names, profanity filtering, Laravel integration.
