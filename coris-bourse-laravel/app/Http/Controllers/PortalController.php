<?php

namespace App\Http\Controllers;

use App\Services\RbacService;
use App\Support\DataAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function activation(Request $request): Response|RedirectResponse
    {
        if ($request->user()?->hasCompletedActivation()) {
            return redirect('/investor/dashboard');
        }

        return Inertia::render('Portal/Activation');
    }

    /**
     * Rend la coquille React du portail. Les données métier sont chargées par
     * les endpoints /api/v1/data (mêmes contrôles de permission que le
     * frontend historique), afin de conserver une seule source d'autorisation.
     *
     * La permission de la page est vérifiée ici aussi : un rôle qui n'a pas
     * accès à une vue ne doit pas pouvoir ouvrir sa coquille par URL directe.
     */
    public function show(Request $request, string $page): Response
    {
        $section = (string) strstr($request->path(), '/', true);
        $key = '/'.$section.'/'.$page;
        $meta = PageController::PAGES[$key] ?? null;

        abort_if($meta === null, 404);

        $permission = DataAccess::permissionForPage($meta[0]);
        $user = $request->user();

        abort_if(
            $permission !== null
            && ($user === null || ! app(RbacService::class)->hasPermission($user, $permission)),
            403,
        );

        return Inertia::render('Portal/Index', [
            'pageKey' => $meta[0],
            'title' => $meta[1],
            'section' => $meta[2],
            'sectionKey' => $section,
            'page' => $page,
        ]);
    }
}
