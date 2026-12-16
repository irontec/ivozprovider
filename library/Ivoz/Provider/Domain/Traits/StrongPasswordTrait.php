<?php

namespace Ivoz\Provider\Domain\Traits;

trait StrongPasswordTrait
{
    /**
     * @throws \DomainException
     */
    private function assertStrongPassword(string $pass): void
    {
        $rules = [
            '/^.{12,}$/su' => 'at least 12 characters',
            '/\p{Ll}/u' => 'a lowercase letter',
            '/\p{Lu}/u' => 'an uppercase letter',
            '/\p{N}/u' => 'a number',
            '/[[:punct:]]/' => 'a symbol',
        ];

        $failedRules = array_filter(
            $rules,
            fn (string $pattern) => preg_match($pattern, $pass) !== 1,
            ARRAY_FILTER_USE_KEY
        );

        if (empty($failedRules)) {
            return;
        }

        throw new \DomainException(
            'Password must have: ' . implode(', ', $failedRules),
            400
        );
    }
}
