<?php

namespace backend\modules\policy\dto\myinsurance;

class MyinsuranceResponse
{
    public int $error = 0;
    public string $code = '';

    public ?string $errorMessage = null;
    public ?array $result = null;

    /**
     * Populates the base error and message.
     */
    public function load(array $data): void
    {
        $this->error = $data['error'] ?? 0;
        $this->errorMessage = $data['error_message'] ?? null;

        // when error present, result key in respons will contain error details that's why we set it when there is error
        if (!$this->isOk()) {
            $this->result = $data['result'] ?? null;
        }
    }

    public function isOk(): bool
    {
        $isOk = true;

        if ($this->error !== 0 || $this->code === 'Unauthorized') {
            $isOk = false;
        }

        return $isOk;
    }
}
