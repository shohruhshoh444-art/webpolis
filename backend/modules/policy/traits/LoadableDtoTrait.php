<?php
namespace backend\modules\policy\traits;

trait LoadableDtoTrait
{
    public function load(array $data): void
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }
}