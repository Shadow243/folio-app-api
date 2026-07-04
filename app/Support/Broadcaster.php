<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

class Broadcaster
{
    /**
     * Diffuse un événement temps réel sans jamais faire échouer l'action métier qui l'a
     * déclenché : Reverb peut être indisponible (non lancé en dev, coupure réseau...) sans
     * que ça doive casser l'envoi d'un message, une réaction, un vote ou un marquage "lu".
     */
    public static function emit(object $event): void
    {
        try {
            event($event);
        } catch (Throwable $e) {
            Log::warning('Diffusion temps réel ignorée (Reverb indisponible) : '.$e->getMessage());
        }
    }
}
