<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageFallbackRouteTest extends TestCase
{
    public function test_storage_fallback_route_serves_uploaded_webp_and_blocks_traversal(): void
    {
        $relative = 'uploads/hero/desktop/test-fallback-check.webp';
        Storage::disk('public')->put($relative, 'fake-webp-bytes');

        try {
            $response = $this->get('/storage/'.$relative);
            $response->assertOk();

            $this->get('/storage/../../.env')->assertNotFound();
        } finally {
            Storage::disk('public')->delete($relative);
        }
    }
}
