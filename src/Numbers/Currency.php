<?php

declare(strict_types=1);

namespace ArabicSupport\Numbers;

use ArabicSupport\Enums\Gender;
use ArabicSupport\Exceptions\InvalidNumberException;

/**
 * Describes a currency for spelled-out amounts (تفقيط).
 *
 * Built-in currencies are available through Currency::get('EGP'). Register your
 * own with Currency::register() or create an instance directly.
 */
final class Currency
{
    /** @var array<string,self>|null */
    private static ?array $registry = null;

    /**
     * @param  int  $subunitsPerUnit  Number of subunits in one unit: a power of ten such as 100 or 1000.
     */
    public function __construct(
        public readonly string $code,
        public readonly CurrencyUnit $major,
        public readonly CurrencyUnit $minor,
        public readonly int $subunitsPerUnit = 100,
    ) {
        if (preg_match('/^10+$/', (string) $subunitsPerUnit) !== 1) {
            throw new InvalidNumberException('The number of subunits per unit must be a power of ten such as 10, 100, or 1000.');
        }
    }

    /**
     * Get the number of decimal digits needed to express the subunit.
     */
    public function decimals(): int
    {
        return strlen((string) $this->subunitsPerUnit) - 1;
    }

    /**
     * Get a built-in or registered currency by ISO 4217 code.
     */
    public static function get(string $code): self
    {
        $code = strtoupper(trim($code));
        $registry = self::registry();

        if (! isset($registry[$code])) {
            throw new InvalidNumberException(sprintf('Unknown currency "%s". Register it with Currency::register().', $code));
        }

        return $registry[$code];
    }

    /**
     * Register or replace a currency definition.
     */
    public static function register(self $currency): void
    {
        $registry = self::registry();
        $registry[strtoupper($currency->code)] = $currency;
        self::$registry = $registry;
    }

    /**
     * List the available currency codes.
     *
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_keys(self::registry());
    }

    /**
     * Restore the built-in currency list (mainly useful in tests).
     */
    public static function reset(): void
    {
        self::$registry = null;
    }

    /**
     * @return array<string,self>
     */
    private static function registry(): array
    {
        if (self::$registry !== null) {
            return self::$registry;
        }

        $m = CurrencyUnit::masculine(...);
        $f = CurrencyUnit::feminine(...);

        $fils = $m('فلس', 'فلوس');
        $dirham = $m('درهم', 'دراهم');
        $centime = $m('سنتيم', 'سنتيمات');
        $qirsh = $m('قرش', 'قروش');

        return self::$registry = [
            'EGP' => new self('EGP', $m('جنيه', 'جنيهات', 'مصري'), $qirsh, 100),
            'SAR' => new self('SAR', $m('ريال', 'ريالات', 'سعودي'), $f('هللة', 'هللات'), 100),
            'AED' => new self('AED', $m('درهم', 'دراهم', 'إماراتي'), $fils, 100),
            'KWD' => new self('KWD', $m('دينار', 'دنانير', 'كويتي'), $fils, 1000),
            'QAR' => new self('QAR', $m('ريال', 'ريالات', 'قطري'), $dirham, 100),
            'BHD' => new self('BHD', $m('دينار', 'دنانير', 'بحريني'), $fils, 1000),
            'OMR' => new self('OMR', $m('ريال', 'ريالات', 'عماني'), $f('بيسة', 'بيسات'), 1000),
            'JOD' => new self('JOD', $m('دينار', 'دنانير', 'أردني'), $fils, 1000),
            'IQD' => new self('IQD', $m('دينار', 'دنانير', 'عراقي'), $fils, 1000),
            'LBP' => new self('LBP', $f('ليرة', 'ليرات', 'لبناني'), $qirsh, 100),
            'SYP' => new self('SYP', $f('ليرة', 'ليرات', 'سوري'), $qirsh, 100),
            'LYD' => new self('LYD', $m('دينار', 'دنانير', 'ليبي'), $dirham, 1000),
            'TND' => new self('TND', $m('دينار', 'دنانير', 'تونسي'), $m('مليم', 'مليمات'), 1000),
            'DZD' => new self('DZD', $m('دينار', 'دنانير', 'جزائري'), $centime, 100),
            'MAD' => new self('MAD', $m('درهم', 'دراهم', 'مغربي'), $centime, 100),
            'SDG' => new self('SDG', $m('جنيه', 'جنيهات', 'سوداني'), $qirsh, 100),
            'YER' => new self('YER', $m('ريال', 'ريالات', 'يمني'), $fils, 100),
            'USD' => new self('USD', $m('دولار', 'دولارات', 'أمريكي'), $m('سنت', 'سنتات'), 100),
            'EUR' => new self('EUR', new CurrencyUnit(Gender::Masculine, 'يورو', 'يوروان', 'يوروين', 'يورو', 'يورو'), $m('سنت', 'سنتات'), 100),
            'GBP' => new self('GBP', $m('جنيه', 'جنيهات', 'إسترليني'), $m('بنس', 'بنسات'), 100),
        ];
    }
}
