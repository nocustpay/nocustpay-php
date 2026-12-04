<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Service;

use NoCustPay\Client;
use NoCustPay\CornerStyle;
use NoCustPay\Data\UpdateAppearanceData;
use NoCustPay\Tests\FakeTransport;
use PHPUnit\Framework\TestCase;

final class AppearanceServiceTest extends TestCase
{
    public function test_retrieve_maps_the_appearance_and_its_defaults(): void
    {
        $transport = FakeTransport::respondingWithData($this->appearance());

        $appearance = Client::make('key')->withTransport($transport)->appearance->retrieve();

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/appearance', $transport->lastRequest()->url());
        self::assertSame('#0f766e', $appearance->color('accent_color'));
        self::assertSame(['accent_color' => '#0f766e', 'panel_color' => '#161616', 'overlay_color' => '#0a0c149c'], $appearance->colors());
        self::assertSame(CornerStyle::ROUND, $appearance->cornerStyle());
        self::assertSame('inter', $appearance->font());
        self::assertFalse($appearance->glow());
        self::assertSame('#6140de', $appearance->defaults()->color('accent_color'));
        self::assertSame(CornerStyle::SOFT, $appearance->defaults()->cornerStyle());
        self::assertTrue($appearance->defaults()->glow());
    }

    public function test_update_patches_json_with_nulls(): void
    {
        $transport = FakeTransport::respondingWithData($this->appearance());

        Client::make('key')->withTransport($transport)->appearance->update(
            UpdateAppearanceData::make()->withColor('accent_color', '#0f766e')->withColor('panel_color', null)->withGlow(false)
        );

        self::assertSame('PATCH', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/appearance', $transport->lastRequest()->url());
        self::assertSame(['accent_color' => '#0f766e', 'panel_color' => null, 'glow' => false], $transport->lastJson());
    }

    /**
     * @return array<string, mixed>
     */
    private function appearance(): array
    {
        $defaults = [
            'accent_color' => '#6140de',
            'panel_color' => '#161616',
            'overlay_color' => '#0a0c149c',
            'corner_style' => 'soft',
            'font' => 'inter',
            'glow' => true,
        ];

        return array_merge($defaults, [
            'accent_color' => '#0f766e',
            'corner_style' => 'round',
            'glow' => false,
            'defaults' => $defaults,
        ]);
    }
}
