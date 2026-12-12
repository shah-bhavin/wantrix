<?php

namespace Tests\Unit;

use App\Support\Phone;
use App\Support\Placeholders;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    public function test_normalises_numbers(): void
    {
        $this->assertSame('919876543210', Phone::normalize('9876543210', '91'));
        $this->assertSame('919876543210', Phone::normalize('09876543210', '91'));
        $this->assertSame('919876543210', Phone::normalize('919876543210', '91'));
        $this->assertSame('919876543210', Phone::normalize('+91 98765-43210'));
        $this->assertSame('14155550123', Phone::normalize('+1 (415) 555-0123'));
        $this->assertSame('14155550123', Phone::normalize('0014155550123'));
        $this->assertNull(Phone::normalize('abc', '91'));
        $this->assertNull(Phone::normalize('', '91'));
    }

    public function test_placeholders_fill_nested_and_indexed_values(): void
    {
        $data = ['name' => 'Ravi', 'order' => ['id' => 55], 'line_items' => [['title' => 'Shoes']]];
        $this->assertSame('Hi Ravi, #55 Shoes', Placeholders::fill('Hi {{name}}, #{{order.id}} {{ line_items.0.title }}', $data));
        $this->assertSame('-', Placeholders::param('{{missing}}', $data));
        $this->assertSame('a b', Placeholders::param("a\n\n  b", []));
    }
}
