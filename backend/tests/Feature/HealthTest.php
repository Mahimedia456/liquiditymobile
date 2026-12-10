<?php
namespace Tests\Feature;
use Tests\TestCase;
class HealthTest extends TestCase {
    public function test_health_endpoint(): void {
        $this->getJson('/api/v1/health')->assertOk()->assertJson(['service'=>'liquiditybymurshid','status'=>'ok']);
    }
}
