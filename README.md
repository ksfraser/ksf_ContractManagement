# ContractManagement Module

## Overview

The ContractManagement module provides comprehensive contract lifecycle management capabilities for FrontAccounting. It enables organizations to manage service contracts, supply agreements, and other contractual relationships with full tracking of milestones, documents, renewals, and financial performance.

## Features

### Core Functionality
- **Contract Creation & Management**: Create and manage contracts with full lifecycle tracking
- **Milestone Tracking**: Define and track contract milestones with due dates and completion status
- **Document Management**: Attach and version contract documents (contracts, amendments, etc.)
- **Status Management**: Track contract status through draft, active, suspended, terminated, and completed states
- **Renewal Management**: Handle contract renewals with automatic renewal options
- **Financial Tracking**: Monitor contract value, revenue recognition, and milestone payments

### Advanced Features
- **Customer Integration**: Link contracts to customers and suppliers
- **Reporting & Analytics**: Generate contract reports, value analysis, and expiring contract alerts
- **Event-Driven Architecture**: PSR-14 compatible events for integration with other modules
- **Audit Trail**: Complete logging of all contract changes and activities
- **Permission System**: Role-based access control for contract operations

## Architecture

### Service-Oriented Design
The module follows SOLID principles with dependency injection and event-driven architecture:

- **ContractManagementService**: Main service class handling all business logic
- **Entities**: Contract, ContractMilestone, ContractDocument with rich domain logic
- **Events**: PSR-14 compatible events for module integration
- **Exceptions**: Custom exception hierarchy for error handling

### Database Schema

#### contracts table
```sql
CREATE TABLE contracts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    contract_reference VARCHAR(50) UNIQUE NOT NULL,
    contract_type ENUM('service', 'supply', 'maintenance', 'other') DEFAULT 'service',
    description TEXT,
    customer_id INT,
    supplier_id INT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    contract_value DECIMAL(15,2) DEFAULT 0.00,
    currency VARCHAR(3) DEFAULT 'USD',
    payment_terms TEXT,
    status ENUM('draft', 'pending_approval', 'active', 'suspended', 'terminated', 'completed') DEFAULT 'draft',
    auto_renewal BOOLEAN DEFAULT FALSE,
    renewal_period_months INT,
    termination_notice_days INT,
    special_terms TEXT,
    created_by INT,
    approved_by INT,
    activated_at DATETIME,
    completed_at DATETIME,
    terminated_at DATETIME,
    renewed_at DATETIME,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX idx_customer (customer_id),
    INDEX idx_supplier (supplier_id),
    INDEX idx_status (status),
    INDEX idx_dates (start_date, end_date)
);
```

#### contract_milestones table
```sql
CREATE TABLE contract_milestones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    contract_id INT NOT NULL,
    milestone_name VARCHAR(255) NOT NULL,
    description TEXT,
    due_date DATE NOT NULL,
    milestone_value DECIMAL(15,2) DEFAULT 0.00,
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
    completed_date DATE,
    completion_notes TEXT,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    FOREIGN KEY (contract_id) REFERENCES contracts(id) ON DELETE CASCADE,
    INDEX idx_contract (contract_id),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date)
);
```

#### contract_documents table
```sql
CREATE TABLE contract_documents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    contract_id INT NOT NULL,
    document_name VARCHAR(255) NOT NULL,
    document_type ENUM('contract', 'amendment', 'attachment', 'invoice', 'other') DEFAULT 'attachment',
    file_path VARCHAR(500) NOT NULL,
    file_size INT,
    mime_type VARCHAR(100),
    uploaded_by INT,
    version INT DEFAULT 1,
    is_latest BOOLEAN DEFAULT TRUE,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (contract_id) REFERENCES contracts(id) ON DELETE CASCADE,
    INDEX idx_contract (contract_id),
    INDEX idx_type (document_type),
    INDEX idx_latest (contract_id, document_name, is_latest)
);
```

## API Usage

### Basic Contract Operations

#### Create a Contract
```php
use FA\Modules\ContractManagement\ContractManagementService;

$contractData = [
    'contract_reference' => 'CONT-2024-001',
    'contract_type' => 'service',
    'description' => 'Annual maintenance contract',
    'customer_id' => 123,
    'start_date' => '2024-01-01',
    'end_date' => '2024-12-31',
    'contract_value' => 50000.00,
    'currency' => 'USD',
    'payment_terms' => 'Net 30 days',
    'auto_renewal' => true,
    'renewal_period_months' => 12,
    'termination_notice_days' => 90,
    'created_by' => 1
];

$contract = $service->createContract($contractData);
```

#### Update Contract Status
```php
$contract = $service->updateContractStatus($contractId, 'active');
```

#### Add Contract Milestone
```php
$milestoneData = [
    'contract_id' => $contractId,
    'milestone_name' => 'Initial Setup',
    'description' => 'Complete system setup and configuration',
    'due_date' => '2024-02-15',
    'milestone_value' => 10000.00
];

$milestone = $service->createContractMilestone($milestoneData);
```

