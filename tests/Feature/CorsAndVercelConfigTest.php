<?php

namespace Tests\Feature;

use Tests\TestCase;

class CorsAndVercelConfigTest extends TestCase
{
    public function test_cors_allows_configured_frontend_origin(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'https://effectcam.vercel.app',
            'Access-Control-Request-Method' => 'GET',
        ])->options('/api/v1/health');

        $response->assertHeader('Access-Control-Allow-Origin', 'https://effectcam.vercel.app');
    }

    public function test_cors_rejects_unconfigured_origin(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'https://evil.example.com',
            'Access-Control-Request-Method' => 'GET',
        ])->options('/api/v1/health');

        $response->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_vercel_config_is_valid_for_serverless_php_and_git_autodeploy(): void
    {
        $path = base_path('vercel.json');
        $this->assertFileExists($path);

        $config = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($config);
        $this->assertNull($config['framework']);
        $this->assertSame('vercel-php@0.9.0', $config['functions']['api/index.php']['runtime'] ?? null);
        $this->assertSame(
            ['src' => '/(.*)', 'dest' => '/api/index.php'],
            end($config['routes'])
        );
        $this->assertNotFalse($config['git']['deploymentEnabled'] ?? true);
        $this->assertFileExists(base_path('api/index.php'));
        $this->assertFileExists(base_path('.vercelignore'));
    }
}
