<?php

namespace Tests\Unit;

use App\Services\ContainerParser;
use PHPUnit\Framework\TestCase;

class ContainerParserTest extends TestCase
{
    public function test_it_extracts_numbered_container_lists(): void
    {
        $raw = "1. TTNU1265553\n2. ECMU2761921\n3. CMAU2399907";
        $this->assertSame(['TTNU1265553', 'ECMU2761921', 'CMAU2399907'], (new ContainerParser)->parse($raw));
    }
}
