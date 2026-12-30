<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The WordPress sites of www.marche.be. "citoyen" is the root site.
 */
enum MarcheSite: string
{
    case Citoyen = 'citoyen';
    case Administration = 'administration';
    case Economie = 'economie';
    case Tourisme = 'tourisme';
    case Sport = 'sport';
    case Sante = 'sante';
    case Social = 'social';
    case Marchois = 'marchois';
    case Culture = 'culture';
    case Roman = 'roman';
    case Enfance = 'enfance';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * The REST API base URL of the site.
     */
    public function apiUrl(string $websiteUrl): string
    {
        $path = $this === self::Citoyen ? '' : '/'.$this->value;

        return mb_rtrim($websiteUrl, '/').$path.'/wp-json/wp/v2';
    }
}
