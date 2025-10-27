<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\JWTService;
use Exception;

class JWTAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */

    protected $jwtService;

    public function __construct(JWTService $jwtService)
    {
        $this->jwtService = $jwtService;
    }


    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = $request -> header('Authorization');
        if(!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json([
                'status'=>'unauthorized',
                'message'=>'Unauthorized'
            ],401);
        }

        //Extraemos el token removiendo la palabra Bearer
        $token = substr($authHeader, strlen('Bearer '));

        try {
            
            //Decodificar el access token
            $decoded = $this->jwtService->decodeAccessToken($token);
            
            if($decoded->type != 'access_token'){
                return response()->json([
                    'status'=>'unauthorized',
                    'message'=>'Invalid token type'
                ],401);
            }

            return $next($request);

        } catch (\Exception $e) {
            return response()->json([
                'status'=>'unauthorized',
                'message'=>'Invalid or expired token'. $e->getMessage(),
            ],401);
        }
        
    }
}
