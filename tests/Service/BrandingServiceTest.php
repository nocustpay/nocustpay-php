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

        $branding = Client::make('key')->withTransport($transport)->branding->retrieve();

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/branding', $transport->lastRequest()->url());
        self::assertSame('Acme Pay', $branding->name());
        self::assertSame('Acme Pay', $branding->customName());
        self::assertSame('https://app.nocustpay.com/storage/icon.png', $branding->iconUrl());
        self::assertNull($branding->logoUrl());
        self::assertSame('https://app.nocustpay.com/storage/logo-dark.png', $branding->logoDarkUrl());
        self::assertNull($branding->logoLightUrl());
        self::assertSame('help@acme.example', $branding->supportEmail());
        self::assertNull($branding->supportUrl());
    }

    public function test_update_patches_json_with_nulls_and_removals(): void
    {
        $transport = FakeTransport::respondingWithData($this->branding());

        Client::make('key')->withTransport($transport)->branding->update(
            UpdateBrandingData::make()->withName('Acme Pay')->withSupportUrl(null)->removeLogoLight()
        );

        self::assertSame('PATCH', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/branding', $transport->lastRequest()->url());
        self::assertSame('application/json', $transport->lastRequest()->headers()['Content-Type']);
        self::assertSame(['name' => 'Acme Pay', 'support_url' => null, 'remove_logo_light' => true], $transport->lastJson());
    }

    public function test_upload_images_sends_multipart_parts(): void
    {
        $icon = $this->temporaryFile('icon.png', 'image-bytes');
        $logo = $this->temporaryFile('logo.webp', 'image-bytes');
        $transport = FakeTransport::respondingWithData($this->branding());

        $branding = Client::make('key')->withTransport($transport)->branding->uploadImages($icon, $logo);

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

        Client::make('key')->withTransport($transport)->branding->uploadImages(null, $logo);

        self::assertCount(1, $transport->lastRequest()->files());
        self::assertSame('logo', $transport->lastRequest()->files()[0]->name());
        self::assertSame('image/jpeg', $transport->lastRequest()->files()[0]->mimeType());
    }

    public function test_upload_images_sends_the_dark_and_light_logos(): void
    {
        $dark = $this->temporaryFile('logo-dark.png', 'image-bytes');
        $light = $this->temporaryFile('logo-light.png', 'image-bytes');
        $transport = FakeTransport::respondingWithData($this->branding());

        Client::make('key')->withTransport($transport)->branding->uploadImages(null, null, $dark, $light);

        $files = $transport->lastRequest()->files();
        self::assertCount(2, $files);
        self::assertSame('logo_dark', $files[0]->name());
        self::assertSame($dark, $files[0]->path());
        self::assertSame('logo_light', $files[1]->name());
        self::assertSame($light, $files[1]->path());
    }

    public function test_upload_images_needs_at_least_one_file(): void
    {
        $transport = new FakeTransport();

        $this->expectException(InvalidArgumentException::class);

        Client::make('key')->withTransport($transport)->branding->uploadImages(null, null);
    }

    public function test_upload_images_rejects_a_missing_file(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Client::make('key')->withTransport(new FakeTransport())->branding->uploadImages(__DIR__ . '/missing.png');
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
            'logo_dark_url' => 'https://app.nocustpay.com/storage/logo-dark.png',
            'logo_light_url' => null,
            'support_email' => 'help@acme.example',
            'support_url' => null,
        ];
    }
}
