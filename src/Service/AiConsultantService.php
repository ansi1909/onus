<?php

namespace App\Service;

use Gemini;
use Gemini\Client;

class AiConsultantService
{
    private Client $client;

    public function __construct(string $apiKey)
    {
        // Creamos el cliente de Gemini usando la factory correspondiente de la librería
        $this->client = Gemini::client($apiKey);
    }

    public function consultarPrediccion(string $prompt): string
    {
        // Asegúrate de usar el modelo que tienes disponible en tu plan
        $response = $this->client->generativeModel('gemini-2.5-flash')->generateContent($prompt);
        return $response->text();
    }
}