<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request; 
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class WeatherController extends AbstractController
{
    private HttpClientInterface $client;

    public function __construct(HttpClientInterface $client)
    {
        $this->client = $client;
    }

    #[Route('/api/weather', name: 'api_weather', methods: ['GET'])]
    public function getWeather(Request $request, ParameterBagInterface $params): JsonResponse
    {
        // 1. Принимаем параметр city
        $city = $request->query->get('city');

        if (!$city) {
            return new JsonResponse(
                ['message' => 'City parameter is required'], 
                Response::HTTP_BAD_REQUEST
            );
        }

        // 2. Получаем API ключ из конфига
        $apiKey = $params->get('api.super.key');

        // 3. Делаем HTTP-запрос к OpenWeatherMap API
        $response = $this->client->request(
            'GET',
            "https://api.openweathermap.org/data/2.5/weather?q={$city}&appid={$apiKey}&units=metric"
        );

        $statusCode = $response->getStatusCode();

        // 4. Обрабатываем ответ
        if ($statusCode !== 200) {
            if ($statusCode === 404) {
                return new JsonResponse(
                    ['message' => 'City not found'], 
                    Response::HTTP_BAD_REQUEST
                );
            }
            return new JsonResponse(
                ['message' => 'API error'], 
                $statusCode
            );
        }

        $content = $response->toArray();

        // 5. Возвращаем JSON в нужном формате
        $result = [
            "city" => $content["name"],
            "temperature" => round($content["main"]['temp']),      // округляем температуру
            "feels_like" => round($content["main"]['feels_like']), // округляем ощущаемую
            "humidity" => $content['main']["humidity"],
            "description" => $content['weather'][0]['description']
        ];

        return new JsonResponse($result, Response::HTTP_OK);
    }
}