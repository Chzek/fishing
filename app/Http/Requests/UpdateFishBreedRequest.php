<?php

namespace Fishinglog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFishBreedRequest extends FormRequest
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
        $routeBreed = $this->route('fishBreed');
        $ignoreId = $routeBreed instanceof \Fishinglog\Models\FishBreed ? $routeBreed->id : $this->id;

        return [
            'fish_families_id' => 'required|exists:fish_families,id',
            'name' => [
                'required',
                \Illuminate\Validation\Rule::unique('fish_breeds')->ignore($ignoreId),
            ],
            'image' => 'nullable|file|image|mimes:jpeg,png,jpg,gif,webp|max:30720',
            'avatar' => 'nullable|file|image|mimes:jpeg,png,jpg,gif,webp|max:30720',
        ];


    }
}
