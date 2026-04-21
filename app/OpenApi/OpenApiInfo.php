<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    description: 'RESTful API for managing products. All endpoints except /login require Bearer token authentication.',
    title: 'BestWeb Product Manager API',
    contact: new OA\Contact(email: 'admin@bestweb.test')
)]
#[OA\Server(url: '/', description: 'Local server')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'Use the token returned from POST /api/login'
)]
class OpenApiInfo {}
