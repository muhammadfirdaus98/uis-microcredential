<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EnrolRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Asked once. After that the answer is kept in the student profile.
            'age_confirmed' => $this->user()->hasConfirmedAge() ? [] : ['accepted'],
            'no_refund_accepted' => $this->course()->isFree() ? [] : ['accepted'],
        ];
    }

    private function course(): Course
    {
        /** @var Course */
        return $this->route('course');
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'age_confirmed.accepted' => __('You must be 18 or above to enrol.'),
            'no_refund_accepted.accepted' => __('Please confirm that you understand this before you pay.'),
        ];
    }
}
