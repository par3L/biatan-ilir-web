<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
 * pest-style feature tests run against a fresh in-memory database. class-based
 * PHPUnit tests declare their own `RefreshDatabase` trait and are unaffected.
 */
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature/Sid');
