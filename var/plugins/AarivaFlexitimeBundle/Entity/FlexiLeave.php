<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Entity;

use App\Entity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use KimaiPlugin\AarivaFlexitimeBundle\Repository\FlexiLeaveRepository;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: FlexiLeaveRepository::class)]
#[ORM\Table(name: 'kimai2_ext_aariva_flexi_leave')]
#[ORM\Index(columns: ['user_id', 'start_date', 'end_date'], name: 'IDX_AARIVA_FLEXI_LEAVE_USER_RANGE')]
class FlexiLeave
{
    public const STATUS_NEW = 'new';
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const REASON_HOLIDAY_VACATION = 'holiday_vacation';
    public const REASON_PERSONAL_APPOINTMENT = 'personal_appointment';
    public const REASON_MEDICAL_DENTAL = 'medical_dental';
    public const REASON_CHILDCARE = 'childcare';
    public const REASON_CARING = 'caring';
    public const REASON_HOME_EMERGENCY = 'home_emergency';
    public const REASON_TRAVEL_DISRUPTION = 'travel_disruption';
    public const REASON_FLEXI_DAY = 'flexi_day';
    public const REASON_TRAINING = 'training';
    public const REASON_OTHER = 'other';

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?User $user = null;

    #[ORM\Column(name: 'start_date', type: Types::DATE_IMMUTABLE, nullable: false)]
    #[Assert\NotNull]
    private \DateTimeImmutable $startDate;

    #[ORM\Column(name: 'end_date', type: Types::DATE_IMMUTABLE, nullable: false)]
    #[Assert\NotNull]
    private \DateTimeImmutable $endDate;

    /** Half-day leave duration in seconds when not a full multi-day range; 0 = full days. */
    #[ORM\Column(type: Types::INTEGER, nullable: false, options: ['default' => 0])]
    private int $duration = 0;

    #[ORM\Column(type: Types::STRING, length: 20, nullable: false)]
    private string $status = self::STATUS_NEW;

    #[ORM\Column(type: Types::STRING, length: 64, nullable: true)]
    #[Assert\NotBlank]
    #[Assert\Choice(callback: 'getReasonCodes')]
    private ?string $reason = null;

    /** Free-text detail; required when reason is "other". */
    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    #[Assert\NotBlank(groups: ['OtherReason'])]
    #[Assert\Length(max: 255)]
    private ?string $comment = null;

    #[ORM\Column(name: 'rejection_comment', type: Types::STRING, length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $rejectionComment = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'approved_by_id', nullable: true, onDelete: 'SET NULL')]
    private ?User $approvedBy = null;

    #[ORM\Column(name: 'decided_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $decidedAt = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE, nullable: false)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $today = new \DateTimeImmutable('today');
        $this->startDate = $today;
        // Default To date is the next day; user can still change it.
        $this->endDate = $today->modify('+1 day');
        $this->createdAt = new \DateTimeImmutable('now');
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function getStartDate(): \DateTimeImmutable
    {
        return $this->startDate;
    }

    public function setStartDate(\DateTimeImmutable $startDate): self
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getEndDate(): \DateTimeImmutable
    {
        return $this->endDate;
    }

    public function setEndDate(\DateTimeImmutable $endDate): self
    {
        $this->endDate = $endDate;

        return $this;
    }

    public function getDuration(): int
    {
        return $this->duration;
    }

    public function setDuration(int $duration): self
    {
        $this->duration = $duration;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    /**
     * @return list<string>
     */
    public static function getReasonCodes(): array
    {
        return array_values(self::getReasonChoices());
    }

    /**
     * Most frequent reasons first; "Other" last (opens custom field).
     *
     * @return array<string, string> label translation key => reason code
     */
    public static function getReasonChoices(): array
    {
        return [
            'aariva_flexitime.reason.holiday_vacation' => self::REASON_HOLIDAY_VACATION,
            'aariva_flexitime.reason.personal_appointment' => self::REASON_PERSONAL_APPOINTMENT,
            'aariva_flexitime.reason.medical_dental' => self::REASON_MEDICAL_DENTAL,
            'aariva_flexitime.reason.childcare' => self::REASON_CHILDCARE,
            'aariva_flexitime.reason.caring' => self::REASON_CARING,
            'aariva_flexitime.reason.home_emergency' => self::REASON_HOME_EMERGENCY,
            'aariva_flexitime.reason.travel_disruption' => self::REASON_TRAVEL_DISRUPTION,
            'aariva_flexitime.reason.flexi_day' => self::REASON_FLEXI_DAY,
            'aariva_flexitime.reason.training' => self::REASON_TRAINING,
            'aariva_flexitime.reason.other' => self::REASON_OTHER,
        ];
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $reason): self
    {
        $this->reason = $reason;

        return $this;
    }

    public function isOtherReason(): bool
    {
        return $this->reason === self::REASON_OTHER;
    }

    public function getReasonLabelKey(): string
    {
        if ($this->reason === null || $this->reason === '') {
            return 'aariva_flexitime.reason.unknown';
        }

        return 'aariva_flexitime.reason.' . $this->reason;
    }

    /**
     * Display value for lists: translated preset, or custom text for "other".
     */
    public function getReasonDisplay(): string
    {
        if ($this->isOtherReason()) {
            return $this->comment ?? '';
        }

        return $this->getReasonLabelKey();
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): self
    {
        $this->comment = $comment;

        return $this;
    }

    public function getRejectionComment(): ?string
    {
        return $this->rejectionComment;
    }

    public function setRejectionComment(?string $rejectionComment): self
    {
        $this->rejectionComment = $rejectionComment;

        return $this;
    }

    public function getApprovedBy(): ?User
    {
        return $this->approvedBy;
    }

    public function setApprovedBy(?User $approvedBy): self
    {
        $this->approvedBy = $approvedBy;

        return $this;
    }

    public function getDecidedAt(): ?\DateTimeImmutable
    {
        return $this->decidedAt;
    }

    public function setDecidedAt(?\DateTimeImmutable $decidedAt): self
    {
        $this->decidedAt = $decidedAt;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isPending(): bool
    {
        return \in_array($this->status, [self::STATUS_NEW, self::STATUS_REQUESTED], true);
    }

    public function canBeEditedByRequester(): bool
    {
        return $this->isRejected();
    }

    /**
     * Clear decision fields and return the request to pending for re-approval.
     */
    public function prepareForResubmit(): self
    {
        $this->status = self::STATUS_REQUESTED;
        $this->rejectionComment = null;
        $this->approvedBy = null;
        $this->decidedAt = null;

        return $this;
    }

    public function coversDate(\DateTimeInterface $date): bool
    {
        $day = \DateTimeImmutable::createFromInterface($date)->setTime(0, 0, 0);

        return $day >= $this->startDate && $day <= $this->endDate;
    }

    /**
     * Inclusive calendar-day count (1 = same start and end date).
     */
    public function getDayCount(): int
    {
        return $this->startDate->diff($this->endDate)->days + 1;
    }

    public function setEndDateFromDayCount(int $days): self
    {
        $days = max(1, $days);
        $this->endDate = $this->startDate->modify('+' . ($days - 1) . ' days');

        return $this;
    }
}

