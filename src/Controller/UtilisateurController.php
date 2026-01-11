<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\UtilisateurType;
use App\Repository\UtilisateurRepository;
use App\Service\FlashMessageHelperInterface;
use App\Service\UtilisateurManagerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\HttpFoundation\JsonResponse;

final class UtilisateurController extends AbstractController
{
    #[Route('/inscription', name: 'inscription', methods: ['GET','POST'])]
    public function inscription(Request $request, EntityManagerInterface $entityManager, UtilisateurManagerInterface $utilisateurManager, FlashMessageHelperInterface $flashMessageHelper): Response
    {
        if($this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('myavatar');
        } else {
            $utilisateur = new Utilisateur();

            $form = $this->createForm(UtilisateurType::class, $utilisateur, [
                'method' => 'POST',
                'action' => $this->generateUrl('inscription'),
            ]);

            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $plainpassword = $form['plainPassword']->getData();
                $fichierPhotoProfil = $form['fichierPhotoProfil']->getData();
                $utilisateurManager->processNewUtilisateur($utilisateur,$plainpassword,$fichierPhotoProfil);
                $entityManager->persist($utilisateur);
                $entityManager->flush();
                $this->addFlash('success', 'Inscription réussie !');
                return $this->redirectToRoute('myavatar');
            }else {
                $flashMessageHelper->addFormErrorsAsFlash($form);
            }

            return $this->render('utilisateur/inscription.html.twig', [
                'formulaire' => $form,
            ]);
        }
    }

    #[Route('/connexion', name: 'connexion', methods: ['GET','POST'])]
    public function connexion(AuthenticationUtils $authenticationUtils): Response {
        if($this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('myavatar');
        } else {
            $lastUsername = $authenticationUtils->getLastUsername();
            return $this->render('utilisateur/connexion.html.twig', [
                'lastUsername' => $lastUsername]);
        }
    }

    #[Route('/admin/dashboard', name: 'admin_dashboard', methods: ['GET'])]
    public function admin(UtilisateurRepository $UR): Response {
        if($this->isGranted('ROLE_ADMIN')) {
            return $this->render('admin/dashboard.html.twig', ["users" => $UR->getAll()]);
        }
        else return $this->redirectToRoute('myavatar');
    }

    #[IsGranted(attribute: 'UTILISATEUR_DELETE', subject: 'user')]
    #[Route('/user/delete/{id}', name: 'delete_utilisateur', options: ['expose' => true], methods: ['DELETE'])]
    public function deleteUtilisateur(
        Utilisateur $user,
        EntityManagerInterface $entityManager,
        TokenStorageInterface $tokenStorage,
        Request $request
    ): Response {
        try {
            $current = $this->getUser();
            $isSelf = $current instanceof Utilisateur && $current->getId() === $user->getId();

            $entityManager->remove($user);
            $entityManager->flush();

            $this->addFlash('success', 'Utilisateur supprimé avec succès');

            if ($isSelf) {
                $tokenStorage->setToken(null);
                $request->getSession()?->migrate(true);
            }

            $homeUrl = $this->generateUrl('myavatar');

            if ($request->isXmlHttpRequest()) {
                $payload = [
                    'success' => true,
                    'message' => 'Utilisateur supprimé avec succès',
                ];
                if ($isSelf) {
                    $payload['redirect'] = $homeUrl;
                }

                return $this->json($payload, Response::HTTP_OK);
            }

            if ($isSelf) {
                return $this->redirect($homeUrl, 303);
            }

            return new Response(null, Response::HTTP_NO_CONTENT);

        } catch (\Throwable $e) {
            return $this->json(
                ['success' => false, 'message' => 'Erreur lors de la suppression de l\'utilisateur'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    #[IsGranted(attribute: 'UTILISATEUR_EDIT', subject: 'user')]
    #[Route('/user/{id}/edit', name: 'user_edit', options: ['expose' => true], methods: ['PUT','POST'])]
    public function editUtilisateur(
        Utilisateur $user,
        Request $request,
        EntityManagerInterface $em,
        UtilisateurRepository $repo
    ): Response {
        if (!$request->isXmlHttpRequest()) {
            return new JsonResponse(['success' => false, 'message' => 'Requête invalide'], Response::HTTP_BAD_REQUEST);
        }

        $csrf = $request->headers->get('X-CSRF-TOKEN');
        if (!$this->isCsrfTokenValid('user_edit_'.$user->getId(), $csrf)) {
            return new JsonResponse(['success' => false, 'message' => 'CSRF invalide'], Response::HTTP_FORBIDDEN);
        }

        $data  = json_decode($request->getContent() ?? '', true) ?? [];
        $name  = trim((string)($data['name']  ?? ''));
        $email = trim((string)($data['email'] ?? ''));

        if ($name === '') {
            return new JsonResponse(['success' => false, 'message' => 'Le nom est obligatoire'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return new JsonResponse(['success' => false, 'message' => 'E‑mail invalide'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $emailNorm = mb_strtolower($email);

        $other = $repo->findOneBy(['adresseEmail' => $emailNorm]);
        if ($other && $other->getId() !== $user->getId()) {
            return new JsonResponse(['success' => false, 'message' => 'Cet e‑mail est déjà utilisé'], Response::HTTP_CONFLICT);
        }

        $user->setLogin($name);
        $user->setAdresseEmail($emailNorm);

        $em->flush();

        $this->addFlash('success', 'Profil mis à jour');

        return new JsonResponse([
            'success' => true,
            'message' => 'Profil mis à jour avec succès',
            'data' => [
                'name'  => $user->getLogin(),
                'email' => $user->getAdresseEmail(),
            ],
        ], Response::HTTP_OK);
    }

    #[Route('/api/check-login', name: 'api_check_login', options: ['expose' => true], methods: ['POST'])]
    public function checkLoginAvailability(Request $request, UtilisateurRepository $repo): JsonResponse
    {
        $data = json_decode($request->getContent() ?? '', true) ?? [];
        $login = trim((string)($data['login'] ?? ''));

        if ($login === '') {
            return new JsonResponse(['available' => false, 'message' => 'Login requis'], Response::HTTP_BAD_REQUEST);
        }

        $existingUser = $repo->findOneBy(['login' => $login]);

        if ($existingUser) {
            return new JsonResponse([
                'available' => false,
                'message' => 'Ce login est déjà utilisé'
            ], Response::HTTP_OK);
        }

        return new JsonResponse([
            'available' => true,
            'message' => 'Login disponible'
        ], Response::HTTP_OK);
    }

    #[Route('/api/check-email', name: 'api_check_email', options: ['expose' => true], methods: ['POST'])]
    public function checkEmailAvailability(Request $request, UtilisateurRepository $repo): JsonResponse
    {
        $data = json_decode($request->getContent() ?? '', true) ?? [];
        $email = trim((string)($data['email'] ?? ''));
        $userId = (int)($data['userId'] ?? 0);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return new JsonResponse(['available' => false, 'message' => 'Email invalide'], Response::HTTP_BAD_REQUEST);
        }

        $emailNorm = mb_strtolower($email);
        $existingUser = $repo->findOneBy(['adresseEmail' => $emailNorm]);

        if ($existingUser && (!$userId || $existingUser->getId() !== $userId)) {
            return new JsonResponse([
                'available' => false,
                'message' => 'Cette adresse email est déjà utilisée'
            ], Response::HTTP_OK);
        }

        return new JsonResponse([
            'available' => true,
            'message' => 'Email disponible'
        ], Response::HTTP_OK);
    }

}
