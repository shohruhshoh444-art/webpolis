<?php

namespace backend\modules\policy\dto\myinsurance;

use backend\modules\policy\dto\myinsurance\MyinsuranceResponse;
use backend\modules\policy\traits\ChildLoadableDtoTrait;

class MyinsurancePensionerData extends MyinsuranceResponse {
    use ChildLoadableDtoTrait;
    public ?int $isPensioner = null;

    public function isOk(): bool
    {
        if (!parent::isOk()) {
            return false;
        }

        if (!isset($this->isPensioner)) {
            return false;
        }

        return true;
    }
}