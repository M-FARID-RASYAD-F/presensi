<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class UpdateSchoolSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['admin', 'tu']) ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'require_liveness' => $this->boolean('require_liveness'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'school_name' => ['nullable', 'string', 'max:150'],
            'school_address' => ['nullable', 'string', 'max:1000'],
            'school_latitude' => ['required', 'numeric', 'between:-90,90'],
            'school_longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meter' => ['required', 'integer', 'between:10,1000'],
            'face_match_threshold' => ['required', 'numeric', 'between:0.100,1.000'],
            'min_confidence_score' => ['required', 'numeric', 'between:0.100,1.000'],
            'require_liveness' => ['required', 'boolean'],
            'work_start_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'late_threshold' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'work_end_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'work_days' => ['required', 'array', 'min:1'],
            'work_days.*' => ['required', 'integer', 'between:1,7', 'distinct'],
        ];
    }

    /**
     * Configure additional validation after the base rules.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['work_start_time', 'late_threshold', 'work_end_time'])) {
                    return;
                }

                $start = $this->parseTime((string) $this->input('work_start_time'));
                $late = $this->parseTime((string) $this->input('late_threshold'));
                $end = $this->input('work_end_time')
                    ? $this->parseTime((string) $this->input('work_end_time'))
                    : null;

                if ($late->lessThan($start)) {
                    $validator->errors()->add('late_threshold', 'Batas toleransi keterlambatan tidak boleh lebih awal dari jam masuk.');
                }

                if ($end !== null && $end->lessThan($late)) {
                    $validator->errors()->add('work_end_time', 'Jam pulang tidak boleh lebih awal dari batas toleransi keterlambatan.');
                }
            },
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
            'school_latitude.required' => 'Latitude sekolah wajib diisi.',
            'school_longitude.required' => 'Longitude sekolah wajib diisi.',
            'radius_meter.required' => 'Radius geofencing wajib diisi.',
            'radius_meter.between' => 'Radius geofencing harus antara 10 sampai 1000 meter.',
            'face_match_threshold.between' => 'Ambang jarak wajah harus antara 0.100 sampai 1.000.',
            'min_confidence_score.between' => 'Ambang keyakinan wajah harus antara 0.100 sampai 1.000.',
            'work_days.required' => 'Pilih minimal satu hari kerja.',
            'work_days.*.between' => 'Hari kerja tidak valid.',
        ];
    }

    /**
     * Parse a HH:MM or HH:MM:SS value into a Carbon instance.
     */
    protected function parseTime(string $value): Carbon
    {
        return Carbon::parse('2000-01-01 '.$value);
    }
}
