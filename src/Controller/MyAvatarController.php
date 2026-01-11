<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MyAvatarController extends AbstractController
{
    #[Route('/', name: 'myavatar')]
    public function index(): Response
    {
        return $this->render('myavatar/index.html.twig');
    }

    #[Route('/maintenance', name: 'maintenance', methods: ['GET'])]
    public function maintenance(): Response
    {
        return $this->render('maintenance.html.twig');
    }
}

