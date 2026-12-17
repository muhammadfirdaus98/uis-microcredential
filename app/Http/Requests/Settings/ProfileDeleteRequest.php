<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
        return [
            // Students who only use Google have no password to type.
            'password' => $this->user()->password === null ? [] : $this->currentPasswordRules(),
        ];
    }

    /**
     * Course and certificate records must be kept, so these accounts cannot be
     * deleted by the user.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->user()->enrolments()->exists()) {
                    $validator->errors()->add('password', __('Your account has course records, so it cannot be deleted here. Please contact us.'));
                }
            },
        ];
    }
}
