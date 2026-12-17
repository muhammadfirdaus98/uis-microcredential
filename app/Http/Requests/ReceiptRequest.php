<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class ReceiptRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'receipt' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * Staff need to know about this one, because the student cannot solve it.
     */
    protected function prepareForValidation(): void
    {
        if ($this->isServerProblem()) {
            Log::error('A receipt could not be saved by the server.', ['reason' => $this->file('receipt')->getErrorMessage()]);
        }
    }

    /**
     * For example no temp folder, or a full disk.
     */
    private function isServerProblem(): bool
    {
        $receipt = $this->file('receipt');

        return $receipt instanceof UploadedFile
            && in_array($receipt->getError(), [UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION], true);
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'receipt.required' => __('Choose your receipt first.'),
            'receipt.mimes' => __('The receipt must be a PDF, JPG or PNG file.'),
            'receipt.max' => __('The receipt must be 5 MB or smaller.'),
            'receipt.uploaded' => $this->isServerProblem()
                ? __('Something went wrong on our side, not with your file. Please try again later or contact us.')
                : __('The file could not be uploaded. It may be too big.'),
        ];
    }
}
