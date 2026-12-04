<?php

declare(strict_types=1);

namespace NoCustPay\Service;

use NoCustPay\Branding;
use NoCustPay\Data\UpdateBrandingData;
use NoCustPay\Http\Requester;

final class BrandingService
{
    private Requester $requester;

    public function __construct(Requester $requester)
    {
        $this->requester = $requester;
    }

    public function retrieve(): Branding
    {
        return Branding::fromArray($this->requester->get('/branding'));
    }

    public function update(UpdateBrandingData $changes): Branding
    {
        return Branding::fromArray($this->requester->patch('/branding', $changes->toArray()));
    }

    public function uploadImages(
        ?string $iconPath = null,
        ?string $logoPath = null,
        ?string $logoDarkPath = null,
        ?string $logoLightPath = null
    ): Branding {
        $files = array_filter([
            'icon' => $iconPath,
            'logo' => $logoPath,
            'logo_dark' => $logoDarkPath,
            'logo_light' => $logoLightPath,
        ], static function (?string $path): bool {
            return $path !== null;
        });

        return Branding::fromArray($this->requester->upload('/branding/images', $files));
    }
}
