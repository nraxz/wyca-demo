<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Form;

use App\Form\Type\CustomerType;
use App\Form\Type\DateRangeType;
use App\Form\Type\TeamType;
use App\Form\Type\UserType;
use Doctrine\ORM\EntityRepository;
use KimaiPlugin\AdvancedReportingBundle\Entity\Directorate;
use KimaiPlugin\AdvancedReportingBundle\Reporting\ReportFilterQuery;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<ReportFilterQuery>
 */
final class ReportFilterForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('dateRange', DateRangeType::class, [
            'required' => true,
        ]);

        $builder->add('directorate', EntityType::class, [
            'class' => Directorate::class,
            'required' => false,
            'placeholder' => 'advanced_reporting.filter.all_directorates',
            'choice_label' => 'name',
            'query_builder' => function (EntityRepository $repository) {
                return $repository->createQueryBuilder('d')
                    ->andWhere('d.active = true')
                    ->orderBy('d.name', 'ASC');
            },
        ]);

        $builder->add('team', TeamType::class, [
            'required' => false,
        ]);

        if ($options['include_member']) {
            $builder->add('member', UserType::class, [
                'required' => false,
                'label' => 'user',
                'placeholder' => 'advanced_reporting.filter.all_members',
                'include_current_user_if_system_account' => true,
            ]);
        }

        $builder->add('customer', CustomerType::class, [
            'required' => false,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ReportFilterQuery::class,
            'csrf_protection' => false,
            'method' => 'GET',
            'translation_domain' => 'messages',
            'include_member' => true,
        ]);

        $resolver->setAllowedTypes('include_member', 'bool');
    }
}
