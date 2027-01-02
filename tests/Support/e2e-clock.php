<?php

use Tests\Support\TestClock;

// CI-2027: nur aus AppServiceProvider unter APP_ENV=testing + E2E_SERVER=1 eingebunden.
if (class_exists(TestClock::class)) {
    TestClock::startForE2E();
}
