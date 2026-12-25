<?php

use modmore\SiteDashClient\System\DeliverabilityTest;
use PHPUnit\Framework\TestCase;

class DeliverabilityTestTest extends TestCase
{
    public function testAllowsSitedashAppSubdomainAddresses()
    {
        $this->assertTrue(DeliverabilityTest::isAllowedRecipient('abc123@tests.sitedash.app'));
        $this->assertTrue(DeliverabilityTest::isAllowedRecipient('x@mail.deliver.sitedash.app'));
    }

    public function testRejectsExternalAddresses()
    {
        $this->assertFalse(DeliverabilityTest::isAllowedRecipient('user@evil.com'));
        $this->assertFalse(DeliverabilityTest::isAllowedRecipient('not-an-email'));
        $this->assertFalse(DeliverabilityTest::isAllowedRecipient('user@sitedash.app.evil.com'));
    }
}
