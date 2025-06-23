<?php

namespace backend\modules\policy\dto\myinsurance;

use backend\modules\policy\dto\myinsurance\MyinsuranceResponse;

use backend\modules\policy\traits\ChildLoadableDtoTrait;
use backend\modules\policy\traits\LoadableDtoTrait;

class MyinsuranceProvidedDiscount {
    use LoadableDtoTrait;

    public ?string $policy = null;
    public ?string $govNumber = null;
}

class MyinsuranceProvidedDiscountsData extends MyinsuranceResponse {

    use ChildLoadableDtoTrait;

    public ?string $result = null;

    /** @var MyinsuranceProvidedDiscount[] */
    public array $discounts = [];

   public function load(array $data): void
    {

        parent::load($data);

        $result = $data['result'] ?? [];

        foreach ($result as $key => $value) {

            if ($key === 'discounts' && is_array($value)) {
                foreach ($value as $docData) {
                    $dto = new MyinsuranceProvidedDiscount();
                    $dto->load($docData);
                    $this->discounts[] = $dto;
                }
                continue;
            }

            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function getDiscount(): ?MyinsuranceProvidedDiscount
    {
        return $this->discounts[0] ?? null;
    }
}