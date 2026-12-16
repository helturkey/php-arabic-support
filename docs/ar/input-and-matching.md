# تصحيح الإدخال والمطابقة

## أشكال العرض (Presentation Forms)

النص المنسوخ من ملفات PDF والصور والأنظمة القديمة يحتوي كثيرًا على أشكال عرض عربية (U+FB50–FDFF وU+FE70–FEFF) مثل `ﻻ` و`ﷲ` و`ﺳﻼم`. تبدو كالحروف العادية لكنها تختلف عنها في المقارنة، فيفشل البحث والـ slug.

```php
Arabic::normalizePresentationForms('ﺳﻼم ﷲ'); // سلام الله
```

سياسات `Display` و`Search` و`Slug` تحوّلها تلقائيًا، أما `Strict` فلا. جدول التحويل مولَّد من بيانات Unicode NFKC ومضمّن، فلا يعتمد على `ext-intl`. تُظهر `Arabic::inspect()` المفتاح `has_presentation_forms`، وترفضها القاعدة `NoPresentationForms`.

## لوحة المفاتيح الخاطئة

```php
Arabic::fixKeyboardLayout('hgsghl');   // السلام
Arabic::fixKeyboardLayout('اثممخ');     // hello
```

يتبع التحويل تخطيط لوحة المفاتيح العربية (101). يُكتشف الاتجاه من الحروف أو مرّر `KeyboardDirection`. تُحوَّل افتراضيًا المفاتيح التي هي علامات ترقيم في QWERTY وحروف في العربية (`; ' , . / [ ] \``)؛ مرّر `convertPunctuation: false` للجمل التي تحتوي ترقيمًا حقيقيًا. الحروف اللاتينية الكبيرة تُعامل كالصغيرة إلا مع `shiftedKeys: true` (`H` ← `أ`).

## المطابقة الصوتية للأسماء

```php
Arabic::phoneticKey('محمد');                       // MHMD
Arabic::soundsLike('محمد', 'محمود');               // true
Arabic::soundsLike('ثروت', 'سروت');                // true
Arabic::soundsLike('عبد الله', 'عبدالله');         // true
```

يدمج المفتاح الحروف الملتبسة بين اللهجات (ت ط، ث س ص، ز ذ ظ، د ض، ك ق، ح ه)، ويحذف حروف المد، ويطوي التكرار، ويتجاهل المسافات و«ال» التعريف في أول الكلمة وتاء مربوطة/هاء في آخر الاسم. المفتاح مقصود أن يكون تقريبيًا: استخدمه لإيجاد المرشحين لا لإثبات التطابق.

مع Eloquent يمكن حفظ المفاتيح تلقائيًا:

```php
protected function arabicPhoneticColumns(): array
{
    return ['name' => 'name_phonetic'];
}
```

## جودة البحث

للتجذيع والتقطيع والتحليل الصرفي استخدم `helturkey/dujana-arabic-nlp` فوق `Arabic::searchKey()`.
