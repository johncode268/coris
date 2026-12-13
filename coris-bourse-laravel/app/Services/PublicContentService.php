<?php

namespace App\Services;

/**
 * Données de la page d'accueil (émissions, actualités, vidéos) partagées par
 * l'accueil et les pages publiques (opérations, actualités).
 */
class PublicContentService
{
    /** @return list<array<string, mixed>> */
    public function emissions(): array
    {
        return [
            [
                'slug' => 'cbb',
                'issuer' => 'Coris Bank International Bénin',
                'title' => 'Devenez actionnaire de Coris Bank International Bénin',
                'lead' => '4 100 000 actions cédées par le Coris Holding, à 4 700 FCFA l’action.',
                'price' => '4 700',
                'amount' => '19,1 Mds',
                'minimum' => '1 action',
                'opening' => 'Ouverture 7 déc.',
                'closing' => 'Clôture 11 déc.',
                'status' => 'Souscription ouverte',
                'state' => 'open',
                'visa' => 'Visa AMF-UMOA n° OA/26-06',
                'early' => 'Possibilité de clôture anticipée',
                'image' => '/assets/img/hero-ipo-benin.png',
            ],
            [
                'slug' => 'cbc',
                'issuer' => 'Coris Bank International Côte d’Ivoire',
                'title' => 'OPV Coris Bank International Côte d’Ivoire',
                'lead' => 'Merci à toutes et à tous pour votre participation à l’opération.',
                'price' => '7 720',
                'amount' => '62,7 Mds',
                'minimum' => 'Souscriptions clôturées le 30.11.2026',
                'opening' => 'Introduction en bourse',
                'closing' => 'Clôture anticipée · initialement prévue le 04.12.2026',
                'status' => 'Souscriptions clôturées',
                'state' => 'closed',
                'visa' => 'Visa AMF-UMOA n° OA/26-05',
                'early' => null,
                'image' => '/assets/img/hero-ipo-ci.png',
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    public function news(): array
    {
        return [
            [
                'date' => '30 nov.',
                'title' => 'Devenez actionnaire de Coris Bank International Côte d’Ivoire',
                'category' => 'Actualité',
                'image' => '/assets/img/news-ci.png',
            ],
            [
                'date' => '24 nov.',
                'title' => 'Devenez actionnaire de Coris Bank International Bénin',
                'category' => 'Actualité',
                'image' => '/assets/img/news-benin.png',
            ],
            [
                'date' => '14 oct.',
                'title' => 'Emprunt obligataire TPBF : investissez dans les obligations du Trésor Public du Burkina Faso avec des taux allant jusqu’à 7%',
                'category' => 'Actualité',
                'image' => '/assets/img/news-tpbf.png',
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    public function videos(): array
    {
        return [
            [
                'title' => 'Spot : Coris Bourse',
                'meta' => 'Coris Bourse',
                'tag' => 'Spot',
                'poster' => '/assets/videos/spot-thumb.png',
                'src' => '/assets/videos/spot-coris-bourse.mp4',
            ],
            [
                'title' => 'Tutoriel : Application mobile Coris Bourse',
                'meta' => 'Coris Bourse',
                'tag' => 'Vidéo',
                'poster' => '/assets/videos/tutoriel-thumb.png',
                'src' => '/assets/videos/tutoriel-app-mobile.mp4',
            ],
        ];
    }
}
