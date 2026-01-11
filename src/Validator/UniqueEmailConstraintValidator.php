<?php

namespace App\Validator;

use App\Entity\Utilisateur;
use App\Repository\EmailSecondaireRepository;
use App\Repository\UtilisateurRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class UniqueEmailConstraintValidator extends ConstraintValidator
{
    public function __construct(
        private UtilisateurRepository $utilisateurRepository,
        private EmailSecondaireRepository $emailSecondaireRepository
    ) {}

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueEmailConstraint) {
            throw new UnexpectedTypeException($constraint, UniqueEmailConstraint::class);
        }

        if (!$value instanceof Utilisateur) {
            throw new UnexpectedTypeException($value, Utilisateur::class);
        }

        // Si pas d'email, laisser la validation NotBlank gérer
        if (null === $value->getAdresseEmail() || '' === $value->getAdresseEmail()) {
            return;
        }

        $email = $value->getAdresseEmail();
        $emailHash = hash('sha256', strtolower(trim($email)));

        // Vérifier dans les emails principaux (sauf si c'est une mise à jour du même utilisateur)
        $existingUser = $this->utilisateurRepository->findOneBy(['emailHash' => $emailHash]);
        if ($existingUser && $existingUser->getId() !== $value->getId()) {
            $this->context->buildViolation($constraint->message)
                ->atPath('adresseEmail')
                ->addViolation();
            return;
        }

        // Vérifier dans les emails secondaires
        $existingSecondaryEmail = $this->emailSecondaireRepository->findOneBy(['emailHash' => $emailHash]);
        if ($existingSecondaryEmail) {
            $this->context->buildViolation($constraint->message)
                ->atPath('adresseEmail')
                ->addViolation();
            return;
        }
    }
}
