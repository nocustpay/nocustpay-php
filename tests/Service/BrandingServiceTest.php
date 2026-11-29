<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Service;

use InvalidArgumentException;
use NoCustPay\Client;
use NoCustPay\Data\UpdateBrandingData;
use NoCustPay\Tests\CreatesTemporaryFiles;
use NoCustPay\Tests\FakeTransport;
use PHPUnit\Framework\TestCase;

final class BrandingServiceTest extends TestCase
{
    use CreatesTemporaryFiles;

    public function test_retrieve_maps_the_branding(): void
    {
        $transport = FakeTransport::respondingWithData($this->branding());

        $branding = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->branding->retrieve();

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/branding', $transport->lastRequest()->url());
        self::assertSame('Acme Pay', $branding->name());
        self::assertSame('Acme Pay', $branding->customName());
        self::assertSame('https://app.nocustpay.com/storage/icon.png', $branding->iconUrl());
        self::assertNull($branding->logoUrl());
        self::assertSame('#4f46e5', $branding->primaryColor());
        self::assertSame('#ffffff', $branding->primaryForeground());
        self::assertSame('#f8fafc', $branding->backgroundColor());
        self::assertSame('help@acme.example', $branding->supportEmail());
        self::assertNull($branding->supportUrl());
    }

    public function test_update_patches_json_with_nulls_and_removals(): void
    {
        $transport = FakeTransport::respondingWithData($this->branding());

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->branding->update(
            UpdateBrandingData::make()->withPrimaryColor('#0f766e')->withSupportUrl(null)->removeLogo()
        );

        self::assertSame('PATCH', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/branding', $transport->lastRequest()->url());
        self::assertSame('application/json', $transport->lastRequest()->headers()['Content-Type']);
        self::assertSame(['primary_color' => '#0f766e', 'support_url' => null, 'remove_logo' => true], $transport->lastJson());
    }

    public function test_upload_images_sends_multipart_parts(): void
    {
        $icon = $this->temporaryFile('icon.png', 'image-bytes');
        $logo = $this->temporaryFile('logo.webp', 'image-bytes');
        $transport = FakeTransport::respondingWithData($this->branding());

        $branding = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->branding->uploadImages($icon, $logo);

        $request = $transport->lastRequest();
        self::assertSame('POST', $request->method());
        self::assertSame('https://api.nocustpay.com/v1/branding/images', $request->url());
        self::assertNull($request->body());
        self::assertArrayNotHasKey('Content-Type', $request->headers());
        self::assertCount(2, $request->files());
        self::assertSame('icon', $request->files()[0]->name());
        self::assertSame($icon, $request->files()[0]->path());
        self::assertSame('icon.png', $request->files()[0]->fileName());
        self::assertSame('image/png', $request->files()[0]->mimeType());
        self::assertSame('logo', $request->files()[1]->name());
        self::assertSame('image/webp', $request->files()[1]->mimeType());
        self::assertSame('Acme Pay', $branding->name());
    }

    public function test_upload_images_can_send_only_the_logo(): void
    {
        $logo = $this->temporaryFile('logo.jpg', 'image-bytes');
        $transport = FakeTransport::respondingWithData($this->branding());

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->branding->uploadImages(null, $logo);

        self::assertCount(1, $transport->lastRequest()->files());
        self::assertSame('logo', $transport->lastRequest()->files()[0]->name());
        self::assertSame('image/jpeg', $transport->lastRequest()->files()[0]->mimeType());
    }

    public function test_upload_images_needs_at_least_one_file(): void
    {
        $transport = new FakeTransport();

        $this->expectException(InvalidArgumentException::class);

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->branding->uploadImages(null, null);
    }

    public function test_upload_images_rejects_a_missing_file(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Client('key', Client::DEFAULT_BASE_URL, new FakeTransport()))->branding->uploadImages(__DIR__ . '/missing.png');
    }

    /**
     * @return array<string, mixed>
     */
    private function branding(): array
    {
        return [
            'name' => 'Acme Pay',
            'custom_name' => 'Acme Pay',
            'icon_url' => 'https://app.nocustpay.com/storage/icon.png',
            'logo_url' => null,
            'primary_color' => '#4f46e5',
            'primary_foreground' => '#ffffff',
            'background_color' => '#f8fafc',
            'support_email' => 'help@acme.example',
            'support_url' => null,
        ];
    }
}
