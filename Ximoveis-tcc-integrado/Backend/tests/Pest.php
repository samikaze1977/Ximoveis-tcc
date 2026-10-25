<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests need the Laravel application booted, so they are bound to
| Tests\TestCase. Unit tests are left on the plain PHPUnit TestCase on
| purpose: nothing there may touch the application or the database.
|
*/

pest()->extend(Tests\TestCase::class)->in('Feature');
