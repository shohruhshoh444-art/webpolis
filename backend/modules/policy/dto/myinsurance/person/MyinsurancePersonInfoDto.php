<?php
namespace backend\modules\policy\dto\myinsurance\person;
use backend\modules\policy\dto\myinsurance\birthday\BirthdayDocumentDto;
use DateTime;

class MyinsurancePersonInfoDto
{
    public string $currentPinfl;
    /** @var string[] */
    public array $pinfls = [];
    public string $inn;
    public string $currentDocument;
    /** @var BirthdayDocumentDto[] */
    public array $documents = [];

    public string $engName = '';
    public string $engSurname = '';
    public string $lastNameLatin = '';
    public string $firstNameLatin = '';
    public string $middleNameLatin = '';
    public string $birthDate = '';
    public string $birthPlace = '';
    public string $birthCountry = '';
    public string $gender = '';
    public int $regionId;
    public int $districtId;
    public string $address = '';

    public function load(array $data): void
    {
        foreach ($data as $key => $value) {
            if ($key === 'documents' && is_array($value)) {
                foreach ($value as $docData) {
                    $dto = new BirthdayDocumentDto();
                    $dto->load($docData);
                    $this->documents[] = $dto;
                }
                continue;
            }

            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function getIdCardDocument(): ?BirthdayDocumentDto
    {
        foreach ($this->documents as $document) {
            if ($document->isIdCard()) {
                return $document;
            }
        }
        return null;
    }
    public function getBirthDate(): string
    {
        $converted_date = DateTime::createFromFormat(
            'Y-m-d',
            $this->birthDate
        );

        if ($converted_date === false) {
            return '';
        }

        $converted_date = $converted_date->format('d.m.Y');
        return $converted_date;
    }
}

