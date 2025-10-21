<?php

namespace backend\modules\policy\dto\myinsurance;

use backend\modules\policy\dto\myinsurance\MyinsuranceResponse;
use backend\modules\policy\dto\myinsurance\person\MyinsurancePersonInfoDto;
use backend\modules\policy\traits\LoadableDtoTrait;
use backend\modules\policy\dto\myinsurance\birthday\BirthdayDocumentDto;

class MyinsurancePassportBirthDateData extends MyinsuranceResponse
{
    use LoadableDtoTrait;

    public MyinsurancePersonInfoDto $person;

    public function load(array $data): void
    {
        parent::load($data);

        $result = $data['result'] ?? [];

        $this->person = new MyinsurancePersonInfoDto();
        $this->person->load($result);
    }

    public function getIdCardDocument(): ?BirthdayDocumentDto
    {
        return $this->person->getIdCardDocument();
    }

    public function isOk(): bool
    {
        if (!parent::isOk()) {
            return false;
        }

        if (!isset($this->person) || empty($this->person->currentPinfl)) {
            return false;
        }

        return true;
    }
}