<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AttendanceRecordRequest extends FormRequest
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
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'face_descriptor' => ['required', 'array', 'size:128'],
            'face_descriptor.*' => ['required', 'numeric'],
            'confidence_score' => ['required', 'numeric', 'between:0,1'],
            'liveness_passed' => ['required', 'boolean'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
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
            'latitude.required' => 'Titik koordinat latitude GPS wajib dikirimkan.',
            'latitude.numeric' => 'Format latitude harus berupa angka desimal.',
            'longitude.required' => 'Titik koordinat longitude GPS wajib dikirimkan.',
            'longitude.numeric' => 'Format longitude harus berupa angka desimal.',
            'face_descriptor.required' => 'Vektor deskriptor wajah wajib dikirimkan untuk verifikasi server.',
            'face_descriptor.size' => 'Vektor biometrik wajah harus memiliki tepat 128 dimensi.',
            'face_descriptor.*.numeric' => 'Setiap nilai vektor biometrik wajah harus berupa angka.',
            'confidence_score.required' => 'Skor keyakinan deteksi wajah wajib dikirimkan.',
            'confidence_score.numeric' => 'Skor keyakinan deteksi wajah harus berupa angka desimal.',
            'liveness_passed.required' => 'Status liveness wajib dikirimkan.',
            'liveness_passed.boolean' => 'Status liveness harus berupa nilai boolean.',
        ];
    }
}
