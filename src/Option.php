<?php

declare(strict_types=1);

namespace Michel\Resolver;

final class Option
{
    /**
     * @var string
     */
    private string $name;

    /**
     * @var mixed
     */
    private $defaultValue;

    /**
     * @var bool
     */
    private bool $hasDefaultValue = false;

    /**
     * @var \Closure[]
     */
    private array $validators = [];

    /**
     * @var bool
     */
    private bool $deprecated = false;

    /**
     * @var string|null
     */
    private ?string $deprecationMessage = null;

    /**
     * Option constructor.
     * @param string $name
     */
    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return mixed
     */
    public function getDefaultValue()
    {
        return $this->defaultValue;
    }

    /**
     * Check if the option has a default value.
     *
     * @return bool True if the option has a default value, false otherwise.
     */
    public function hasDefaultValue(): bool
    {
        return $this->hasDefaultValue;
    }

    /**
     * Set the option as required (no default value).
     *
     * @return self
     */
    public function required(): self
    {
        $this->hasDefaultValue = false;
        $this->defaultValue = null;
        return $this;
    }

    /**
     * Set the option as optional with an optional default value.
     *
     * @param mixed $defaultValue The default value to set.
     * @return self
     */
    public function setOptional($defaultValue = null): self
    {
        $this->hasDefaultValue = true;
        $this->defaultValue = $defaultValue;
        return $this;
    }

    /**
     * Add a validator function for the option.
     *
     * @param \Closure $closure The closure to use as a validator.
     * @return Option
     */
    public function validator(\Closure $closure): self
    {
        $this->validators[] = $closure;
        return $this;
    }

    /**
     * Check if a value is valid based on all validator functions.
     *
     * @param mixed $value The value to validate.
     * @return bool True if the value is valid, false otherwise.
     */
    public function isValid($value): bool
    {
        foreach ($this->validators as $validator) {
            $result = $validator($value);
            if (!\is_bool($result)) {
                throw new \InvalidArgumentException(
                    \sprintf("Validator for option '%s' must return a boolean. Received: %s", $this->name, \gettype($result))
                );
            }
            if ($result === false) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param string|null $message
     * @return $this
     */
    public function deprecate(?string $message = null): self
    {
        $this->deprecated = true;
        $this->deprecationMessage = $message;
        return $this;
    }

    public function isDeprecated(): bool
    {
        return $this->deprecated;
    }

    public function getDeprecationMessage(): ?string
    {
        return $this->deprecationMessage;
    }

    public function min(int $limit): self
    {
        $this->validator(static function ($value) use ($limit): bool {
            if (is_string($value)) {
                return mb_strlen($value) >= $limit;
            }
            if (is_int($value) || is_float($value)) {
                return $value >= $limit;
            }
            if (is_array($value)) {
                return count($value) >= $limit;
            }
            return false;
        });
        return $this;
    }

    public function max(int $limit): self
    {
        $this->validator(static function ($value) use ($limit): bool {
            if (is_string($value)) {
                return mb_strlen($value) <= $limit;
            }
            if (is_int($value) || is_float($value)) {
                return $value <= $limit;
            }
            if (is_array($value)) {
                return count($value) <= $limit;
            }
            return false;
        });
        return $this;
    }

    public static function string(string $name, ?string $default = null): self
    {
        $option = new self($name);
        if ($default !== null) {
            $option->setOptional($default);
        }
        $option->validator(function ($value) {
            return is_string($value);
        });
        return $option;
    }

    public static function int(string $name, ?int $default = null): self
    {
        $option = new self($name);
        if ($default !== null) {
            $option->setOptional($default);
        }
        $option->validator(function ($value) {
            return is_int($value);
        });
        return $option;
    }

    public static function float(string $name, ?float $default = null): self
    {
        $option = new self($name);
        if ($default !== null) {
            $option->setOptional($default);
        }
        $option->validator(function ($value) {
            return is_float($value);
        });
        return $option;
    }

    public static function bool(string $name, ?bool $default = null): self
    {
        $option = new self($name);
        if ($default !== null) {
            $option->setOptional($default);
        }
        $option->validator(function ($value) {
            return is_bool($value);
        });
        return $option;
    }

    public static function array(string $name, ?array $default = null): self
    {
        $option = new self($name);
        if ($default !== null) {
            $option->setOptional($default);
        }
        $option->validator(function ($value) {
            return is_array($value);
        });
        return $option;
    }

    public static function iterable(string $name, ?iterable $default = null): self
    {
        $option = new self($name);
        if ($default !== null) {
            $option->setOptional($default);
        }
        $option->validator(function ($value) {
            return is_iterable($value);
        });
        return $option;
    }

    public static function mixed(string $name, $default = null): self
    {
        $option = new self($name);
        if ($default !== null) {
            $option->setOptional($default);
        }
        return $option;
    }
}
