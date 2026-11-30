<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'birth_date' => $this->birthDateRules(),
            'password' => $this->passwordRules(),
        ], $this->birthDateMessages(), ['birth_date' => 'data de nascimento'])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'birth_date' => $input['birth_date'],
            'password' => $input['password'],
        ]);
    }
}
