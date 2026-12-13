<?php

namespace App\Http\Controllers;

use App\Services\MarketOverview;
use App\Services\PublicContentService;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    /**
     * Accueil publique : mise en page fidèle à coris-bourse.com, avec les
     * cours BRVM lus en direct sur la source officielle (mis en cache) et,
     * en repli, sur le référentiel local.
     */
    public function __invoke(MarketOverview $overview, PublicContentService $content): Response
    {
        return Inertia::render('Welcome', [
            'market' => $overview(12),
            'emissions' => $content->emissions(),
            'news' => $content->news(),
            'videos' => $content->videos(),
        ]);
    }
}
