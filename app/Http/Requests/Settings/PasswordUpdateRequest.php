<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PasswordUpdateRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Conta criada pelo Google ainda sem senha: cria a primeira sem pedir a "senha atual"
        // (a página já exigiu confirmar a identidade pelo Google).
        return array_filter([
            'current_password' => $this->user()?->hasPassword() === false ? null : $this->currentPasswordRules(),
            'password' => $this->passwordRules(),
        ]);
    }
}
