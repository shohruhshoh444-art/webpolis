<?php
namespace backend\modules\policy\dto\myinsurance;

use backend\modules\policy\dto\myinsurance\MyinsuranceResponse;
use backend\modules\policy\traits\ChildLoadableDtoTrait;
use DateTime;

class MyinsuranceDriverLicenseData extends MyinsuranceResponse
{
    use ChildLoadableDtoTrait;
    public ?string $licenseNumber = null;
    public ?string $licenseSeria = null;
    public ?string $issueDate = null;
    public ?string $pOwner = null;
    public ?string $pOwnerDate = null;

    public function getIssueDate(): ?string {
        $timestamp = new DateTime($this->issueDate);
        return $timestamp->format('d.m.Y');;
    }

    public function isOk(): bool
    {
        if (!parent::isOk()) {
            return false;
        }

        if (empty($this->licenseSeria) || empty($this->licenseNumber)) {
            return false;
        }

        return true;
    }

}