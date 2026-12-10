<?php

namespace Fishinglog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRecordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => 'required|string|exists:records,id',
            'anglers_id' => 'required|string|exists:anglers,id',
            'lakes_id' => 'required|string|exists:lakes,id',
            'fish_breeds_id' => 'required|string|exists:fish_breeds,id',
            'lures_id' => 'nullable|string|exists:lures,id',
            'length' => 'required|numeric|gt:0',
            'weight' => 'nullable|numeric|gt:0',
            'temperature' => 'nullable|numeric',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'released' => 'required|boolean',
            'caught' => 'required|date|before_or_equal:today',
            'photos' => 'nullable|array|max:10',
            'photos.*' => 'file|image|mimes:jpeg,png,jpg,webp,gif|max:20480',
        ];
    }
}
