<?php

namespace Tests\Unit;

use App\Support\Dates;
use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** How money and dates look on the SPA API. */
class ApiFormatTest extends TestCase
{
    public static function dates(): array
    {
        return [
            'ISO date' => ['2025-04-01', '2025-04-01'],
            'ISO date-time' => ['2025-04-01 13:45:00', '2025-04-01'],
            'legacy d/m/Y' => ['01/04/2025', '2025-04-01'],
            'zero date' => ['0000-00-00', null],
            'empty' => ['', null],
            'null' => [null, null],
            'DateTime' => [new \DateTimeImmutable('2026-03-31 23:59:59'), '2026-03-31'],
        ];
    }

    #[DataProvider('dates')]
    public function test_dates_are_sent_as_iso(mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, Dates::iso($value));
    }

    public function test_money_is_sent_as_a_two_place_string(): void
    {
        $this->assertSame('1500.00', Money::toApi(1500));
        $this->assertSame('1500.50', Money::toApi('1500.5'));
        $this->assertSame('0.00', Money::toApi(0));
        $this->assertSame('-250.00', Money::toApi(-250));
        $this->assertNull(Money::toApi(null));
    }

    public function test_money_from_the_api_is_whole_rupees(): void
    {
        $this->assertSame(1500, Money::fromApi('1500.00'));
        $this->assertSame(1501, Money::fromApi('1500.50'));
        $this->assertSame(1500, Money::fromApi(1500));
    }
}
