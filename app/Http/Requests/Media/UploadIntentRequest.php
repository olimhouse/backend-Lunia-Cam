<?php

namespace App\Http\Requests\Media;

use Illuminate\Foundation\Http\FormRequest;

class UploadIntentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'raw_filename' => is_string($this->raw_filename) ? trim($this->raw_filename) : $this->raw_filename,
            'raw_mime_type' => is_string($this->raw_mime_type) ? strtolower(trim($this->raw_mime_type)) : $this->raw_mime_type,
            'final_filename' => is_string($this->final_filename) ? trim($this->final_filename) : $this->final_filename,
            'final_mime_type' => is_string($this->final_mime_type) ? strtolower(trim($this->final_mime_type)) : $this->final_mime_type,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $allowedMimes = 'image/jpeg,image/png,image/webp';

        return [
            'raw_filename' => ['required', 'string', 'max:255'],
            'raw_mime_type' => ['required', 'string', 'in:' . $allowedMimes],
            'raw_size' => ['required', 'integer', 'min:1', 'max:10485760'],
            'final_filename' => ['required', 'string', 'max:255'],
            'final_mime_type' => ['required', 'string', 'in:' . $allowedMimes],
            'final_size' => ['required', 'integer', 'min:1', 'max:10485760'],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'raw_filename.required' => 'Nama file raw wajib diisi.',
            'raw_mime_type.required' => 'MIME type file raw wajib diisi.',
            'raw_mime_type.in' => "MIME type raw tidak diizinkan. Gunakan: image/jpeg, image/png, atau image/webp.",
            'raw_size.required' => 'Ukuran file raw wajib diisi.',
            'raw_size.max' => 'Ukuran file raw melebihi batas maksimal 10.485.760 bytes (10 MB).',
            'final_filename.required' => 'Nama file final wajib diisi.',
            'final_mime_type.required' => 'MIME type file final wajib diisi.',
            'final_mime_type.in' => "MIME type final tidak diizinkan. Gunakan: image/jpeg, image/png, atau image/webp.",
            'final_size.required' => 'Ukuran file final wajib diisi.',
            'final_size.max' => 'Ukuran file final melebihi batas maksimal 10.485.760 bytes (10 MB).',
        ];
    }
}
