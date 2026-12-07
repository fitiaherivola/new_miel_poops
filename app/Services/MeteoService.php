<?php

namespace App\Services;

use App\Models\Rucher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Météo d'un rucher via Open-Meteo (gratuit, sans clé d'API) et conseil d'inspection pour les abeilles.
 * Toute panne du service externe est absorbée : l'application continue de fonctionner sans météo.
 */
class MeteoService
{
    private const PREVISIONS = 'https://api.open-meteo.com/v1/forecast';

    private const GEOCODAGE = 'https://geocoding-api.open-meteo.com/v1/search';

    /** @return array<string,mixed>|null */
    public function pourRucher(Rucher $rucher): ?array
    {
        if ($rucher->latitude === null || $rucher->longitude === null) {
            return null;
        }

        $lat = round((float) $rucher->latitude, 2);
        $lon = round((float) $rucher->longitude, 2);

        // 30 minutes de cache : ménage l'API gratuite et accélère l'affichage.
        return Cache::remember("meteo.{$lat}.{$lon}", now()->addMinutes(30), fn () => $this->interroger($lat, $lon));
    }

    /** @return array<string,mixed>|null */
    private function interroger(float $lat, float $lon): ?array
    {
        try {
            $reponse = Http::timeout(5)->retry(1, 200, throw: false)->get(self::PREVISIONS, [
                'latitude' => $lat,
                'longitude' => $lon,
                'current' => 'temperature_2m,relative_humidity_2m,wind_speed_10m,precipitation',
                'daily' => 'temperature_2m_max,temperature_2m_min',
                'timezone' => 'auto',
                'forecast_days' => 3,
            ]);

            if (! $reponse->successful() || ! isset($reponse['current']['temperature_2m'])) {
                return null;
            }

            $c = $reponse['current'];
            $j = $reponse['daily'] ?? [];

            $donnees = [
                'temperature' => (float) $c['temperature_2m'],
                'humidite' => isset($c['relative_humidity_2m']) ? (int) $c['relative_humidity_2m'] : null,
                'vent' => (float) ($c['wind_speed_10m'] ?? 0),
                'pluie' => (float) ($c['precipitation'] ?? 0),
                'previsions' => collect($j['time'] ?? [])->map(fn ($date, $i) => [
                    'date' => $date,
                    'min' => $j['temperature_2m_min'][$i] ?? null,
                    'max' => $j['temperature_2m_max'][$i] ?? null,
                ])->all(),
            ];

            return $donnees + ['conseil' => $this->conseil($donnees['temperature'], $donnees['vent'], $donnees['pluie'])];
        } catch (Throwable $e) {
            Log::channel('metier')->warning('Météo indisponible.', ['erreur' => $e->getMessage()]);

            return null;
        }
    }

    /** Coordonnées d'un lieu (ex. « Antsirabe ») ; null si introuvable ou service indisponible. */
    public function geocoder(string $lieu): ?array
    {
        try {
            $reponse = Http::timeout(5)->get(self::GEOCODAGE, ['name' => $lieu, 'count' => 1, 'language' => 'fr']);
            $resultat = $reponse->successful() ? ($reponse['results'][0] ?? null) : null;

            return $resultat ? ['latitude' => round($resultat['latitude'], 5), 'longitude' => round($resultat['longitude'], 5)] : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Conseil d'inspection selon l'activité des abeilles :
     * en dessous de 10 °C elles restent en grappe, le vol est correct à partir de 15 °C,
     * au-delà de 35 °C elles souffrent de la chaleur ; pluie et vent fort découragent l'ouverture.
     *
     * @return array{niveau:string,message:string}
     */
    public function conseil(float $temperature, float $vent, float $pluie): array
    {
        if ($pluie >= 0.2) {
            return ['niveau' => 'deconseille', 'message' => 'Pluie en cours : n\'ouvrez pas les ruches (couvain refroidi, abeilles agressives).'];
        }
        if ($temperature < 10) {
            return ['niveau' => 'deconseille', 'message' => 'Moins de 10 °C : les abeilles restent en grappe, ne les dérangez pas.'];
        }
        if ($vent > 25) {
            return ['niveau' => 'deconseille', 'message' => 'Vent fort (> 25 km/h) : inspection déconseillée.'];
        }
        if ($temperature < 15) {
            return ['niveau' => 'prudence', 'message' => 'Vol limité (10 à 15 °C) : inspection brève seulement si nécessaire.'];
        }
        if ($temperature > 35) {
            return ['niveau' => 'prudence', 'message' => 'Forte chaleur : risque de stress thermique, inspectez tôt le matin et prévoyez de l\'eau.'];
        }
        if ($temperature > 30) {
            return ['niveau' => 'prudence', 'message' => 'Chaleur : préférez le début de matinée pour inspecter.'];
        }

        return ['niveau' => 'ok', 'message' => 'Conditions favorables : bon moment pour inspecter les ruches.'];
    }

    /** Interprétation de la température mesurée dans la ruche (couvain : 34 à 36 °C). */
    public static function etatTemperatureRuche(float $temperature): array
    {
        return match (true) {
            $temperature < 32 => ['niveau' => 'alerte', 'message' => 'Trop froide : couvain en danger'],
            $temperature <= 36.5 => ['niveau' => 'ok', 'message' => 'Normale (zone du couvain)'],
            default => ['niveau' => 'alerte', 'message' => 'Trop chaude : ventilation ou ombrage à prévoir'],
        };
    }
}
