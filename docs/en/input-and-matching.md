# Input Fixing and Matching

## Presentation forms

Text copied from PDFs, images, and legacy systems often contains Arabic Presentation Forms (U+FB50–FDFF, U+FE70–FEFF) such as `ﻻ`, `ﷲ`, or `ﺳﻼم`. They look the same as normal letters but compare as different characters, so searches and slugs fail.

```php
Arabic::normalizePresentationForms('ﺳﻼم ﷲ'); // سلام الله
```

`ArabicPolicy::Display`, `Search`, and `Slug` convert presentation forms automatically; `Strict` does not. The mapping table is generated from Unicode NFKC data and embedded, so results do not depend on `ext-intl`. `Arabic::inspect()` reports `has_presentation_forms`, and the `NoPresentationForms` rule rejects them.

## Wrong keyboard layout

```php
Arabic::fixKeyboardLayout('hgsghl');   // السلام
Arabic::fixKeyboardLayout('اثممخ');     // hello
```

The mapping follows the standard Arabic (101) layout. The direction is detected from the letters, or pass a `KeyboardDirection`. Keys that are punctuation on QWERTY but letters on the Arabic layout (`; ' , . / [ ] \``) are converted by default; pass `convertPunctuation: false` for sentences with real punctuation. Uppercase Latin letters convert like lowercase ones unless `shiftedKeys: true` is used (`H` → `أ`).

## Phonetic name matching

```php
Arabic::phoneticKey('محمد');                       // MHMD
Arabic::soundsLike('محمد', 'محمود');               // true
Arabic::soundsLike('ثروت', 'سروت');                // true
Arabic::soundsLike('عبد الله', 'عبدالله');         // true
```

The key merges letters that are commonly confused across dialects (ت ط, ث س ص, ز ذ ظ, د ض, ك ق, ح ه), drops long vowels, collapses repeats, and ignores spaces, a leading `ال`, and a trailing ة/ه. It is intentionally lossy: use it to find candidates, not to prove identity.

With Eloquent, store keys automatically:

```php
protected function arabicPhoneticColumns(): array
{
    return ['name' => 'name_phonetic'];
}
```

## Search quality

For stemming, tokenization, and morphology use `helturkey/dujana-arabic-nlp` on top of `Arabic::searchKey()`.
