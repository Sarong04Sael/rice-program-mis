<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivateStorageTest extends TestCase
{
    public function test_private_storage_is_not_served_over_http(): void
    {
        $this->assertFalse(config('filesystems.disks.local.serve'));

        $this->get('/storage/audit-probe.txt')->assertNotFound();
    }
}