#### Complete Milestone
```php
$milestone = $service->completeContractMilestone($milestoneId, [
    'completed_date' => '2024-02-10',
    'completion_notes' => 'Setup completed successfully ahead of schedule'
]);
```

#### Attach Document
```php
$documentData = [
    'contract_id' => $contractId,
    'document_name' => 'signed_contract.pdf',
    'document_type' => 'contract',
    'file_path' => '/uploads/contracts/signed_contract.pdf',
    'file_size' => 245760,
    'mime_type' => 'application/pdf',
    'uploaded_by' => 1
];

$document = $service->attachContractDocument($documentData);
```

### Reporting & Analytics

#### Get Contract Report
```php
$report = $service->getContractReport($contractId);
// Returns comprehensive report with milestones, documents, and progress
```

#### Get Expiring Contracts
```php
$expiringContracts = $service->getExpiringContracts(30); // Next 30 days
```

#### Get Contract Value Analysis
```php
$valueAnalysis = $service->getContractValueAnalysis();
// Returns total value, monthly recurring revenue, annual recurring revenue
```

## Events

The module fires PSR-14 compatible events for integration:

- `ContractCreatedEvent`: When a new contract is created
- `ContractUpdatedEvent`: When contract data is updated
- `ContractStatusChangedEvent`: When contract status changes
- `ContractRenewedEvent`: When a contract is renewed
- `ContractMilestoneCreatedEvent`: When a milestone is created
- `ContractMilestoneCompletedEvent`: When a milestone is completed
- `ContractDocumentAttachedEvent`: When a document is attached

### Event Listener Example
```php
use FA\Modules\ContractManagement\Events\ContractStatusChangedEvent;

class ContractStatusListener
{
    public function __invoke(ContractStatusChangedEvent $event): void
    {
        $contract = $event->getContract();

        if ($event->isActivation()) {
            // Handle contract activation
            $this->notifyAccounting($contract);
        }

        if ($event->isTermination()) {
            // Handle contract termination
            $this->cleanupResources($contract);
        }
    }
}
```

## Exception Handling

The module provides specific exception types:

- `ContractNotFoundException`: Contract not found
- `ContractValidationException`: Validation errors with field-specific messages
- `ContractStatusTransitionException`: Invalid status transitions
- `ContractPermissionException`: Permission denied
- `ContractBusinessRuleException`: Business rule violations

### Exception Handling Example
```php
use FA\Modules\ContractManagement\ContractValidationException;

try {
    $contract = $service->createContract($data);
} catch (ContractValidationException $e) {
    foreach ($e->getValidationErrors() as $field => $message) {
        echo "Validation error for {$field}: {$message}\n";
    }
} catch (ContractException $e) {
    echo "Contract error: " . $e->getMessage();
}
```

## Integration Points

### With CRM Module
- Link contracts to customer records
- Track contract-related customer communications
- Generate customer contract history reports

### With Inventory Module
- Track supply contracts for inventory items
- Monitor supplier performance against contract terms
- Automated reorder based on contract minimums

### With Financial Modules
- Revenue recognition based on contract milestones
- Invoice generation from contract terms
- Payment tracking against contract value

### With Project Management
- Link contracts to project deliverables
- Track project progress against contract milestones
- Resource allocation based on contract requirements

## Configuration

### Module Registration
Add to your module configuration:

```php
'ContractManagement' => [
    'class' => \FA\Modules\ContractManagement\ContractManagementService::class,
    'dependencies' => [
        'dbal' => \FA\Interfaces\DBALInterface::class,
        'eventDispatcher' => \Psr\EventDispatcher\EventDispatcherInterface::class,
        'logger' => \Psr\Log\LoggerInterface::class
    ]
]
```

### Permission Setup
Required permissions:
- `contract_create`: Create new contracts
- `contract_read`: View contracts
- `contract_update`: Modify contracts
- `contract_delete`: Delete contracts
- `contract_approve`: Approve contracts
- `milestone_manage`: Manage milestones
- `document_attach`: Attach documents

## Testing

The module includes comprehensive unit tests covering:
- Contract CRUD operations
- Status transitions and validation
- Milestone management
- Document handling
- Reporting functionality
- Exception scenarios

Run tests with:
```bash
phpunit modules/ContractManagement/tests/
```

## Performance Considerations

- Database indexes on frequently queried fields (customer_id, status, dates)
- Efficient queries with proper JOIN operations
- Event-driven architecture minimizes tight coupling
- Caching strategies for frequently accessed contract data
- Background processing for bulk operations and reports

## Security

- Role-based access control for all operations
- Input validation and sanitization
- File upload security for document attachments
- Audit logging for all contract changes
- Data encryption for sensitive contract information

## Future Enhancements

- Advanced workflow engine for contract approvals
- Integration with electronic signature services
- AI-powered contract analysis and risk assessment
- Multi-currency support with automatic conversion
- Advanced reporting with dashboards and KPIs
- Mobile app for contract management on-the-go