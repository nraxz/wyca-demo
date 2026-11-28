<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Form;

use App\Form\Type\DatePickerType;
use App\Form\Type\DurationType;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\ManualBooking;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<ManualBooking>
 */
final class ManualBookingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('bookingDate', DatePickerType::class, [
                'label' => 'date',
            ])
            ->add('duration', DurationType::class, [
                'label' => 'duration',
                'required' => true,
                'allow_negative' => true,
            ])
            ->add('comment', TextType::class, [
                'label' => 'comment',
                'required' => true,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ManualBooking::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'aariva_flexitime_booking',
        ]);
    }
}
