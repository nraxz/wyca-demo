<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Form;

use KimaiPlugin\AarivaFlexitimeBundle\Entity\FlexiLeave;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractType<FlexiLeave>
 */
final class FlexiLeaveRejectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('rejectionComment', TextareaType::class, [
            'label' => 'aariva_flexitime.rejection_reason',
            'required' => true,
            'attr' => [
                'rows' => 3,
                'placeholder' => 'aariva_flexitime.rejection_reason_placeholder',
            ],
            'constraints' => [
                new Assert\NotBlank(),
                new Assert\Length(max: 255),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FlexiLeave::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'aariva_flexitime_leave_reject',
        ]);
    }
}
