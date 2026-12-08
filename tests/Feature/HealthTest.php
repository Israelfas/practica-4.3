<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_responde_200_con_status_ok(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('base_datos.conectada', true);
    }

    public function test_health_devuelve_el_request_id_del_proxy(): void
    {
        $this->getJson('/api/health', ['X-Request-ID' => 'prueba-123'])
            ->assertJsonPath('request_id', 'prueba-123');
    }
}
