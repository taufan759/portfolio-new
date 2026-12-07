<?php

namespace Tests\Unit;

use App\Console\Commands\ImportMedium;
use PHPUnit\Framework\TestCase;

class MediumLangTest extends TestCase
{
    public function test_detects_indonesian_and_english(): void
    {
        $this->assertSame('id', ImportMedium::detectLang('<p>Saya menulis ini untuk diri saya yang dulu, dan itu tidak mudah.</p>'));
        $this->assertSame('en', ImportMedium::detectLang('<p>It is almost morning and the city is quiet, with the rest of the house asleep.</p>'));
    }
}
