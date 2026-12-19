<?php

namespace Tests\Feature\Receiver;

use Tests\TestCase;

class PwaShellTest extends TestCase
{
    public function test_app_layout_links_manifest_and_ios_meta(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringContainsString('rel="manifest" href="/manifest.webmanifest"', $html);
        $this->assertStringContainsString('name="apple-mobile-web-app-capable" content="yes"', $html);
        $this->assertStringContainsString('rel="apple-touch-icon" href="/icons/apple-touch-icon.png"', $html);
        $this->assertStringContainsString('name="theme-color"', $html);
    }

    public function test_manifest_starts_the_installed_app_on_the_receiver(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);

        $this->assertSame('/app', $manifest['start_url'] ?? null);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('/', $manifest['scope'] ?? null);
        $sizes = array_column($manifest['icons'] ?? [], 'sizes');
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }
}
