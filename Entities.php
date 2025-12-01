<?php
/**
 * FrontAccounting ContractManagement Module Entities
 *
 * Entity classes for Contract Management functionality.
 *
 * @package FA\Modules\ContractManagement
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\ContractManagement\Entities;

/**
 * Contract Entity
 *
 * Represents a contract in the system.
 */
class Contract
{
    private int $id;
    private string $contractReference;
    private string $contractType;
    private string $description;
    private ?int $customerId;
    private ?int $supplierId;
    private string $startDate;
    private string $endDate;
    private float $contractValue;
    private string $currency;
    private string $paymentTerms;
    private string $status;
    private bool $autoRenewal;
    private ?int $renewalPeriodMonths;
    private ?int $terminationNoticeDays;
    private string $specialTerms;
    private ?int $createdBy;
    private ?int $approvedBy;
    private ?string $activatedAt;
    private ?string $completedAt;
    private ?string $terminatedAt;
    private ?string $renewedAt;
    private string $createdAt;
    private string $updatedAt;

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? 0;
        $this->contractReference = $data['contract_reference'] ?? '';
        $this->contractType = $data['contract_type'] ?? 'service';
        $this->description = $data['description'] ?? '';
        $this->customerId = $data['customer_id'] ?? null;
        $this->supplierId = $data['supplier_id'] ?? null;
        $this->startDate = $data['start_date'] ?? '';
        $this->endDate = $data['end_date'] ?? '';
        $this->contractValue = (float)($data['contract_value'] ?? 0.00);
        $this->currency = $data['currency'] ?? 'USD';
        $this->paymentTerms = $data['payment_terms'] ?? '';
        $this->status = $data['status'] ?? 'draft';
        $this->autoRenewal = (bool)($data['auto_renewal'] ?? false);
        $this->renewalPeriodMonths = $data['renewal_period_months'] ?? null;
        $this->terminationNoticeDays = $data['termination_notice_days'] ?? null;
        $this->specialTerms = $data['special_terms'] ?? '';
        $this->createdBy = $data['created_by'] ?? null;
        $this->approvedBy = $data['approved_by'] ?? null;
        $this->activatedAt = $data['activated_at'] ?? null;
        $this->completedAt = $data['completed_at'] ?? null;
        $this->terminatedAt = $data['terminated_at'] ?? null;
        $this->renewedAt = $data['renewed_at'] ?? null;
        $this->createdAt = $data['created_at'] ?? '';
        $this->updatedAt = $data['updated_at'] ?? '';
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getContractReference(): string { return $this->contractReference; }
    public function getContractType(): string { return $this->contractType; }
    public function getDescription(): string { return $this->description; }
    public function getCustomerId(): ?int { return $this->customerId; }
    public function getSupplierId(): ?int { return $this->supplierId; }
    public function getStartDate(): string { return $this->startDate; }
    public function getEndDate(): string { return $this->endDate; }
    public function getContractValue(): float { return $this->contractValue; }
    public function getCurrency(): string { return $this->currency; }
    public function getPaymentTerms(): string { return $this->paymentTerms; }
    public function getStatus(): string { return $this->status; }
    public function getAutoRenewal(): bool { return $this->autoRenewal; }
    public function getRenewalPeriodMonths(): ?int { return $this->renewalPeriodMonths; }
    public function getTerminationNoticeDays(): ?int { return $this->terminationNoticeDays; }
    public function getSpecialTerms(): string { return $this->specialTerms; }
    public function getCreatedBy(): ?int { return $this->createdBy; }
    public function getApprovedBy(): ?int { return $this->approvedBy; }
    public function getActivatedAt(): ?string { return $this->activatedAt; }
    public function getCompletedAt(): ?string { return $this->completedAt; }
    public function getTerminatedAt(): ?string { return $this->terminatedAt; }
    public function getRenewedAt(): ?string { return $this->renewedAt; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }

    // Business logic methods
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isExpired(): bool
    {
        return strtotime($this->endDate) < time();
    }

    public function isExpiringSoon(int $days = 30): bool
    {
        $expiryTime = strtotime($this->endDate);
        $warningTime = strtotime("+{$days} days");
        return $expiryTime <= $warningTime && $expiryTime >= time();
    }

    public function getDurationInDays(): int
    {
        $start = strtotime($this->startDate);
        $end = strtotime($this->endDate);
        return (int)(($end - $start) / (60 * 60 * 24));
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'contract_reference' => $this->contractReference,
            'contract_type' => $this->contractType,
            'description' => $this->description,
            'customer_id' => $this->customerId,
            'supplier_id' => $this->supplierId,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'contract_value' => $this->contractValue,
            'currency' => $this->currency,
            'payment_terms' => $this->paymentTerms,
            'status' => $this->status,
            'auto_renewal' => $this->autoRenewal,
            'renewal_period_months' => $this->renewalPeriodMonths,
            'termination_notice_days' => $this->terminationNoticeDays,
            'special_terms' => $this->specialTerms,
            'created_by' => $this->createdBy,
            'approved_by' => $this->approvedBy,
            'activated_at' => $this->activatedAt,
            'completed_at' => $this->completedAt,
            'terminated_at' => $this->terminatedAt,
            'renewed_at' => $this->renewedAt,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt
        ];
    }
}

