<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Small validation helper: collects field errors and returns the cleaned data.
 */
final class Validator
{
    /** @var array<string,string> */
    private $errors = [];

    /** @var array<string,mixed> */
    private $data = [];

    /**
     * @param array<string,mixed> $source
     */
    public function __construct(array $source)
    {
        $this->data = $source;
    }

    public function required(string $field, string $label): self
    {
        $value = isset($this->data[$field]) ? trim((string) $this->data[$field]) : '';
        if ($value === '') {
            $this->errors[$field] = $label . ' is required.';
        }
        return $this;
    }

    public function email(string $field, string $label): self
    {
        $value = isset($this->data[$field]) ? trim((string) $this->data[$field]) : '';
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = $label . ' must be a valid email address.';
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $label): self
    {
        $value = isset($this->data[$field]) ? (string) $this->data[$field] : '';
        if ($value !== '' && mb_strlen($value) < $min) {
            $this->errors[$field] = $label . ' must be at least ' . $min . ' characters.';
        }
        return $this;
    }

    public function numeric(string $field, string $label): self
    {
        $value = isset($this->data[$field]) ? (string) $this->data[$field] : '';
        if ($value !== '' && !is_numeric($value)) {
            $this->errors[$field] = $label . ' must be a number.';
        }
        return $this;
    }

    public function add(string $field, string $message): self
    {
        $this->errors[$field] = $message;
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return array<string,string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): string
    {
        foreach ($this->errors as $message) {
            return $message;
        }
        return '';
    }
}
