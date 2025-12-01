<?php
/**
 * FrontAccounting ContractManagement Module Exceptions
 *
 * Custom exception classes for Contract Management functionality.
 *
 * @package FA\Modules\ContractManagement
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\ContractManagement;

/**
 * Base Contract Exception
 *
 * Base exception class for all contract-related errors.
 */
class ContractException extends \Exception
{
    protected int $contractId;

    public function __construct(
        string $message = "",
        int $contractId = 0,
        int $code = 0,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->contractId = $contractId;
    }

    public function getContractId(): int
    {
        return $this->contractId;
    }
}

/**
 * Contract Not Found Exception
 *
 * Thrown when a contract cannot be found.
 */
class ContractNotFoundException extends ContractException
{
    public function __construct(int $contractId, int $code = 0, \Throwable $previous = null)
    {
        parent::__construct("Contract with ID {$contractId} not found", $contractId, $code, $previous);
    }
}

/**
 * Contract Validation Exception
 *
 * Thrown when contract data validation fails.
 */
class ContractValidationException extends ContractException
{
    protected array $validationErrors;

    public function __construct(
        string $message = "",
        int $contractId = 0,
        array $validationErrors = [],
        int $code = 0,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $contractId, $code, $previous);
        $this->validationErrors = $validationErrors;
    }

    public function getValidationErrors(): array
    {
        return $this->validationErrors;
    }

    public function hasValidationErrors(): bool
    {
        return !empty($this->validationErrors);
    }

    public function getValidationError(string $field): ?string
    {
        return $this->validationErrors[$field] ?? null;
    }
}

/**
 * Contract Status Transition Exception
 *
 * Thrown when an invalid contract status transition is attempted.
 */
class ContractStatusTransitionException extends ContractException
{
    protected string $currentStatus;
    protected string $newStatus;

    public function __construct(
        int $contractId,
        string $currentStatus,
        string $newStatus,
        int $code = 0,
        \Throwable $previous = null
    ) {
        $message = "Invalid status transition from '{$currentStatus}' to '{$newStatus}' for contract {$contractId}";
        parent::__construct($message, $contractId, $code, $previous);
        $this->currentStatus = $currentStatus;
        $this->newStatus = $newStatus;
    }

    public function getCurrentStatus(): string
    {
        return $this->currentStatus;
    }

    public function getNewStatus(): string
    {
        return $this->newStatus;
    }
}

/**
 * Contract Milestone Exception
 *
 * Base exception class for contract milestone-related errors.
 */
class ContractMilestoneException extends ContractException
{
    protected int $milestoneId;

    public function __construct(
        string $message = "",
        int $contractId = 0,
        int $milestoneId = 0,
        int $code = 0,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $contractId, $code, $previous);
        $this->milestoneId = $milestoneId;
    }

    public function getMilestoneId(): int
    {
        return $this->milestoneId;
    }
}

/**
 * Contract Milestone Not Found Exception
 *
 * Thrown when a contract milestone cannot be found.
 */
class ContractMilestoneNotFoundException extends ContractMilestoneException
{
    public function __construct(int $milestoneId, int $code = 0, \Throwable $previous = null)
    {
        parent::__construct("Contract milestone with ID {$milestoneId} not found", 0, $milestoneId, $code, $previous);
    }
}

/**
 * Contract Document Exception
 *
 * Base exception class for contract document-related errors.
 */
class ContractDocumentException extends ContractException
{
    protected int $documentId;

    public function __construct(
        string $message = "",
        int $contractId = 0,
        int $documentId = 0,
        int $code = 0,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $contractId, $code, $previous);
        $this->documentId = $documentId;
    }

    public function getDocumentId(): int
    {
        return $this->documentId;
    }
}

/**
 * Contract Document Not Found Exception
 *
 * Thrown when a contract document cannot be found.
 */
class ContractDocumentNotFoundException extends ContractDocumentException
{
    public function __construct(int $documentId, int $code = 0, \Throwable $previous = null)
    {
        parent::__construct("Contract document with ID {$documentId} not found", 0, $documentId, $code, $previous);
    }
}

/**
 * Contract File Upload Exception
 *
 * Thrown when file upload for contract documents fails.
 */
class ContractFileUploadException extends ContractDocumentException
{
    protected string $fileName;

    public function __construct(
        string $message,
        string $fileName,
        int $contractId = 0,
        int $documentId = 0,
        int $code = 0,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $contractId, $documentId, $code, $previous);
        $this->fileName = $fileName;
    }

    public function getFileName(): string
    {
        return $this->fileName;
    }
}

/**
 * Contract Permission Exception
 *
 * Thrown when a user doesn't have permission to perform an action on a contract.
 */
class ContractPermissionException extends ContractException
{
    protected int $userId;
    protected string $requiredPermission;

    public function __construct(
        string $message,
        int $contractId,
        int $userId,
        string $requiredPermission,
        int $code = 0,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $contractId, $code, $previous);
        $this->userId = $userId;
        $this->requiredPermission = $requiredPermission;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getRequiredPermission(): string
    {
        return $this->requiredPermission;
    }
}

/**
 * Contract Business Rule Exception
 *
 * Thrown when a business rule violation occurs.
 */
class ContractBusinessRuleException extends ContractException
{
    protected string $ruleName;

    public function __construct(
        string $message,
        int $contractId = 0,
        string $ruleName = '',
        int $code = 0,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $contractId, $code, $previous);
        $this->ruleName = $ruleName;
    }

    public function getRuleName(): string
    {
        return $this->ruleName;
    }
}