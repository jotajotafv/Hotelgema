<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_decimal_amounts_do_not_accumulate_float_rounding_errors(): void
    {
        $this->assertSame(10, Money::cents('0.10'));
        $this->assertSame('0.30', Money::decimal(Money::cents('0.10') + Money::cents('0.20')));
        $this->assertSame(-25, Money::cents('-0.25'));
        $this->assertSame('Bs 1.234,50', Money::format('1234.50'));
    }
}
