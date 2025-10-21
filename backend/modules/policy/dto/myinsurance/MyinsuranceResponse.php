<?php

namespace backend\modules\policy\dto\myinsurance;

use common\components\Utils;

class MyinsuranceResponse
{
    public int $error = 0;
    public string $code = '';

    public ?string $errorMessage = null;
    public ?array $result = null;
    public ?array $data = null;

    /**
     * Populates the base error and message.
     */
    public function load(array $data): void
    {
        $this->error = $data['error'] ?? 0;
        $this->errorMessage = $data['error_message'] ?? null;

        if (!empty($data['ERROR'])) {
            $this->error = $data['ERROR'];
        }

        if (!empty($data['ERROR_MESSAGE'])) {
            $this->errorMessage = $data['ERROR_MESSAGE'];
        }

        // when error present, result key in respons will contain error details that's why we set it when there is error
        if (!$this->isOk()) {
            $this->result = $data['result'] ?? null;
        }
        $this->data = $data;
    }

    public function isOk(): bool
    {
        $isOk = true;

        if ($this->error !== 0 || $this->code === 'Unauthorized' || $this->data === null || empty($this->data)) {
            $isOk = false;
        }



        if (!empty($this->data) && Utils::safe_get($this->data, 'code') == 'Unauthorized') $isOk = false;

        return $isOk;
    }

    public function isValid(): bool
    {
        if (!is_array($this->data)) return false;
        return true;
    }
}
