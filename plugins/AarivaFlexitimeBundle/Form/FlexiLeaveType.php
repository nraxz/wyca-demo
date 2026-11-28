<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Form;

use App\Form\Type\DatePickerType;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\FlexiLeave;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<FlexiLeave>
 */
final class FlexiLeaveType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('startDate', DatePickerType::class, [
                'label' => 'begin',
                'attr' => [
                    'class' => 'aariva-flexitime-leave-start',
                ],
            ])
            ->add('endDate', DatePickerType::class, [
                'label' => 'end',
                'attr' => [
                    'class' => 'aariva-flexitime-leave-end',
                ],
            ])
            ->add('reason', ChoiceType::class, [
                'label' => 'aariva_flexitime.reason',
                'choices' => FlexiLeave::getReasonChoices(),
                'placeholder' => 'aariva_flexitime.reason.placeholder',
                'required' => true,
                'choice_translation_domain' => 'messages',
                'attr' => [
                    'class' => 'aariva-flexitime-leave-reason',
                ],
            ])
            ->add('comment', TextType::class, [
                'label' => 'aariva_flexitime.reason_other',
                'required' => false,
                'attr' => [
                    'class' => 'aariva-flexitime-leave-reason-other',
                    'placeholder' => 'aariva_flexitime.reason_other_placeholder',
                ],
                'row_attr' => [
                    'class' => 'aariva-flexitime-leave-reason-other-row d-none',
                ],
            ]);

        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event): void {
            $data = $event->getData();
            if (!\is_array($data)) {
                return;
            }
            $reason = $data['reason'] ?? null;
            if ($reason !== FlexiLeave::REASON_OTHER) {
                $data['comment'] = null;
                $event->setData($data);
            }
        });

        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            /** @var FlexiLeave|null $leave */
            $leave = $event->getData();
            if (!$leave instanceof FlexiLeave) {
                return;
            }
            if ($leave->getEndDate() < $leave->getStartDate()) {
                $leave->setEndDate($leave->getStartDate()->modify('+1 day'));
            }
            if ($leave->isOtherReason()) {
                $comment = trim((string) $leave->getComment());
                $leave->setComment($comment !== '' ? $comment : null);
            } else {
                $leave->setComment(null);
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FlexiLeave::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'aariva_flexitime_leave',
            'validation_groups' => function (FormInterface $form): array {
                /** @var FlexiLeave|null $leave */
                $leave = $form->getData();
                $groups = ['Default'];
                if ($leave instanceof FlexiLeave && $leave->isOtherReason()) {
                    $groups[] = 'OtherReason';
                }

                return $groups;
            },
        ]);
    }
}
