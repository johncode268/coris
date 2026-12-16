<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PageController extends Controller
{
    /**
     * Coquilles de pages servies par Blade. Le contenu métier est rendu par
     * les assets historiques (content.js + app.js) après vérification de
     * session côté API. Les pages d'authentification restent des fichiers
     * statiques copiés à l'identique.
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    public const PAGES = [
        '/investor/dashboard' => ['investor.dashboard', 'Tableau de bord investisseur', 'Investisseur'],
        '/investor/kyc' => ['investor.kyc', 'Vérification KYC', 'Investisseur'],
        '/investor/market' => ['investor.market', 'Marché BRVM', 'Investisseur'],
        '/investor/instrument' => ['investor.instrument', 'Instrument BRVM', 'Investisseur'],
        '/investor/orders' => ['investor.orders', 'Ordres', 'Investisseur'],
        '/investor/portfolio' => ['investor.portfolio', 'Portefeuille', 'Investisseur'],
        '/investor/deposits' => ['investor.deposits', 'Dépôts', 'Investisseur'],
        '/investor/withdrawals' => ['investor.withdrawals', 'Retraits', 'Investisseur'],
        '/investor/ledger' => ['investor.ledger', 'Grand livre', 'Investisseur'],
        '/investor/settings' => ['investor.settings', 'Mon compte', 'Investisseur'],
        '/investor/notifications' => ['notifications', 'Notifications', 'Investisseur'],
        '/admin/dashboard' => ['admin.dashboard', 'Vue d’ensemble', 'Administration'],
        '/admin/kyc' => ['admin.kyc', 'Dossiers KYC', 'Administration'],
        '/admin/users' => ['admin.users', 'Utilisateurs', 'Administration'],
        '/admin/instruments' => ['admin.instruments', 'Instruments', 'Administration'],
        '/admin/orders' => ['admin.orders', 'Ordres', 'Administration'],
        '/admin/deposits' => ['admin.deposits', 'Dépôts', 'Administration'],
        '/admin/withdrawals' => ['admin.withdrawals', 'Retraits', 'Administration'],
        '/admin/requests' => ['admin.requests', 'Demandes et réclamations', 'Administration'],
        '/admin/ledger' => ['admin.ledger', 'Grand livre', 'Administration'],
        '/admin/audit' => ['admin.audit', 'Journal d’audit', 'Administration'],
        '/admin/settings' => ['admin.settings', 'Paramètres', 'Administration'],
        '/admin/staff' => ['admin.staff', 'Personnel', 'Administration'],
        '/admin/notifications' => ['notifications', 'Notifications', 'Administration'],
        '/admin/transactions' => ['admin.transactions', 'Opérations financières', 'Administration'],
        '/super-admin/dashboard' => ['super_admin.dashboard', 'Vue globale', 'Super-administration'],
        '/super-admin/users' => ['super_admin.users', 'Utilisateurs', 'Super-administration'],
        '/super-admin/staff' => ['super_admin.staff', 'Personnel', 'Super-administration'],
        '/super-admin/permissions' => ['super_admin.permissions', 'Permissions', 'Super-administration'],
        '/super-admin/transactions' => ['super_admin.transactions', 'Opérations financières', 'Super-administration'],
        '/super-admin/audit' => ['super_admin.audit', 'Journal d’audit', 'Super-administration'],
        '/super-admin/settings' => ['super_admin.settings', 'Paramètres globaux', 'Super-administration'],
        '/super-admin/notifications' => ['notifications', 'Notifications', 'Super-administration'],
    ];

    public function show(Request $request): View
    {
        $page = self::PAGES['/'.$request->path()] ?? null;

        abort_if($page === null, 404);

        return view('pages.app', [
            'pageKey' => $page[0],
            'title' => $page[1].' · CORIS BOURSE',
            'section' => $page[2],
        ]);
    }
}
