<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Throwable;

class SpaController extends Controller
{
    public function __invoke(Request $request)
    {
        // Úvodní stránka dostane data o nejbližším kole rovnou v HTML – nemusí na ně čekat
        // na samostatný požadavek až po načtení JS. Při chybě se vrátí stránka bez nich.
        $nextEvent = null;

        if ($request->path() === '/') {
            try {
                $nextEvent = Event::nextForPublic();
            } catch (Throwable $e) {
                report($e);
            }
        }

        return view('welcome', ['nextEvent' => $nextEvent]);
    }
}
