<?php

declare(strict_types=1);

namespace NoCustPay\Service;

use NoCustPay\Appearance;
use NoCustPay\Data\UpdateAppearanceData;
use NoCustPay\Http\Requester;

final class AppearanceService
{
    private Requester $requester;

    public function __construct(Requester $requester)
    {
        $this->requester = $requester;
    }

    public function retrieve(): Appearance
    {
        return Appearance::fromArray($this->requester->get('/appearance'));
    }

    public function update(UpdateAppearanceData $changes): Appearance
    {
        return Appearance::fromArray($this->requester->patch('/appearance', $changes->toArray()));
    }
}
