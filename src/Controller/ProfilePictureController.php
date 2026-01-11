<?php

namespace App\Controller;

use App\Entity\EmailSecondaire;
use App\Entity\Utilisateur;
use App\Form\EmailSecondaireType;
use App\Repository\EmailSecondaireRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ProfilePictureController extends AbstractController
{
    public function __construct(
        #[Autowire('%dossier_photo_profil%')] private string $profilePicturesDirectory
    ) {}

    #[Route('/profile/picture', name: 'app_profile_picture_manage', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function manage(): Response
    {
        return $this->render('profile_picture/manage.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/profile/picture/upload', name: 'app_profile_picture_upload', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function upload(
        Request $request,
        SluggerInterface $slugger,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();
        $file = $request->files->get('profile_picture');

        if (!$file) {
            return $this->redirectToRoute('app_profile_picture_manage');
        }

        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowedMimeTypes)) {
            $this->addFlash('error', 'Format de fichier non supporté. Utilisez JPG, PNG, GIF ou WebP.');
            return $this->redirectToRoute('app_profile_picture_manage');
        }

        if ($file->getSize() > 2 * 1024 * 1024) {
            $this->addFlash('error', 'Le fichier est trop volumineux. Taille maximale : 2 MB.');
            return $this->redirectToRoute('app_profile_picture_manage');
        }

        if ($user->getNomPhotoProfil()) {
            $oldFile = $this->profilePicturesDirectory . '/' . $user->getNomPhotoProfil();
            if (file_exists($oldFile)) {
                unlink($oldFile);
            }
        }

        if (!is_dir($this->profilePicturesDirectory)) {
            mkdir($this->profilePicturesDirectory, 0755, true);
        }

        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $newFilename = $safeFilename . '-' . uniqid() . '.' . $file->guessExtension();

        try {
            $file->move($this->profilePicturesDirectory, $newFilename);
            $user->setNomPhotoProfil($newFilename);
            $entityManager->flush();
            $this->addFlash('success', 'Photo de profil mise à jour avec succès !');
        } catch (FileException $e) {
            $this->addFlash('error', 'Erreur lors du téléchargement de la photo.');
        }

        return $this->redirectToRoute('app_profile_picture_manage');
    }

    #[Route('/profile/picture/delete', name: 'app_profile_picture_delete', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();

        if ($user->getNomPhotoProfil()) {
            $filePath = $this->profilePicturesDirectory . '/' . $user->getNomPhotoProfil();

            if (file_exists($filePath)) {
                unlink($filePath);
            }

            $user->setNomPhotoProfil(null);
            $entityManager->flush();
            $this->addFlash('success', 'Photo de profil supprimée.');
        }

        return $this->redirectToRoute('app_profile_picture_manage');
    }

    #[Route('/avatar/{hash}', name: 'app_avatar_by_hash', methods: ['GET'])]    
    public function getAvatarByHash(string $hash, UtilisateurRepository $utilisateurRepository, EmailSecondaireRepository $emailSecondaireRepository): Response
    {
        // Chercher d'abord dans les emails principaux
        $user = $utilisateurRepository->findOneBy(['emailHash' => $hash]);

        // Si pas trouvé, chercher dans les emails secondaires
        if (!$user) {
            $emailSecondaire = $emailSecondaireRepository->findOneBy(['emailHash' => $hash]);
            if ($emailSecondaire) {
                $user = $emailSecondaire->getUtilisateur();
            }
        }

        if (!$user || !$user->getNomPhotoProfil()) {
            return $this->getDefaultAvatar();
        }

        if (!$user->isProfileVisible() && !$this->isGranted('ROLE_ADMIN')) {
            return $this->getDefaultAvatar();
        }

        $filePath = $this->profilePicturesDirectory . '/' . $user->getNomPhotoProfil();

        if (!file_exists($filePath)) {
            return $this->getDefaultAvatar();
        }

        $response = new BinaryFileResponse($filePath);
        $response->headers->set('Cache-Control', 'no-cache, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }

    #[Route('/profile/picture/toggle-visibility', name: 'app_profile_picture_toggle_visibility', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function toggleVisibility(EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $this->getUser();
        $user->setIsProfileVisible(!$user->isProfileVisible());
        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'isVisible' => $user->isProfileVisible(),
            'message' => $user->isProfileVisible()
                ? 'Votre profil est maintenant visible'
                : 'Votre profil est maintenant masqué'
        ]);
    }

    #[Route('/profile/email/add', name: 'app_profile_email_add', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function addSecondaryEmail(
        Request $request,
        EntityManagerInterface $entityManager,
        EmailSecondaireRepository $emailSecondaireRepository
    ): JsonResponse {
        $user = $this->getUser();
        $data = json_decode($request->getContent(), true);
        $email = $data['email'] ?? '';

        // Validation
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Adresse email invalide'
            ], Response::HTTP_BAD_REQUEST);
        }

        // Vérifier si l'email existe déjà
        $emailHash = hash('sha256', strtolower(trim($email)));
        if ($emailSecondaireRepository->emailHashExists($emailHash)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Cette adresse email est déjà utilisée'
            ], Response::HTTP_CONFLICT);
        }

        // Créer l'email secondaire
        $emailSecondaire = new EmailSecondaire();
        $emailSecondaire->setAdresseEmail($email);
        $emailSecondaire->setUtilisateur($user);

        $entityManager->persist($emailSecondaire);
        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'message' => 'Email secondaire ajouté avec succès',
            'email' => [
                'id' => $emailSecondaire->getId(),
                'adresse' => $emailSecondaire->getAdresseEmail(),
                'hash' => $emailSecondaire->getEmailHash(),
                'url' => $this->generateUrl('app_avatar_by_hash', ['hash' => $emailSecondaire->getEmailHash()], true)
            ]
        ]);
    }

    #[Route('/profile/email/delete/{id}', name: 'app_profile_email_delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_USER')]
    public function deleteSecondaryEmail(
        EmailSecondaire $emailSecondaire,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $user = $this->getUser();

        // Vérifier que l'email appartient bien à l'utilisateur
        if ($emailSecondaire->getUtilisateur() !== $user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Accès refusé'
            ], Response::HTTP_FORBIDDEN);
        }

        $entityManager->remove($emailSecondaire);
        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'message' => 'Email secondaire supprimé'
        ]);
    }

    private function getDefaultAvatar(): BinaryFileResponse
    {
        $path = dirname(__DIR__, 2) . '/public/img/utilisateurs/anonyme.jpg';

        if (!file_exists($path)) {
            throw new \RuntimeException('Avatar par défaut introuvable');
        }

        return new BinaryFileResponse($path);
    }
}
