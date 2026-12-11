<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Throwable;

class SpaController extends Controller
{
    public function __invoke(Request $request)
    {
        // Úvodní stránka dostane data o nejbližším kole a statistiky rovnou v HTML – nemusí na ně čekat
        // na samostatný požadavek až po načtení JS. Při chybě se vrátí stránka bez nich.
        $nextEvent = null;
        $stats = null;

        if ($request->path() === '/') {
            try {
                $nextEvent = Event::nextForPublic();
                $stats = Event::homeStats();
            } catch (Throwable $e) {
                report($e);
            }
        }

        return view('welcome', [
            'homeData' => $nextEvent || $stats ? ['nextEvent' => $nextEvent, 'stats' => $stats] : null,
            'fontPreloads' => $this->fontPreloads(),
        ]);
    }

    /**
     * Adresy písem k předstažení. Je to jen optimalizace: když chybí build (Vite manifest
     * neobsahuje soubor), stránka se musí zobrazit i tak, ne skončit chybou 500.
     */
    private function fontPreloads(): array
    {
        try {
            return array_map(
                fn (string $subset) => Vite::asset("node_modules/@fontsource-variable/figtree/files/figtree-{$subset}-wght-normal.woff2"),
                ['latin-ext', 'latin'],
            );
        } catch (Throwable $e) {
            report($e);

            return [];
        }
    }
}
