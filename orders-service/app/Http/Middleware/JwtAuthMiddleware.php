<?php

namespace App\Http\Middleware;

use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * JwtAuthMiddleware — valida el token JWT que generó el Auth Service (.NET).
 *
 * Flujo:
 *   1. Angular hace login en el Auth Service → recibe token JWT
 *   2. Angular manda ese token en cada request a este servicio:
 *      Header: Authorization: Bearer eyJhbGci...
 *   3. Este middleware lo verifica con el mismo secreto (JWT_SECRET)
 *   4. Si es válido → la request pasa al controlador
 *   5. Si no → devuelve 401 Unauthorized
 *
 * IMPORTANTE: El Auth Service (.NET) y este servicio (PHP) comparten
 * el mismo JWT_SECRET → por eso uno puede verificar tokens del otro.
 */
class JwtAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'message' => 'Token de acceso requerido.',
            ], 401);
        }

        try {
            $secret  = config('jwt.secret');
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));

            // Verificar issuer (quién generó el token)
            $issuer = config('jwt.issuer');
            if (isset($decoded->iss) && $decoded->iss !== $issuer) {
                return response()->json(['message' => 'Token con issuer inválido.'], 401);
            }

            // Inyectar datos del usuario en la request para usarlos en controllers
            $request->merge([
                'auth_user_id'    => $decoded->sub  ?? null,
                'auth_user_email' => $decoded->email ?? null,
                'auth_user_name'  => $decoded->name  ?? null,
            ]);

        } catch (ExpiredException $e) {
            return response()->json(['message' => 'Token expirado. Inicia sesión nuevamente.'], 401);

        } catch (SignatureInvalidException $e) {
            return response()->json(['message' => 'Firma del token inválida.'], 401);

        } catch (\Exception $e) {
            return response()->json(['message' => 'Token inválido: ' . $e->getMessage()], 401);
        }

        return $next($request);
    }
}
