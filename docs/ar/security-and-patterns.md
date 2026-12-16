# الأمان والأنماط

قد يحتوي النص على محارف مخفية أو محارف تحكم في الاتجاه. هذه المحارف قد تكون صالحة Unicode لكنها خطرة في أسماء المستخدمين والملفات والتعليقات.

```php
use ArabicSupport\Cleaning\UnicodeSecurityCleaner;

$cleaner = new UnicodeSecurityCleaner();

$cleaner->hasBidiControls($text);
$cleaner->hasInvisibleCharacters($text);
$cleaner->clean($text);
```

`ArabicPatterns` هو مصدر regex المركزي:

```php
use ArabicSupport\Patterns\ArabicPatterns;

preg_match(ArabicPatterns::arabic(), $text);
preg_replace(ArabicPatterns::diacritics(), '', $text);
preg_match(ArabicPatterns::slug(), 'دليل-المستخدم');
```

## عقد تنظيف HTML

تُرجع `Arabic::clean()` و`Arabic::stripHtml()` **نصًا عاديًا**. تُفكّ كيانات HTML قبل إزالة الوسوم، فيُحذف الوسم المهرَّب مثل `&lt;script&gt;` بدل أن يعود وسمًا حقيقيًا. يُحذف محتوى عناصر `<script>` و`<style>` ويتكرر التجريد حتى يستقر النص.

يجب مع ذلك تهريب النص العادي عند طباعته داخل HTML (`{{ $text }}` في Blade و`|e` في Twig). هذه الحزمة ليست منقّي HTML للنصوص الغنية؛ استخدم منقّيًا بقائمة سماح مثل HTML Purifier عند الحاجة لإبقاء الوسوم.

لا يفك `WhitespaceNormalizer` (المستخدم في كل السياسات) أي كيانات سوى كيانات المسافة غير القابلة للكسر، ويحافظ على الواصل وغير الواصل (ZWJ/ZWNJ) ما لم تُستخدم `ArabicPolicy::Security`.

## UTF-8 غير الصالح

تنظّف كل الدوال المعتمدة على التعابير النمطية البايتات غير الصالحة وتتابع بدل إرجاع نص فارغ، ولا يتحول المدخل `"0"` إلى نص فارغ أبدًا.
