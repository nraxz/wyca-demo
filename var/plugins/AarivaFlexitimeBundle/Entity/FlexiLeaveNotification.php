<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Entity;

use App\Entity\User;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use KimaiPlugin\AarivaFlexitimeBundle\Repository\FlexiLeaveNotificationRepository;

#[ORM\Entity(repositoryClass: FlexiLeaveNotificationRepository::class)]
#[ORM\Table(name: 'kimai2_ext_aariva_flexi_leave_notification')]
#[ORM\Index(columns: ['user_id', 'read_at'], name: 'IDX_AARIVA_FLEXI_LEAVE_NOTIF_USER_READ')]
class FlexiLeaveNotification
{
    public const TYPE_SUBMITTED = 'submitted';
    public const TYPE_APPROVED = 'approved';
    public const TYPE_REJECTED = 'rejected';

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: FlexiLeave::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?FlexiLeave $leave = null;

    #[ORM\Column(type: Types::STRING, length: 32)]
    private string $type;

    #[ORM\Column(type: Types::STRING, length: 500)]
    private string $message;

    #[ORM\Column(type: Types::STRING, length: 500, nullable: true)]
    private ?string $url = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'read_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $readAt = null;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function getLeave(): ?FlexiLeave
    {
        return $this->leave;
    }

    public function setLeave(?FlexiLeave $leave): self
    {
        $this->leave = $leave;

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): self
    {
        $this->message = $message;

        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): self
    {
        $this->url = $url;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getReadAt(): ?DateTimeImmutable
    {
        return $this->readAt;
    }

    public function isRead(): bool
    {
        return $this->readAt !== null;
    }

    public function markRead(): self
    {
        $this->readAt = new DateTimeImmutable();

        return $this;
    }
}
