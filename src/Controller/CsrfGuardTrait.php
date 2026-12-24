<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

trait CsrfGuardTrait
{
    private function requireCsrfToken(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, $request->request->getString('_token'))) {
            throw new AccessDeniedHttpException('Недійсний CSRF-токен. Оновіть сторінку та спробуйте ще раз.');
        }
    }
}
