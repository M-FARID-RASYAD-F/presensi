<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FaceEnrollmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'face_descriptor' => ['required', 'array', 'size:128'],
            'face_descriptor.*' => ['required', 'numeric'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'face_descriptor.required' => 'Vektor deskriptor wajah wajib disertakan.',
            'face_descriptor.array' => 'Format vektor wajah harus berupa array nilai numerik.',
            'face_descriptor.size' => 'Vektor biometrik wajah harus memiliki tepat 128 dimensi float.',
            'face_descriptor.*.required' => 'Setiap nilai float vektor biometrik tidak boleh kosong.',
            'face_descriptor.*.numeric' => 'Setiap nilai float vektor biometrik harus berupa angka.',
        ];
    }
}
