<?php

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (config('fortify.lowercase_usernames') && is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
        if ($this->has('recommendations_enabled')) {
            $this->merge(['recommendations_enabled' => $this->boolean('recommendations_enabled')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->profileRules($this->user()->id) + [
            // Contas antigas podem não ter; quem já informou não pode apagar.
            'birth_date' => $this->birthDateRules(required: ($this->user()->getAttributes()['birth_date'] ?? null) !== null),
            'recommendations_enabled' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->birthDateMessages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['birth_date' => 'data de nascimento'];
    }
}
