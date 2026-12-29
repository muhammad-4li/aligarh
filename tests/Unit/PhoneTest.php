<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\TestCase;

/** The same cases as resources/js/lib/__tests__/contact.test.ts. */
class PhoneTest extends TestCase
{
    public function test_one_number_written_in_different_ways(): void
    {
        foreach (['0300-1234567' => '03001234567', '3001234567' => '03001234567', '(300) 123-4567' => '03001234567', '+92 (300) 1234567' => '+923001234567', '0092 300 1234567' => '+923001234567', '+92 0300 1234567' => '+923001234567', '021-34567890' => '02134567890', '' => ''] as $typed => $clean) {
            $this->assertSame($clean, Phone::clean((string) $typed), "clean {$typed}");
        }
        foreach (['0300-1234567', '3001234567', '923001234567', '+92 300 1234567', '00923001234567'] as $typed) {
            $this->assertSame('3001234567', Phone::core($typed), "core {$typed}");
        }
    }

    public function test_what_can_be_a_phone_number(): void
    {
        foreach (['', '03001234567', '3001234567', '021-34567890', '0213456789', '+923001234567', '923001234567', '+971501234567', '0800-12345', '111-222-333'] as $good) {
            $this->assertNull(Phone::problem($good), "good {$good}");
        }
        foreach (['34534563456', '0300123456', '030012345678', '+92300123', '021345', '45678901', '12345678', '00000000000', 'Ask the office', '0300-1234567 ext 2'] as $bad) {
            $this->assertNotNull(Phone::problem($bad), "bad {$bad}");
        }
    }
}
