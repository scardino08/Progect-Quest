<?php

namespace App\Models;

use Database\Factories\GameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A game installed on the lab's headsets.
 */
#[Fillable(['name', 'description', 'models'])]
class Game extends Model
{
    /** @use HasFactory<GameFactory> */
    use HasFactory;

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
}
