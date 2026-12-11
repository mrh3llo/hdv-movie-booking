<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\AuthService;
use App\Support\ApiException;
use App\Support\Request;
use App\Support\Response;

final class AuthController
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function register(Request $request): Response
    {
        $user = $this->auth->register($request->json(), $request->ip());

        return Response::data($user, 201);
    }

    public function verifyEmail(Request $request): Response
    {
        $token = $request->json()['token'] ?? null;
        if (!is_string($token) || $token === '') {
            throw ApiException::badRequest('Thiếu token xác minh.');
        }

        return Response::data($this->auth->verifyEmail($token));
    }

    public function resendVerification(Request $request): Response
    {
        $message = $this->auth->resendVerification($request->json(), $request->ip());

        return Response::data(['message' => $message], 202);
    }

    public function login(Request $request): Response
    {
        $body = $request->json();
        $email = $body['email'] ?? null;
        $password = $body['password'] ?? null;
        if (!is_string($email) || !is_string($password)) {
            throw ApiException::badRequest('Cần cung cấp email và mật khẩu.');
        }

        return Response::data($this->auth->login($email, $password, $request->ip()));
    }

    public function logout(Request $request): Response
    {
        $context = AuthMiddleware::requireUser($request, $this->auth);
        $this->auth->logout($context['tokenHash']);

        return Response::noContent();
    }

    public function requestPasswordReset(Request $request): Response
    {
        $message = $this->auth->requestPasswordReset($request->json(), $request->ip());

        return Response::data(['message' => $message], 202);
    }

    public function resetPassword(Request $request): Response
    {
        $body = $request->json();
        $token = $body['token'] ?? null;
        $password = $body['newPassword'] ?? null;
        if (!is_string($token) || !is_string($password)) {
            throw ApiException::badRequest('Cần cung cấp token và mật khẩu mới.');
        }

        $this->auth->resetPassword($token, $password);

        return Response::noContent();
    }
}
