<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
        ];
    }

    /**
     * Data de nascimento: idade mínima para ter conta (User::MIN_SIGNUP_AGE).
     *
     * @return array<int, string>
     */
    protected function birthDateRules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'date',
            'after:1900-01-01',
            'before_or_equal:'.now()->subYears(User::MIN_SIGNUP_AGE)->toDateString(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function birthDateMessages(): array
    {
        return [
            'birth_date.before_or_equal' => 'Para criar uma conta é preciso ter pelo menos '.User::MIN_SIGNUP_AGE.' anos. Crianças podem ler a Área infantil sem conta.',
            'birth_date.required' => 'Informe a sua data de nascimento.',
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }
}
