<?php
declare(strict_types=1);

use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\I18n\I18n;
use Cake\I18n\Number;
use CakeBench\Suite;
use function Cake\I18n\__;
use function Cake\I18n\__n;

return function (Suite $suite): void {
    $suite->add('DateTime: parse 20 strings', fn(): Closure => function (): string {
        for ($i = 10; $i < 30; $i++) {
            $time = new DateTime("2026-01-{$i} 12:30:00");
        }

        return $time->format('c');
    });
    $suite->add('DateTime: modify + compare', function (): Closure {
        $start = new DateTime('2026-01-31 12:00:00');

        return fn(): array => [
            $start->addMonths(1)->subDays(3)->startOfDay()->format('c'),
            $start->greaterThan(new DateTime('2025-01-01')),
            $start->diffInDays(new DateTime('2026-03-01')),
        ];
    });
    $suite->add('DateTime: i18nFormat() + __toString()', function (): Closure {
        $time = new DateTime('2026-01-31 12:00:00');

        return fn(): array => [$time->i18nFormat('yyyy-MM-dd HH:mm'), (string)$time, $time->i18nFormat(IntlDateFormatter::FULL, null, 'de_AT')];
    });
    $suite->add('DateTime: timeAgoInWords()', function (): Closure {
        $time = new DateTime('2026-01-31 12:00:00');
        $from = new DateTime('2026-03-15 09:00:00');

        return fn() => $time->timeAgoInWords(['from' => $from, 'end' => '+1 year']);
    });
    $suite->add('Date: parse + addDays + format', fn(): Closure => fn() => (new Date('2026-01-31'))->addDays(40)->i18nFormat('dd.MM.yyyy'));
    $suite->add('Number: format, currency, percentage', fn(): Closure => fn(): array => [
        Number::format(1234567.891, ['places' => 2]),
        Number::currency(1234.5, 'EUR'),
        Number::toPercentage(45.5),
        Number::toReadableSize(123456789),
    ]);
    $suite->add('__() untranslated, 20 × with argument', fn(): Closure => function (): string {
        for ($i = 0; $i < 20; $i++) {
            $message = __('Hello {0}', $i);
        }

        return $message;
    });
    $suite->add('__() + __n() from .po catalogue', function (): Closure {
        I18n::setLocale('de');

        return fn(): array => [__('Save'), __('Hello {0}', 'Welt'), __n('{0} article', '{0} articles', 5, 5)];
    });
};
