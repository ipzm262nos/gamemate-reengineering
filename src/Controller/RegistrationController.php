<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    use CsrfGuardTrait;

    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher,
        UserRepository $userRepo
    ): Response {
        if ($request->isMethod('GET')) {
            return $this->render('security/register.html.twig');
        }

        $this->requireCsrfToken($request, 'register');

        $email = trim((string) $request->request->get('email'));
        $username = trim((string) $request->request->get('username'));
        $password = (string) $request->request->get('password');

        if ($email === '' || $username === '' || $password === '') {
            $this->addFlash('error', 'Всі поля обов\'язкові для заповнення.');
            return $this->redirectToRoute('app_register');
        }

        if (mb_strlen($password) < 6) {
            $this->addFlash('error', 'Пароль повинен містити щонайменше 6 символів.');
            return $this->redirectToRoute('app_register');
        }

        if ($userRepo->findOneBy(['email' => $email])) {
            $this->addFlash('error', 'Цей email вже зареєстрований.');
            return $this->redirectToRoute('app_register');
        }

        if ($userRepo->findOneBy(['username' => $username])) {
            $this->addFlash('error', 'Цей нікнейм вже зайнятий.');
            return $this->redirectToRoute('app_register');
        }

        $user = (new User())
            ->setEmail($email)
            ->setUsername($username)
            ->setRoles(['ROLE_USER', 'ROLE_PLAYER']);
        $user->setPassword($hasher->hashPassword($user, $password));

        $em->persist($user);
        $em->flush();

        return $this->redirectToRoute('app_login');
    }
}
