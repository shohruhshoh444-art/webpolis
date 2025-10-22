<?php
namespace backend\modules\policy\dto\myinsurance\birthday;

use backend\modules\policy\traits\LoadableDtoTrait;
use DateTime;

class BirthdayDocumentDto
{

    use LoadableDtoTrait;
    const TYPE_ID_CARD = 'IDMS_RECV_MVD_IDCARD_CITIZEN';

    public string $document;
    public string $type;
    public string $docgiveplace;
    public int $docgiveplaceid;
    public string $datebegin;
    public string $dateend;
    public int $status;


    public function isIdCard(): bool
    {
        return $this->type === self::TYPE_ID_CARD;
    }
    public function getDatebegin(): string
    {
        $converted_date = DateTime::createFromFormat(
            'Y-m-d',
            $this->datebegin
        );
        $converted_date = $converted_date->format('d.m.Y');
        return $converted_date;
    }
}
