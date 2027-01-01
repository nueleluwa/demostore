<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationType;
use App\Service\UserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserService $userService, Security $security): Response
    {
        if ($this->getUser()) {
            return $this->redirect('/');
        }

        $user = new User();
        $form = $this->createForm(RegistrationType::class, $user, ['action' => $this->generateUrl('app_register')]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $userService->register($user, $form->get('plainPassword')->getData());
            $this->addFlash('success', 'Welcome! Your account is ready.');

            return $security->login($user, 'form_login', 'main') ?? $this->redirect('/');
        }

        return $this->render('security/account.html.twig', [
            'tab' => 'signup',
            'lastEmail' => '',
            'error' => null,
            'form' => $form,
        ]);
    }
}
