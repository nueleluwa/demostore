<?php

namespace App\Controller\Admin;

use App\Repository\ContactMessageRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/message')]
#[IsGranted('ROLE_ADMIN')]
class MessageController extends AbstractController
{
    private const MESSAGES_PER_PAGE = 10;

    #[Route('', name: 'app_admin_message_index', methods: ['GET'])]
    public function index(Request $request, ContactMessageRepository $messageRepository): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $messages = $messageRepository->findPage($page, self::MESSAGES_PER_PAGE);

        return $this->render('admin/message/index.html.twig', [
            'messages' => $messages,
            'page' => $page,
            'pageCount' => (int) ceil(count($messages) / self::MESSAGES_PER_PAGE),
        ]);
    }
}
