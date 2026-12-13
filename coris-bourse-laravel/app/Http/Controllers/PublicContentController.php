<?php

namespace App\Http\Controllers;

use App\Services\MarketOverview;
use App\Services\PublicContentService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pages publiques du site (menu principal). Les textes sont ceux de
 * coris-bourse.com, reconstitués côté React ; ce contrôleur ne fait que
 * router la page, joindre le relevé marché et les contenus partagés.
 */
class PublicContentController extends Controller
{
    /**
     * Chemin (sans slash) => [composant Inertia, entrée de lib/content.js].
     *
     * @var array<string, array{0: string, 1: string|null}>
     */
    public const PAGES = [
        'presentation' => ['Public/ContentPage', 'presentation'],
        'historique' => ['Public/ContentPage', 'historique'],
        'presence-geographique' => ['Public/ContentPage', 'presence-geographique'],
        'offres' => ['Public/ContentPage', 'offres'],
        'offres-particuliers' => ['Public/ContentPage', 'offres-particuliers'],
        'offres-institutionnels' => ['Public/ContentPage', 'offres-institutionnels'],
        'offres-emetteurs' => ['Public/ContentPage', 'offres-emetteurs'],
        'offres-digital' => ['Public/ContentPage', 'offres-digital'],
        'actualites' => ['Public/Actualites', null],
        'marche' => ['Public/Marche', null],
        'operations' => ['Public/Operations', null],
        'formation' => ['Public/Formation', null],
        'contact' => ['Public/Contact', null],
        'devenir-client' => ['Public/DevenirClient', null],
        'mentions-legales' => ['Public/ContentPage', 'mentions-legales'],
        'confidentialite' => ['Public/ContentPage', 'confidentialite'],
    ];

    public function show(string $page, MarketOverview $market, PublicContentService $content): Response
    {
        $definition = self::PAGES[$page] ?? null;

        abort_if($definition === null, 404);

        // La cote complète mérite plus de valeurs en repli local que l'accueil.
        $limit = $page === 'marche' ? 60 : 12;

        $props = [
            'market' => $market($limit),
        ];

        if ($page === 'actualites') {
            $props['news'] = $content->news();
        }

        if ($page === 'operations') {
            $props['emissions'] = $content->emissions();
        }

        return Inertia::render($definition[0], $definition[1] === null
            ? $props
            : ['slug' => $definition[1]] + $props);
    }
}
