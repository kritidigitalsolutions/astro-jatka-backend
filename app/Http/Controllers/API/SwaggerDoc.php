<?php

namespace App\Http\Controllers\API;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="Astroway Backend Mobile REST API",
 *     version="1.0.0",
 *     description="Complete Interactive Swagger OpenAPI 3.0 Documentation for Astroway Customer App, Astrologer Partner App, and Admin Services.",
 *     @OA\Contact(
 *         email="support@astroway.com",
 *         name="Astroway API Support"
 *     )
 * )
 *
 * @OA\Server(
 *     url="http://localhost/Backend",
 *     description="Localhost Server"
 * )
 * @OA\Server(
 *     url="http://192.168.1.3/Backend",
 *     description="Local Wi-Fi Network Server (Real Mobile Devices)"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Enter JWT Bearer Token for authenticated requests"
 * )
 */
class SwaggerDoc
{
}
