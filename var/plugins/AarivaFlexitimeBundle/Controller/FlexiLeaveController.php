<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Controller;

use App\Controller\AbstractController;
use App\Utils\PageSetup;
use Doctrine\ORM\EntityManagerInterface;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\FlexiLeave;
use KimaiPlugin\AarivaFlexitimeBundle\Form\FlexiLeaveRejectType;
use KimaiPlugin\AarivaFlexitimeBundle\Form\FlexiLeaveType;
use KimaiPlugin\AarivaFlexitimeBundle\Repository\FlexiLeaveRepository;
use KimaiPlugin\AarivaFlexitimeBundle\Service\FlexiLeaveNotificationService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/flexitime/leave')]
#[IsGranted('aariva_flexitime_leave')]
final class FlexiLeaveController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FlexiLeaveNotificationService $notificationService,
    ) {
    }

    private function repository(): FlexiLeaveRepository
    {
        /** @var FlexiLeaveRepository $repo */
        $repo = $this->entityManager->getRepository(FlexiLeave::class);

        return $repo;
    }

    #[Route(path: '', name: 'aariva_flexitime_leave_index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $user = $this->getUser();
        $leave = new FlexiLeave();
        $leave->setUser($user);

        $form = $this->createForm(FlexiLeaveType::class, $leave);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $leave->setStatus(FlexiLeave::STATUS_REQUESTED);
            $this->repository()->save($leave);
            $this->notificationService->notifyApproversOnSubmit($leave, false);
            $this->flashSuccess('aariva_flexitime.leave_requested');

            return $this->redirectToRoute('aariva_flexitime_leave_index');
        }

        return $this->renderLeaveIndex($form->createView(), editing: false);
    }

    #[Route(path: '/{id}/edit', name: 'aariva_flexitime_leave_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, int $id): Response
    {
        $leave = $this->repository()->find($id);
        if ($leave === null) {
            throw $this->createNotFoundException();
        }
        if ($leave->getUser()?->getId() !== $this->getUser()->getId()) {
            throw $this->createAccessDeniedException();
        }
        if (!$leave->canBeEditedByRequester()) {
            $this->flashError('aariva_flexitime.leave_edit_not_allowed');

            return $this->redirectToRoute('aariva_flexitime_leave_index');
        }

        $form = $this->createForm(FlexiLeaveType::class, $leave);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $leave->prepareForResubmit();
            $this->repository()->save($leave);
            $this->notificationService->notifyApproversOnSubmit($leave, true);
            $this->flashSuccess('aariva_flexitime.leave_resubmitted');

            return $this->redirectToRoute('aariva_flexitime_leave_index');
        }

        return $this->renderLeaveIndex($form->createView(), editing: true, editingLeave: $leave);
    }

    #[Route(path: '/{id}/approve', name: 'aariva_flexitime_leave_approve', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('aariva_flexitime_leave_approve')]
    public function approve(int $id): Response
    {
        $leave = $this->repository()->find($id);
        if ($leave === null) {
            throw $this->createNotFoundException();
        }
        if (!$leave->isPending() || !$this->canDecide($leave)) {
            throw $this->createAccessDeniedException();
        }

        $actor = $this->getUser();
        $leave->setStatus(FlexiLeave::STATUS_APPROVED);
        $leave->setRejectionComment(null);
        $leave->setApprovedBy($actor);
        $leave->setDecidedAt(new \DateTimeImmutable('now'));
        $this->repository()->save($leave);
        $this->notificationService->notifyRequesterOnDecision($leave, $actor, true);
        $this->flashSuccess('aariva_flexitime.leave_approved');

        return $this->redirectToRoute('aariva_flexitime_leave_index');
    }

    #[Route(path: '/{id}/reject', name: 'aariva_flexitime_leave_reject', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('aariva_flexitime_leave_approve')]
    public function reject(Request $request, int $id): Response
    {
        $leave = $this->repository()->find($id);
        if ($leave === null) {
            throw $this->createNotFoundException();
        }
        if (!$leave->isPending() || !$this->canDecide($leave)) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(FlexiLeaveRejectType::class, $leave);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $actor = $this->getUser();
            $leave->setStatus(FlexiLeave::STATUS_REJECTED);
            $leave->setApprovedBy($actor);
            $leave->setDecidedAt(new \DateTimeImmutable('now'));
            $this->repository()->save($leave);
            $this->notificationService->notifyRequesterOnDecision($leave, $actor, false);
            $this->flashSuccess('aariva_flexitime.leave_rejected');

            return $this->redirectToRoute('aariva_flexitime_leave_index');
        }

        $page = new PageSetup('aariva_flexitime.reject_leave');

        return $this->render('@AarivaFlexitime/leave/reject.html.twig', [
            'page_setup' => $page,
            'form' => $form->createView(),
            'leave' => $leave,
        ]);
    }

    private function renderLeaveIndex($formView, bool $editing, ?FlexiLeave $editingLeave = null): Response
    {
        $user = $this->getUser();
        $own = $this->repository()->findForUser($user);
        $pending = [];
        if ($this->isGranted('aariva_flexitime_leave_approve')) {
            $pending = $this->isGranted('aariva_flexitime_booking')
                ? $this->repository()->findAllPending()
                : $this->repository()->findPendingForSupervisor($user);
        }

        $page = new PageSetup($editing ? 'aariva_flexitime.edit_leave' : 'aariva_flexitime.flexi_leave');

        return $this->render('@AarivaFlexitime/leave/index.html.twig', [
            'page_setup' => $page,
            'form' => $formView,
            'leaves' => $own,
            'pending' => $pending,
            'editing' => $editing,
            'editing_leave' => $editingLeave,
        ]);
    }

    private function canDecide(FlexiLeave $leave): bool
    {
        if ($this->isGranted('aariva_flexitime_booking')) {
            return true;
        }
        $subject = $leave->getUser();
        $actor = $this->getUser();

        return $subject !== null && $subject->getSupervisor()?->getId() === $actor->getId();
    }
}
