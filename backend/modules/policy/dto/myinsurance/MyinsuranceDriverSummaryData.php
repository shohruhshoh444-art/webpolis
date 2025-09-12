<?php

namespace backend\modules\policy\dto\myinsurance;
use backend\modules\policy\dto\myinsurance\MyinsuranceResponse;
use backend\modules\policy\dto\myinsurance\person\MyinsurancePersonInfoDto;
use backend\modules\policy\traits\LoadableDtoTrait;
class DriverDocumentDto
{
    use LoadableDtoTrait;
    public string $document;
    public string $type;
    public string $docgiveplace;
    public int $docgiveplaceid;
    public string $datebegin;
    public string $dateend;
    public int $status;

    
}

class DriverLicenseCategoryDto
{
    use LoadableDtoTrait;
    public string $pCategory;
    public string $pBegin;
    public string $pEnd;
}


class DriverInfoDto
{
    use LoadableDtoTrait;

    public string $licenseNumber;
    public string $licenseSeria;
    public string $issueDate;
    public string $pOwner;
    public string $pOwnerDate;
    public array $modelDL = [];
    /** @var DriverLicenseCategoryDto[] */
    public array $modelDLNew = [];

    public function load(array $data): void
    {
        foreach ($data as $key => $value) {
            if ($key === 'modelDLNew') {
                foreach ($value as $entry) {
                    $category = new DriverLicenseCategoryDto();
                    $category->load($entry);
                    $this->modelDLNew[] = $category;
                }
                continue;
            }

            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function isOk() : bool {
        return !empty($this->licenseNumber) || !empty($this->licenseSeria) || !empty($this->issueDate);
    }
}

class DiscountInfoDto
{
    use LoadableDtoTrait;
    public int $isPensioner;
}

class MyinsuranceDriverSummaryData extends MyinsuranceResponse
{
    public MyinsurancePersonInfoDto $DriverPersonInfo;
    public DriverInfoDto $DriverInfo;
    public DiscountInfoDto $DiscountInfo;
    public function isOk(): bool
    {
        if (!parent::isOk()) {
            return false;
        }

        if (!isset($this->DriverPersonInfo) || empty($this->DriverPersonInfo->currentPinfl)) {
            return false;
        }

        if (!isset($this->DriverInfo) || !$this->DriverInfo->isOk()) {
            return false;
        }

        return true;
    }


    public function load(array $data): void
    {
        parent::load($data);

        $data = $data['result'] ?? [];

        $this->DriverPersonInfo = new MyinsurancePersonInfoDto();
        $this->DriverPersonInfo->load($data['DriverPersonInfo'] ?? []);

        $this->DriverInfo = new DriverInfoDto();
        $this->DriverInfo->load($data['DriverInfo'] ?? []);

        $this->DiscountInfo = new DiscountInfoDto();
        $this->DiscountInfo->load($data['DiscountInfo'] ?? []);

        $this->coefficient = $data['coefficient'] ?? 1;
    }
}
