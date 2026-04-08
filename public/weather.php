<?php
// Файл: public/weather.php

// Получаем параметр city
$city = $_GET['city'] ?? '';

// Проверяем что city передан
if (empty($city)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['message' => 'City parameter is required']);
    exit;
}

// Ваш API ключ OpenWeatherMap
$apiKey = '35d64ec03824dc10764206';

// Формируем URL для запроса
$url = "https://api.openweathermap.org/data/2.5/weather?q=" . urlencode($city) . "&appid=" . $apiKey . "&units=metric";

// Делаем запрос к API
$response = @file_get_contents($url);

// Если город не найден или ошибка
if ($response === false) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['message' => 'City not found']);
    exit;
}

// Обрабатываем ответ
$data = json_decode($response, true);

// Проверяем статус ответа API
if (isset($data['cod']) && $data['cod'] != 200) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['message' => 'City not found']);
    exit;
}

// Формируем ответ в нужном формате
$weatherData = [
    'city' => $data['name'],
    'temperature' => round($data['main']['temp']),
    'feels_like' => round($data['main']['feels_like']),
    'humidity' => $data['main']['humidity'],
    'description' => $data['weather'][0]['description']
];

// Возвращаем JSON
header('Content-Type: application/json');
echo json_encode($weatherData);