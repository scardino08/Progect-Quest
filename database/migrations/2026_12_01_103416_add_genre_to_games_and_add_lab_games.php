<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Games get a genre, and the list starts with some school-friendly
 * Meta Quest titles. Games already in the list are left untouched.
 */
return new class extends Migration
{
    /**
     * @var array<int, array{name: string, genre: string, description: string, models: array<int, string>}>
     */
    private const GAMES = [
        ['name' => 'Beat Saber', 'genre' => 'Ritmo', 'models' => ['quest-2', 'quest-3'],
            'description' => 'Tagli a tempo di musica i cubi che arrivano, con due spade laser. Si gioca muovendo tutto il corpo.'],
        ['name' => 'The Climb 2', 'genre' => 'Avventura', 'models' => ['quest-2', 'quest-3'],
            'description' => 'Arrampicata libera su pareti di roccia, grattacieli e montagne: si sale afferrando gli appigli con le mani.'],
        ['name' => 'Job Simulator', 'genre' => 'Simulazione', 'models' => ['quest-2', 'quest-3'],
            'description' => 'In un futuro gestito dai robot provi, con molta ironia, i lavori di una volta: cuoco, impiegato, meccanico.'],
        ['name' => 'Walkabout Mini Golf', 'genre' => 'Sport', 'models' => ['quest-2', 'quest-3'],
            'description' => 'Minigolf su percorsi fantastici, da soli o in gruppo. Facile da imparare, adatto a tutti.'],
        ['name' => 'Eleven Table Tennis', 'genre' => 'Sport', 'models' => ['quest-2', 'quest-3'],
            'description' => 'Ping pong con una fisica molto realistica: si gioca contro il computer o contro altre persone.'],
        ['name' => 'Open Brush', 'genre' => 'Creatività', 'models' => ['quest-2', 'quest-3'],
            'description' => 'Si dipinge nello spazio in tre dimensioni con pennelli di luce, fumo e colore, e ci si cammina dentro.'],
        ['name' => 'National Geographic Explore VR', 'genre' => 'Esplorazione', 'models' => ['quest-2', 'quest-3'],
            'description' => 'In kayak tra gli iceberg dell\'Antartide o tra le rovine di Machu Picchu, scattando foto come un esploratore.'],
        ['name' => 'Wander', 'genre' => 'Esplorazione', 'models' => ['quest-2', 'quest-3'],
            'description' => 'Visita strade e monumenti di tutto il mondo grazie alle immagini a 360 gradi di Google Street View.'],
        ['name' => 'Red Matter 2', 'genre' => 'Avventura', 'models' => ['quest-2', 'quest-3'],
            'description' => 'Avventura di fantascienza nello spazio, fatta di enigmi da risolvere in ambienti molto curati.'],
        ['name' => 'First Encounters', 'genre' => 'Realtà mista', 'models' => ['quest-3'],
            'description' => 'Piccoli alieni sfondano le pareti della tua stanza: il gioco che mostra come funziona la realtà mista.'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->string('genre', 40)->nullable()->after('name');
        });

        $now = now();

        foreach (self::GAMES as $game) {
            if (DB::table('games')->where('name', $game['name'])->doesntExist()) {
                DB::table('games')->insert([...$game, 'models' => json_encode($game['models']), 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('games')->whereIn('name', array_column(self::GAMES, 'name'))->delete();

        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('genre');
        });
    }
};
