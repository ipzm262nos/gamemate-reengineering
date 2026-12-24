<?php

namespace App\Controller;

use App\Form\Data\RegistrationData;
use App\Form\RegistrationType;
use App\Service\AccountService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request, AccountService $accounts): Response
    {
        $data = new RegistrationData();
        $form = $this->createForm(RegistrationType::class, $data)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $accounts->register((string) $data->email, (string) $data->username, (string) $data->password);

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/register.html.twig', ['form' => $form]);
    }
}
