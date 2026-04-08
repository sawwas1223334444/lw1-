<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class WeatherController extends AbstractController
{
    #[Route('/api/weather', name: 'api_weather', methods: ['GET'])]
    public function getWeather(Request $request): JsonResponse
    {
        $city = $request->query->get('city');
        
        if (empty($city)) {
            return new JsonResponse(
                ['message' => 'City parameter is required'],
                Response::HTTP_BAD_REQUEST
            );
        }
        
        // ВАШ API КЛЮЧ
        $apiKey = '35d64ec03824dc10764206';
        
        $url = sprintf(
            'https://api.openweathermap.org/data/2.5/weather?q=%s&appid=%s&units=metric',
            urlencode($city),
            $apiKey
        );
        
        $response = @file_get_contents($url);
        
        if ($response === false) {
            return new JsonResponse(
                ['message' => 'City not found'],
                Response::HTTP_BAD_REQUEST
            );
        }
        
        $data = json_decode($response, true);
        
        if (isset($data['cod']) && $data['cod'] != 200) {
            return new JsonResponse(
                ['message' => $data['message'] ?? 'City not found'],
                Response::HTTP_BAD_REQUEST
            );
        }
        
        $weatherData = [
            'city' => $data['name'],
            'temperature' => round($data['main']['temp']),
            'feels_like' => round($data['main']['feels_like']),
            'humidity' => $data['main']['humidity'],
            'description' => $data['weather'][0]['description']
        ];
        
        return new JsonResponse($weatherData, Response::HTTP_OK);
    }
}