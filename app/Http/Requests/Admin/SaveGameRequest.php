<?php

namespace App\Http\Requests\Admin;

use App\Models\Game;
use App\Models\Headset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveGameRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique(Game::class)->ignore($this->route('game'))],
            'genre' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:500'],
            'models' => ['required', 'array', 'min:1'],
            'models.*' => ['string', Rule::in(array_keys(Headset::models()))],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Inserisci il nome del gioco.',
            'name.unique' => 'Questo gioco c\'è già.',
            'models.required' => 'Scegli su quali visori funziona.',
            'models.min' => 'Scegli su quali visori funziona.',
            'image.image' => 'Il file deve essere un\'immagine.',
            'image.mimes' => 'L\'immagine deve essere JPG, PNG o WebP.',
            'image.max' => 'L\'immagine può pesare al massimo 4 MB.',
        ];
    }

    /**
     * @return array{name: string, genre: ?string, description: ?string, models: array<int, string>}
     */
    public function gameData(): array
    {
        return [
            'name' => $this->string('name')->trim()->toString(),
            'genre' => $this->filled('genre') ? $this->string('genre')->trim()->toString() : null,
            'description' => $this->filled('description') ? $this->string('description')->trim()->toString() : null,
            'models' => array_values(array_unique($this->input('models'))),
        ];
    }
}