/**
 * Contract Milestone Entity
 *
 * Represents a milestone within a contract.
 */
class ContractMilestone
{
    private int $id;
    private int $contractId;
    private string $milestoneName;
    private string $description;
    private string $dueDate;
    private float $milestoneValue;
    private string $status;
    private ?string $completedDate;
    private string $completionNotes;
    private string $createdAt;
    private string $updatedAt;

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? 0;
        $this->contractId = $data['contract_id'] ?? 0;
        $this->milestoneName = $data['milestone_name'] ?? '';
        $this->description = $data['description'] ?? '';
        $this->dueDate = $data['due_date'] ?? '';
        $this->milestoneValue = (float)($data['milestone_value'] ?? 0.00);
        $this->status = $data['status'] ?? 'pending';
        $this->completedDate = $data['completed_date'] ?? null;
        $this->completionNotes = $data['completion_notes'] ?? '';
        $this->createdAt = $data['created_at'] ?? '';
        $this->updatedAt = $data['updated_at'] ?? '';
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getContractId(): int { return $this->contractId; }
    public function getMilestoneName(): string { return $this->milestoneName; }
    public function getDescription(): string { return $this->description; }
    public function getDueDate(): string { return $this->dueDate; }
    public function getMilestoneValue(): float { return $this->milestoneValue; }
    public function getStatus(): string { return $this->status; }
    public function getCompletedDate(): ?string { return $this->completedDate; }
    public function getCompletionNotes(): string { return $this->completionNotes; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }

    // Business logic methods
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isOverdue(): bool
    {
        return !$this->isCompleted() && strtotime($this->dueDate) < time();
    }

    public function isDueSoon(int $days = 7): bool
    {
        if ($this->isCompleted()) {
            return false;
        }

        $dueTime = strtotime($this->dueDate);
        $warningTime = strtotime("+{$days} days");
        return $dueTime <= $warningTime && $dueTime >= time();
    }

    public function getDaysUntilDue(): int
    {
        if ($this->isCompleted()) {
            return 0;
        }

        $dueTime = strtotime($this->dueDate);
        $now = time();
        return (int)(($dueTime - $now) / (60 * 60 * 24));
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'contract_id' => $this->contractId,
            'milestone_name' => $this->milestoneName,
            'description' => $this->description,
            'due_date' => $this->dueDate,
            'milestone_value' => $this->milestoneValue,
            'status' => $this->status,
            'completed_date' => $this->completedDate,
            'completion_notes' => $this->completionNotes,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt
        ];
    }
}

/**
 * Contract Document Entity
 *
 * Represents a document attached to a contract.
 */
class ContractDocument
{
    private int $id;
    private int $contractId;
    private string $documentName;
    private string $documentType;
    private string $filePath;
    private ?int $fileSize;
    private ?string $mimeType;
    private ?int $uploadedBy;
    private int $version;
    private bool $isLatest;
    private string $createdAt;

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? 0;
        $this->contractId = $data['contract_id'] ?? 0;
        $this->documentName = $data['document_name'] ?? '';
        $this->documentType = $data['document_type'] ?? 'attachment';
        $this->filePath = $data['file_path'] ?? '';
        $this->fileSize = $data['file_size'] ?? null;
        $this->mimeType = $data['mime_type'] ?? null;
        $this->uploadedBy = $data['uploaded_by'] ?? null;
        $this->version = (int)($data['version'] ?? 1);
        $this->isLatest = (bool)($data['is_latest'] ?? true);
        $this->createdAt = $data['created_at'] ?? '';
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getContractId(): int { return $this->contractId; }
    public function getDocumentName(): string { return $this->documentName; }
    public function getDocumentType(): string { return $this->documentType; }
    public function getFilePath(): string { return $this->filePath; }
    public function getFileSize(): ?int { return $this->fileSize; }
    public function getMimeType(): ?string { return $this->mimeType; }
    public function getUploadedBy(): ?int { return $this->uploadedBy; }
    public function getVersion(): int { return $this->version; }
    public function isLatest(): bool { return $this->isLatest; }
    public function getCreatedAt(): string { return $this->createdAt; }

    // Business logic methods
    public function getFileExtension(): string
    {
        return strtolower(pathinfo($this->filePath, PATHINFO_EXTENSION));
    }

    public function isImage(): bool
    {
        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
        return in_array($this->getFileExtension(), $imageExtensions);
    }

    public function isPdf(): bool
    {
        return $this->getFileExtension() === 'pdf';
    }

    public function getFormattedFileSize(): string
    {
        if ($this->fileSize === null) {
            return 'Unknown';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = $this->fileSize;
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'contract_id' => $this->contractId,
            'document_name' => $this->documentName,
            'document_type' => $this->documentType,
            'file_path' => $this->filePath,
            'file_size' => $this->fileSize,
            'mime_type' => $this->mimeType,
            'uploaded_by' => $this->uploadedBy,
            'version' => $this->version,
            'is_latest' => $this->isLatest,
            'created_at' => $this->createdAt
        ];
    }
}