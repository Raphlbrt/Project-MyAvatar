<?php

namespace App\Form;

use App\Entity\EmailSecondaire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EmailSecondaireType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('adresseEmail', EmailType::class, [
                'label' => 'Adresse email secondaire',
                'attr' => [
                    'placeholder' => 'exemple@email.com',
                    'class' => 'form-input'
                ]
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EmailSecondaire::class,
        ]);
    }
}
