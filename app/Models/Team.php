<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Team extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function results(): HasMany
    {
        return $this->hasMany(Result::class, 'team_id');
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(TeamAlias::class);
    }

    /**
     * Najde tým podle jména – bez ohledu na velikost písmen a okolní mezery;
     * zkouší hlavní název i všechny přidružené (sloučené) názvy.
     */
    public static function findByName(string $name): ?self
    {
        $needle = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));

        if ($needle === '') {
            return null;
        }

        return static::query()->whereRaw('LOWER(TRIM(name)) = ?', [$needle])->first()
            ?? static::query()
                ->whereIn('id', TeamAlias::query()->whereRaw('LOWER(TRIM(name)) = ?', [$needle])->select('team_id'))
                ->first();
    }

    /**
     * Sloučí tento tým do hlavního týmu: výsledky se přesunou, původní název
     * (i jeho aliasy) se uloží jako alias hlavního týmu a tento tým se smaže.
     */
    public function mergeInto(self $main): void
    {
        if ($main->is($this)) {
            throw ValidationException::withMessages(['team' => 'Tým nelze sloučit sám se sebou.']);
        }

        DB::transaction(function () use ($main) {
            $conflict = Result::query()
                ->where('team_id', $this->id)
                ->whereIn('event_id', Result::query()->where('team_id', $main->id)->select('event_id'))
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'team' => "Týmy „{$this->name}“ a „{$main->name}“ mají výsledek ve stejné události – nelze je sloučit.",
                ]);
            }

            Result::where('team_id', $this->id)->update(['team_id' => $main->id]);

            $names = $this->aliases()->pluck('name')->prepend($this->name)->unique();
            $known = $main->aliases()->pluck('name')->prepend($main->name)
                ->map(fn ($n) => mb_strtolower(trim($n)));

            foreach ($names as $alias) {
                if (! $known->contains(mb_strtolower(trim($alias)))) {
                    $main->aliases()->create(['name' => $alias]);
                    $known->push(mb_strtolower(trim($alias)));
                }
            }

            $this->aliases()->delete();
            $this->delete();
        });
    }
}
