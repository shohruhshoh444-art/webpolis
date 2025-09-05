<?php

namespace backend\modules\policy\dto\myinsurance;

use backend\modules\policy\traits\ChildLoadableDtoTrait;


class MyinsuranceVehicleData extends MyinsuranceResponse
{
    use ChildLoadableDtoTrait;

    public ?string $techPassportIssueDate = null;
    public ?int $issueYear = null;
    public ?int $vehicleTypeId = null;
    public ?string $bodyNumber = null;
    public ?string $engineNumber = null;
    public ?string $pVehicleId = null;
    public ?string $govNumber = null;
    public ?string $modelName = null;
    public ?string $vehicleColor = null;
    public ?string $division = null;
    public ?string $fullWeight = null;
    public ?string $emptyWeight = null;
    public ?string $fuelType = null;
    public ?string $seats = null;
    public ?string $stands = null;
    public ?string $comment = null;
    public ?string $inspection = null;
    public ?string $pinfl = null;
    public ?string $owner = null;
    public ?string $horsePowers = null;
    public ?string $inn = null;

    public function getTechPassportIssueDate(): ?string
    {
        return date('Y-m-d', strtotime($this->techPassportIssueDate));
    }

    public function isOk(): bool
    {
        if (!parent::isOk()) {
            return false;
        }

        if (empty($this->vehicleTypeId) || empty($this->pVehicleId)) {
            return false;
        }

        return true;
    }
}
