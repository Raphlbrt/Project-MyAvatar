<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use App\Validator\UniqueEmailConstraint;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_LOGIN', fields: ['login'])]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['adresseEmail'])]
#[UniqueEntity('login',message: 'Login déjà utilisé')]
#[UniqueEmailConstraint]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\NotNull]
    #[Assert\Length(min: 4, max: 20, minMessage: 'Login trop court, il faut au moins 4 caractères !', maxMessage: 'Login trop long, 20 caractères max !')]
    private ?string $login = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\NotNull]
    #[Assert\Email(message: "Adresse mail non valide")]
    private ?string $adresseEmail = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $nomPhotoProfil = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $emailHash = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => true])]
    private bool $isProfileVisible = true;

    /**
     * @var Collection<int, EmailSecondaire>
     */
    #[ORM\OneToMany(targetEntity: EmailSecondaire::class, mappedBy: 'utilisateur', orphanRemoval: true)]
    private Collection $emailsSecondaires;

    public function __construct()
    {
        $this->emailsSecondaires = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLogin(): ?string
    {
        return $this->login;
    }

    public function setLogin(string $login): static
    {
        $this->login = $login;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->login;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // @deprecated, to be removed when upgrading to Symfony 8
    }

    public function getAdresseEmail(): ?string
    {
        return $this->adresseEmail;
    }

    public function setAdresseEmail(string $adresseEmail): static
    {
        $this->adresseEmail = $adresseEmail;
        // Générer automatiquement le hash SHA256 quand l'email change
        $this->emailHash = hash('sha256', strtolower(trim($adresseEmail)));

        return $this;
    }

    public function getNomPhotoProfil(): ?string
    {
        return $this->nomPhotoProfil;
    }

    public function setNomPhotoProfil(?string $nomPhotoProfil): static
    {
        $this->nomPhotoProfil = $nomPhotoProfil;

        return $this;
    }

    public function getEmailHash(): ?string
    {
        return $this->emailHash;
    }

    public function setEmailHash(?string $emailHash): static
    {
        $this->emailHash = $emailHash;

        return $this;
    }

    public function isProfileVisible(): bool
    {
        return $this->isProfileVisible;
    }

    public function setIsProfileVisible(bool $isProfileVisible): static
    {
        $this->isProfileVisible = $isProfileVisible;

        return $this;
    }

    /**
     * @return Collection<int, EmailSecondaire>
     */
    public function getEmailsSecondaires(): Collection
    {
        return $this->emailsSecondaires;
    }

    public function addEmailsSecondaire(EmailSecondaire $emailsSecondaire): static
    {
        if (!$this->emailsSecondaires->contains($emailsSecondaire)) {
            $this->emailsSecondaires->add($emailsSecondaire);
            $emailsSecondaire->setUtilisateur($this);
        }

        return $this;
    }

    public function removeEmailsSecondaire(EmailSecondaire $emailsSecondaire): static
    {
        if ($this->emailsSecondaires->removeElement($emailsSecondaire)) {
            // set the owning side to null (unless already changed)
            if ($emailsSecondaire->getUtilisateur() === $this) {
                $emailsSecondaire->setUtilisateur(null);
            }
        }

        return $this;
    }
}
