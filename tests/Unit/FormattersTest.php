<?php

namespace Tests\Unit;

use App\Support\Formatters;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FormattersTest extends TestCase
{
    public function test_it_formats_dates_in_indonesian_dd_mmm_yyyy_jakarta_timezone(): void
    {
        $utcDate = Carbon::create(2026, 12, 19, 18, 30, 0, 'UTC');

        $this->assertSame('20 Des 2026', Formatters::date($utcDate));
        $this->assertSame('20 Des 2026, 01:30 WIB', Formatters::dateTime($utcDate));
        $this->assertSame('-', Formatters::date(null));
    }

    public function test_it_returns_appropriate_indonesian_greeting(): void
    {
        $morning = Carbon::create(2026, 12, 19, 8, 0, 0, 'Asia/Jakarta');
        $noon = Carbon::create(2026, 12, 19, 12, 30, 0, 'Asia/Jakarta');
        $afternoon = Carbon::create(2026, 12, 19, 16, 0, 0, 'Asia/Jakarta');
        $night = Carbon::create(2026, 12, 19, 21, 0, 0, 'Asia/Jakarta');

        $this->assertSame('Selamat pagi', Formatters::greeting($morning));
        $this->assertSame('Selamat siang', Formatters::greeting($noon));
        $this->assertSame('Selamat sore', Formatters::greeting($afternoon));
        $this->assertSame('Selamat malam', Formatters::greeting($night));
    }
}
