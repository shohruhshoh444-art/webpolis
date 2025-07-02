<?php
namespace backend\modules\policy\traits;

trait ChildLoadableDtoTrait
{
    public function load(array $data): void
    {
        if (is_callable('parent::load')) {
            parent::load($data);
        }

        $result = $data['result'] ?? [];

        foreach ($result as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }
}