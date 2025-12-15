<?php

declare(strict_types=1);

namespace Michel\Resolver;

final class OptionsResolver
{
    private \ArrayObject $options;
    private array $dependencies = [];

    public function __construct(array $options)
    {
        $this->options = new \ArrayObject();
        foreach ($options as $option) {
            $this->add($option);
        }
    }

    /**
     * @param string $dependentOption
     * @param string $mainOption
     * @param mixed $expectedValue
     * @return $this
     */
    public function addRequiredIf(string $dependentOption, string $mainOption, $expectedValue): self
    {
        $this->dependencies[$dependentOption] = [
            'main' => $mainOption,
            'value' => $expectedValue,
        ];
        return $this;
    }

    /**
     * @param array $options
     * @return array
     */
    public function resolve(array $options): array
    {
        $this->checkDiff($options);

        /**
         * @var Option $option
         */
        $optionsResolved = [];
        foreach ($this->options as $option) {
            $optionName = $option->getName();
            if (\array_key_exists($optionName, $options)) {
                if ($option->isDeprecated()) {
                    $message = $option->getDeprecationMessage() ?? \sprintf('Option "%s" is deprecated.', $optionName);
                    @\trigger_error($message, \E_USER_DEPRECATED);
                }
                $value = $options[$optionName];
                if ($option->isValid($value) === false) {
                    throw new \InvalidArgumentException(\sprintf('The option "%s" with value %s is invalid.', $optionName, self::formatValue($value)));
                }
                $optionsResolved[$optionName] = $value;
                continue;
            }

            if ($option->hasDefaultValue()) {
                $optionsResolved[$optionName] = $option->getDefaultValue();
                continue;
            }

            // Check for conditional requirements
            if (isset($this->dependencies[$optionName])) {
                $rule = $this->dependencies[$optionName];
                // If the main option is present and has the expected value, then this option is required.
                if (isset($options[$rule['main']]) && $options[$rule['main']] === $rule['value']) {
                     throw new \InvalidArgumentException(\sprintf('The required option "%s" is missing.', $optionName));
                }
                // Otherwise, it's not required, so we can skip it.
                continue;
            }

            throw new \InvalidArgumentException(
                \sprintf(
                    'The required option "%s" is missing.',
                    $optionName
                )
            );
        }
        return $optionsResolved;
    }

    private function add(Option $option): void
    {
        $this->options->offsetSet($option->getName(), $option);
    }

    private function checkDiff(array $options): void
    {
        $defined = $this->options->getArrayCopy();
        $diff = \array_diff_key($options, $defined);
        if (\count($diff) > 0) {
            throw new \InvalidArgumentException(
                \sprintf(
                    'The option(s) "%s" do(es) not exist. Defined options are: "%s".',
                    \implode(', ', \array_keys($diff)),
                    \implode('", "', \array_keys($defined))
                )
            );
        }
    }

    private static function formatValue($value): string
    {
        if (\is_object($value)) {
            return \get_class($value);
        }

        if (\is_string($value)) {
            return '"' . $value . '"';
        }

        if (false === $value) {
            return 'false';
        }

        if (true === $value) {
            return 'true';
        }

        return \gettype($value);
    }
}
