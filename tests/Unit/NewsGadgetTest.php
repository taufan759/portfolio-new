<?php

namespace Tests\Unit;

use App\Support\NewsFetcher;
use Tests\TestCase;

class NewsGadgetTest extends TestCase
{
    public function test_gadget_headlines_are_dropped_and_tech_headlines_kept(): void
    {
        $this->assertTrue(NewsFetcher::isGadget('Harga dan spesifikasi Xiaomi 16 di Indonesia'));
        $this->assertTrue(NewsFetcher::isGadget('The best laptop deals this week'));
        $this->assertFalse(NewsFetcher::isGadget('OpenAI rilis model baru untuk developer'));
        $this->assertFalse(NewsFetcher::isGadget('How AI agents change web development'));
    }
}
