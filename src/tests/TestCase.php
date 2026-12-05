<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // 手元の.envにStripeのキーがあっても、テストからStripeに接続しない
        config(['services.stripe.secret' => null, 'services.stripe.webhook_secret' => null]);
    }
}
