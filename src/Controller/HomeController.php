<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Front-end pages. They only render the HTML shell: the data comes from the API,
 * loaded in JavaScript with the JWT (assets/api.js), so access is checked by the API.
 */
final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/login', name: 'app_login', methods: ['GET'])]
    public function login(): Response
    {
        return $this->render('security/login.html.twig');
    }

    #[Route('/team', name: 'app_team', methods: ['GET'])]
    public function team(): Response
    {
        return $this->render('team/index.html.twig');
    }

    #[Route('/admin/users', name: 'app_admin_users', methods: ['GET'])]
    public function adminUsers(): Response
    {
        return $this->render('admin/users.html.twig');
    }

    #[Route('/absence-types', name: 'app_absence_types', methods: ['GET'])]
    public function absenceTypes(): Response
    {
        return $this->render('absence_type/index.html.twig');
    }
}
