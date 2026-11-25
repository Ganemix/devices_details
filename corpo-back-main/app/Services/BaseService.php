<?php

namespace App\Services;

/**
 * Class BaseService
 *
 * Base service layer containing shared logic, model orchestration helpers,
 * and error/validation tracking without coupling to HTTP responses.
 */
abstract class BaseService
{
    /**
     * Service error messages or details.
     *
     * @var array<string, string>
     */
    protected array $errors = [];

    /**
     * Retrieve collected service errors.
     *
     * @return array<string, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Check if service has errors.
     */
    public function hasErrors(): bool
    {
        return ! empty($this->errors);
    }

    /**
     * Set a single error or multiple errors.
     *
     * @param string|array $error Key-value map or error message
     * @param string|null $key Optional key when $error is string
     */
    protected function setError(string|array $error, ?string $key = null): void
    {
        if (is_array($error)) {
            $this->errors = array_merge($this->errors, $error);
            return;
        }

        if ($key !== null) {
            $this->errors[$key] = $error;
        } else {
            $this->errors[] = $error;
        }
    }

    /**
     * Clear all recorded errors.
     */
    protected function clearErrors(): void
    {
        $this->errors = [];
    }
}
