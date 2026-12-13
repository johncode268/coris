<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    /**
     * Rend la coquille React du portail. Les données métier sont chargées par
     * les endpoints /api/v1/data (mêmes contrôles de permission que le
     * frontend historique), afin de conserver une seule source d'autorisation.
     */
    public function show(Request $request, string $page): Response
    {
        $section = (string) strstr($request->path(), '/', true);
        $key = '/'.$section.'/'.$page;
        $meta = PageController::PAGES[$key] ?? null;

        abort_if($meta === null, 404);

        return Inertia::render('Portal/Index', [
            'pageKey' => $meta[0],
            'title' => $meta[1],
            'section' => $meta[2],
            'sectionKey' => $section,
            'page' => $page,
        ]);
    }
}
