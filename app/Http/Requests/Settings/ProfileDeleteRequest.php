<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Conta do Google sem senha: confirma digitando EXCLUIR (e ainda há 30 dias para desistir).
        if ($this->user()?->hasPassword() === false) {
            return ['confirmation' => ['required', 'string', 'in:EXCLUIR,excluir']];
        }

        return [
            'password' => $this->currentPasswordRules(),
        ];
    }
}
