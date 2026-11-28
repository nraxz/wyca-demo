<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Controller;

use App\Controller\AbstractController;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Utils\PageSetup;
use Doctrine\ORM\EntityManagerInterface;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\ManualBooking;
use KimaiPlugin\AarivaFlexitimeBundle\Form\ManualBookingType;
use KimaiPlugin\AarivaFlexitimeBundle\Repository\ManualBookingRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/flexitime/bookings')]
#[IsGranted('aariva_flexitime_booking')]
final class ManualBookingController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
    ) {
    }

    #[Route(path: '', name: 'aariva_flexitime_booking_index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $current = $this->getUser();
        $profile = $current;
        $userId = $request->query->getInt('user');
        if ($userId > 0) {
            $selected = $this->userRepository->find($userId);
            if ($selected instanceof User && $this->isGranted('hours', $selected)) {
                $profile = $selected;
            }
        }

        /** @var ManualBookingRepository $repo */
        $repo = $this->entityManager->getRepository(ManualBooking::class);
        $bookings = $repo->findForUser($profile);

        $booking = new ManualBooking();
        $booking->setUser($profile);
        $form = $this->createForm(ManualBookingType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $booking->setCreatedBy($current);
            $repo->save($booking);
            $this->flashSuccess('action.update.success');

            return $this->redirectToRoute('aariva_flexitime_booking_index', [
                'user' => $profile->getId(),
            ]);
        }

        $page = new PageSetup('aariva_flexitime.manual_bookings');
        $page->setActionName('aariva_flexitime_booking');

        return $this->render('@AarivaFlexitime/booking/index.html.twig', [
            'page_setup' => $page,
            'bookings' => $bookings,
            'form' => $form->createView(),
            'profile' => $profile,
        ]);
    }
}
