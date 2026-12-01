<?php

namespace App\Models;

use Database\Factories\GameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A game installed on the lab's headsets.
 */
#[Fillable(['name', 'genre', 'description', 'models'])]
class Game extends Model
{
    /** @use HasFactory<GameFactory> */
    use HasFactory;

    /**
     * Colours (two gradient stops) and icon (24px SVG path) of each genre.
     *
     * @var array<string, array{from: string, to: string, icon: string}>
     */
    public const GENRES = [
        'Ritmo' => ['from' => '#f472b6', 'to' => '#7c5cff', 'icon' => 'M9 18V5l12-2v13M9 18a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm12-2a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z'],
        'Avventura' => ['from' => '#f59e0b', 'to' => '#ef4444', 'icon' => 'm8 3 4 8 5-5 5 15H2L8 3Z'],
        'Simulazione' => ['from' => '#22d3ee', 'to' => '#3b82f6', 'icon' => 'M12 2a3 3 0 0 0-3 3v1H7a2 2 0 0 0-2 2v3a7 7 0 0 0 14 0V8a2 2 0 0 0-2-2h-2V5a3 3 0 0 0-3-3Zm-3 9h.01M15 11h.01M9 15c1.5 1 4.5 1 6 0'],
        'Sport' => ['from' => '#34d399', 'to' => '#0ea5e9', 'icon' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Zm0-20c2.5 3 3.5 6.5 3.5 10S14.5 19 12 22m0-20C9.5 5 8.5 8.5 8.5 12s1 7 3.5 10M2 12h20'],
        'Creatività' => ['from' => '#a78bfa', 'to' => '#f472b6', 'icon' => 'm18.4 2.6 3 3L11 16l-4 1 1-4L18.4 2.6ZM3 21c3 0 5-1.5 5-4'],
        'Esplorazione' => ['from' => '#14b8a6', 'to' => '#22d3ee', 'icon' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Zm4.2-14.2-2.1 6.3-6.3 2.1 2.1-6.3 6.3-2.1Z'],
        'Realtà mista' => ['from' => '#7c5cff', 'to' => '#22d3ee', 'icon' => 'M3 7l9-4 9 4-9 4-9-4Zm0 5 9 4 9-4M3 17l9 4 9-4'],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'models' => 'array',
        ];
    }

    /**
     * Names of the headset models the game runs on.
     *
     * @return array<int, string>
     */
    public function modelNames(): array
    {
        return collect(Headset::models())->only($this->models ?? [])->pluck('name')->values()->all();
    }

    /**
     * Public address of the picture uploaded by the admin, if any.
     */
    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    /**
     * Colours and icon of the game's genre, with a neutral fallback.
     *
     * @return array{from: string, to: string, icon: string}
     */
    public function look(): array
    {
        return self::GENRES[$this->genre] ?? ['from' => '#7c5cff', 'to' => '#22d3ee', 'icon' => 'M6 12h4m-2-2v4m7-1h.01M18 11h.01M17.3 5H6.7a4 4 0 0 0-4 3.6L2 15a3 3 0 0 0 5.4 2l1.1-1.5a2 2 0 0 1 1.6-.8h3.8a2 2 0 0 1 1.6.8l1.1 1.5A3 3 0 0 0 22 15l-.7-6.4A4 4 0 0 0 17.3 5Z'];
    }
}
