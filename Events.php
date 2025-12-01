<?php
/**
 * FrontAccounting ContractManagement Module Events
 *
 * Event classes for Contract Management functionality.
 *
 * @package FA\Modules\ContractManagement
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\ContractManagement\Events;

use FA\Modules\ContractManagement\Entities\Contract;
use FA\Modules\ContractManagement\Entities\ContractMilestone;
use FA\Modules\ContractManagement\Entities\ContractDocument;

/**
 * Base Contract Event
 *
 * Base class for all contract-related events.
 */
abstract class ContractEvent
{
    protected Contract $contract;

    public function __construct(Contract $contract)
    {
        $this->contract = $contract;
    }

    public function getContract(): Contract
    {
        return $this->contract;
    }
}

/**
 * Contract Created Event
 *
 * Fired when a new contract is created.
 */
class ContractCreatedEvent extends ContractEvent
{
    // Additional data can be added here if needed
}

/**
 * Contract Updated Event
 *
 * Fired when a contract is updated.
 */
class ContractUpdatedEvent extends ContractEvent
{
    private array $oldData;
    private array $newData;

    public function __construct(Contract $contract, array $oldData, array $newData)
    {
        parent::__construct($contract);
        $this->oldData = $oldData;
        $this->newData = $newData;
    }

    public function getOldData(): array
    {
        return $this->oldData;
    }

    public function getNewData(): array
    {
        return $this->newData;
    }

    public function getChangedFields(): array
    {
        return array_keys(array_diff_assoc($this->newData, $this->oldData));
    }
}

/**
 * Contract Status Changed Event
 *
 * Fired when a contract status changes.
 */
class ContractStatusChangedEvent extends ContractEvent
{
    private string $oldStatus;
    private string $newStatus;

    public function __construct(Contract $contract, string $oldStatus, string $newStatus)
    {
        parent::__construct($contract);
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
    }

    public function getOldStatus(): string
    {
        return $this->oldStatus;
    }

    public function getNewStatus(): string
    {
        return $this->newStatus;
    }

    public function isActivation(): bool
    {
        return $this->oldStatus !== 'active' && $this->newStatus === 'active';
    }

    public function isTermination(): bool
    {
        return $this->newStatus === 'terminated';
    }

    public function isCompletion(): bool
    {
        return $this->newStatus === 'completed';
    }
}

/**
 * Contract Renewed Event
 *
 * Fired when a contract is renewed.
 */
class ContractRenewedEvent extends ContractEvent
{
    private array $renewalData;

    public function __construct(Contract $contract, array $renewalData)
    {
        parent::__construct($contract);
        $this->renewalData = $renewalData;
    }

    public function getRenewalData(): array
    {
        return $this->renewalData;
    }

    public function getNewEndDate(): string
    {
        return $this->renewalData['new_end_date'];
    }

    public function getRenewalValue(): ?float
    {
        return $this->renewalData['renewal_value'] ?? null;
    }
}

/**
 * Base Contract Milestone Event
 *
 * Base class for all contract milestone-related events.
 */
abstract class ContractMilestoneEvent
{
    protected ContractMilestone $milestone;

    public function __construct(ContractMilestone $milestone)
    {
        $this->milestone = $milestone;
    }

    public function getMilestone(): ContractMilestone
    {
        return $this->milestone;
    }

    public function getContractId(): int
    {
        return $this->milestone->getContractId();
    }
}

/**
 * Contract Milestone Created Event
 *
 * Fired when a new contract milestone is created.
 */
class ContractMilestoneCreatedEvent extends ContractMilestoneEvent
{
    // Additional data can be added here if needed
}

/**
 * Contract Milestone Completed Event
 *
 * Fired when a contract milestone is completed.
 */
class ContractMilestoneCompletedEvent extends ContractMilestoneEvent
{
    // Additional data can be added here if needed
}

/**
 * Base Contract Document Event
 *
 * Base class for all contract document-related events.
 */
abstract class ContractDocumentEvent
{
    protected ContractDocument $document;

    public function __construct(ContractDocument $document)
    {
        $this->document = $document;
    }

    public function getDocument(): ContractDocument
    {
        return $this->document;
    }

    public function getContractId(): int
    {
        return $this->document->getContractId();
    }
}

/**
 * Contract Document Attached Event
 *
 * Fired when a document is attached to a contract.
 */
class ContractDocumentAttachedEvent extends ContractDocumentEvent
{
    // Additional data can be added here if needed
}