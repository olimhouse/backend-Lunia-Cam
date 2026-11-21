<?php

namespace App\Http\Requests\Media;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmUploadRequest extends FormRequest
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
            'photo_id' => is_string($this->photo_id) ? trim($this->photo_id) : $this->photo_id,
            'aspect_ratio' => is_string($this->aspect_ratio) ? trim($this->aspect_ratio) : $this->aspect_ratio,
            'caption' => is_string($this->caption) ? trim($this->caption) : $this->caption,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'photo_id' => ['required', 'string'],
            'frame_id' => ['nullable', 'string', 'exists:assets,id'],
            'effect_id' => ['nullable', 'string', 'exists:assets,id'],
            'effect_ids' => ['nullable', 'array'],
            'effect_ids.*' => ['string', 'exists:assets,id'],
            'aspect_ratio' => ['nullable', 'string', 'max:20'],
            'caption' => ['nullable', 'string', 'max:500'],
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
            'photo_id.required' => 'Photo ID wajib diisi.',
            'frame_id.exists' => 'Frame yang dipilih tidak ditemukan atau sudah tidak aktif.',
            'effect_id.exists' => 'Effect yang dipilih tidak ditemukan atau sudah tidak aktif.',
            'effect_ids.*.exists' => 'Salah satu effect yang dipilih tidak ditemukan atau sudah tidak aktif.',
            'caption.max' => 'Caption tidak boleh lebih dari 500 karakter.',
        ];
    }
}
