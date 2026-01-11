<?php

namespace App\Security\Voter;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

final class UtilisateurVoter extends Voter
{
    public const DELETE = 'UTILISATEUR_DELETE';
    public const EDIT   = 'UTILISATEUR_EDIT';

    public function __construct(private Security $security) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::DELETE, self::EDIT])
            && $subject instanceof \App\Entity\Utilisateur;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof UserInterface) {
            return false;
        }

        return match ($attribute) {
            self::DELETE => ($this->security->isGranted("ROLE_ADMIN") && !in_array("ROLE_ADMIN", $subject->getRoles())) || ($user instanceof \App\Entity\Utilisateur && $user->getId() === $subject->getId()),
            self::EDIT => $user instanceof \App\Entity\Utilisateur && $user->getId() === $subject->getId(),
            default => false,
        };

    }
}
