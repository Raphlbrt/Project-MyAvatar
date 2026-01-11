<?php

namespace App\Repository;

use App\Entity\EmailSecondaire;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EmailSecondaire>
 */
class EmailSecondaireRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmailSecondaire::class);
    }

    /**
     * Vérifie si un hash email existe déjà (email principal ou secondaire)
     */
    public function emailHashExists(string $emailHash): bool
    {
        // Vérifier dans les emails secondaires
        $secondaryExists = $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.emailHash = :hash')
            ->setParameter('hash', $emailHash)
            ->getQuery()
            ->getSingleScalarResult() > 0;

        if ($secondaryExists) {
            return true;
        }

        // Vérifier dans les emails principaux
        $em = $this->getEntityManager();
        $primaryExists = $em->createQueryBuilder()
            ->select('COUNT(u.id)')
            ->from('App\Entity\Utilisateur', 'u')
            ->where('u.emailHash = :hash')
            ->setParameter('hash', $emailHash)
            ->getQuery()
            ->getSingleScalarResult() > 0;

        return $primaryExists;
    }
}
