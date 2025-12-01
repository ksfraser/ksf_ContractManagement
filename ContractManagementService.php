<?php
/**
 * FrontAccounting ContractManagement Module Service
 *
 * Main service class for Contract Management functionality.
 *
 * @package FA\Modules\ContractManagement
 * @version 1.0.0
 * @author FrontAccounting Team
 * @license GPL-3.0
 */

namespace FA\Modules\ContractManagement;

use FA\Database\DBALInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use FA\Modules\ContractManagement\Entities\Contract;
use FA\Modules\ContractManagement\Entities\ContractMilestone;
use FA\Modules\ContractManagement\Entities\ContractDocument;
use FA\Modules\ContractManagement\Events\ContractCreatedEvent;
use FA\Modules\ContractManagement\Events\ContractUpdatedEvent;
use FA\Modules\ContractManagement\Events\ContractStatusChangedEvent;
use FA\Modules\ContractManagement\Events\ContractRenewedEvent;
use FA\Modules\ContractManagement\Events\ContractMilestoneCreatedEvent;
use FA\Modules\ContractManagement\Events\ContractMilestoneCompletedEvent;
use FA\Modules\ContractManagement\Events\ContractDocumentAttachedEvent;

/**
 * Contract Management Service
 *
 * Handles contract lifecycle management, milestones, documents, and reporting.
 */
class ContractManagementService
{
    private DBALInterface $dbal;
    private EventDispatcherInterface $eventDispatcher;
    private LoggerInterface $logger;

    public function __construct(
        DBALInterface $dbal,
        EventDispatcherInterface $eventDispatcher,
        LoggerInterface $logger
    ) {
        $this->dbal = $dbal;
        $this->eventDispatcher = $eventDispatcher;
        $this->logger = $logger;
    }

    /**
     * Create a new contract
     *
     * @param array $data Contract data
     * @return Contract
     * @throws ContractValidationException
     */
    public function createContract(array $data): Contract
    {
        $this->validateContractData($data);

        $contractData = [
            'contract_reference' => $data['contract_reference'],
            'contract_type' => $data['contract_type'] ?? 'service',
            'description' => $data['description'] ?? '',
            'customer_id' => $data['customer_id'] ?? null,
            'supplier_id' => $data['supplier_id'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'contract_value' => $data['contract_value'] ?? 0.00,
            'currency' => $data['currency'] ?? 'USD',
            'payment_terms' => $data['payment_terms'] ?? '',
            'status' => $data['status'] ?? 'draft',
            'auto_renewal' => $data['auto_renewal'] ?? false,
            'renewal_period_months' => $data['renewal_period_months'] ?? null,
            'termination_notice_days' => $data['termination_notice_days'] ?? null,
            'special_terms' => $data['special_terms'] ?? '',
            'created_by' => $data['created_by'] ?? null,
            'approved_by' => $data['approved_by'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $contractId = $this->dbal->insert('contracts', $contractData);

        $contract = new Contract(array_merge($contractData, ['id' => $contractId]));

        $this->logger->info('Contract created', [
            'contract_id' => $contractId,
            'reference' => $contract->getContractReference(),
            'value' => $contract->getContractValue()
        ]);

        $this->eventDispatcher->dispatch(new ContractCreatedEvent($contract));

        return $contract;
    }

    /**
     * Get contract by ID
     *
     * @param int $contractId
     * @return Contract
     * @throws ContractNotFoundException
     */
    public function getContract(int $contractId): Contract
    {
        $sql = "SELECT * FROM contracts WHERE id = ?";
        $data = $this->dbal->fetchOne($sql, [$contractId]);

        if (!$data) {
            throw new ContractNotFoundException($contractId);
        }

        return new Contract($data);
    }

    /**
     * Update contract
     *
     * @param int $contractId
     * @param array $data
     * @return Contract
     */
    public function updateContract(int $contractId, array $data): Contract
    {
        $contract = $this->getContract($contractId);
        $oldData = $contract->toArray();

        $updateData = [];
        $allowedFields = [
            'description', 'contract_value', 'payment_terms', 'special_terms',
            'termination_notice_days', 'approved_by'
        ];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (!empty($updateData)) {
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            $this->dbal->update('contracts', $updateData, ['id' => $contractId]);

            // Refresh contract data
            $contract = $this->getContract($contractId);

            $this->eventDispatcher->dispatch(new ContractUpdatedEvent($contract, $oldData, $contract->toArray()));
        }

        return $contract;
    }

    /**
     * Update contract status
     *
     * @param int $contractId
     * @param string $newStatus
     * @return Contract
     */
    public function updateContractStatus(int $contractId, string $newStatus): Contract
    {
        $contract = $this->getContract($contractId);
        $oldStatus = $contract->getStatus();

        if ($oldStatus === $newStatus) {
            return $contract;
        }

        $this->validateStatusTransition($oldStatus, $newStatus);

        $updateData = [
            'status' => $newStatus,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        // Set status-specific dates
        if ($newStatus === 'active' && $contract->getStatus() !== 'active') {
            $updateData['activated_at'] = date('Y-m-d H:i:s');
        } elseif ($newStatus === 'completed') {
            $updateData['completed_at'] = date('Y-m-d H:i:s');
        } elseif ($newStatus === 'terminated') {
            $updateData['terminated_at'] = date('Y-m-d H:i:s');
        }

        $this->dbal->update('contracts', $updateData, ['id' => $contractId]);

        $contract = $this->getContract($contractId);

        $this->logger->info('Contract status updated', [
            'contract_id' => $contractId,
            'old_status' => $oldStatus,
            'new_status' => $newStatus
        ]);

        $this->eventDispatcher->dispatch(new ContractStatusChangedEvent($contract, $oldStatus, $newStatus));

        return $contract;
    }

    /**
     * Renew contract
     *
     * @param int $contractId
     * @param array $renewalData
     * @return Contract
     */
    public function renewContract(int $contractId, array $renewalData): Contract
    {
        $contract = $this->getContract($contractId);

        $updateData = [
            'end_date' => $renewalData['new_end_date'],
            'contract_value' => $renewalData['renewal_value'] ?? $contract->getContractValue(),
            'special_terms' => $renewalData['renewal_terms'] ?? $contract->getSpecialTerms(),
            'renewed_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $this->dbal->update('contracts', $updateData, ['id' => $contractId]);

        $contract = $this->getContract($contractId);

        $this->logger->info('Contract renewed', [
            'contract_id' => $contractId,
            'new_end_date' => $renewalData['new_end_date'],
            'new_value' => $renewalData['renewal_value']
        ]);

        $this->eventDispatcher->dispatch(new ContractRenewedEvent($contract, $renewalData));

        return $contract;
    }

    /**
     * Create contract milestone
     *
     * @param array $data Milestone data
     * @return ContractMilestone
     */
    public function createContractMilestone(array $data): ContractMilestone
    {
        $this->validateMilestoneData($data);

        $milestoneData = [
            'contract_id' => $data['contract_id'],
            'milestone_name' => $data['milestone_name'],
            'description' => $data['description'] ?? '',
            'due_date' => $data['due_date'],
            'milestone_value' => $data['milestone_value'] ?? 0.00,
            'status' => $data['status'] ?? 'pending',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $milestoneId = $this->dbal->insert('contract_milestones', $milestoneData);

        $milestone = new ContractMilestone(array_merge($milestoneData, ['id' => $milestoneId]));

        $this->logger->info('Contract milestone created', [
            'milestone_id' => $milestoneId,
            'contract_id' => $data['contract_id'],
            'name' => $milestone->getMilestoneName()
        ]);

        $this->eventDispatcher->dispatch(new ContractMilestoneCreatedEvent($milestone));

        return $milestone;
    }

    /**
     * Complete contract milestone
     *
     * @param int $milestoneId
     * @param array $completionData
     * @return ContractMilestone
     */
    public function completeContractMilestone(int $milestoneId, array $completionData = []): ContractMilestone
    {
        $sql = "SELECT * FROM contract_milestones WHERE id = ?";
        $data = $this->dbal->fetchOne($sql, [$milestoneId]);

        if (!$data) {
            throw new ContractMilestoneNotFoundException($milestoneId);
        }

        $milestone = new ContractMilestone($data);

        if ($milestone->getStatus() === 'completed') {
            return $milestone;
        }

        $updateData = [
            'status' => 'completed',
            'completed_date' => $completionData['completed_date'] ?? date('Y-m-d'),
            'completion_notes' => $completionData['completion_notes'] ?? '',
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $this->dbal->update('contract_milestones', $updateData, ['id' => $milestoneId]);

        // Refresh milestone data
        $sql = "SELECT * FROM contract_milestones WHERE id = ?";
        $data = $this->dbal->fetchOne($sql, [$milestoneId]);
        $milestone = new ContractMilestone($data);

        $this->logger->info('Contract milestone completed', [
            'milestone_id' => $milestoneId,
            'contract_id' => $milestone->getContractId()
        ]);

        $this->eventDispatcher->dispatch(new ContractMilestoneCompletedEvent($milestone));

        return $milestone;
    }

    /**
     * Attach document to contract
     *
     * @param array $data Document data
     * @return ContractDocument
     */
    public function attachContractDocument(array $data): ContractDocument
    {
        $this->validateDocumentData($data);

        $documentData = [
            'contract_id' => $data['contract_id'],
            'document_name' => $data['document_name'],
            'document_type' => $data['document_type'] ?? 'attachment',
            'file_path' => $data['file_path'],
            'file_size' => $data['file_size'] ?? null,
            'mime_type' => $data['mime_type'] ?? null,
            'uploaded_by' => $data['uploaded_by'] ?? null,
            'version' => $data['version'] ?? 1,
            'is_latest' => true,
            'created_at' => date('Y-m-d H:i:s')
        ];

        // Mark previous versions as not latest
        if ($documentData['version'] > 1) {
            $this->dbal->update(
                'contract_documents',
                ['is_latest' => false],
                [
                    'contract_id' => $data['contract_id'],
                    'document_name' => $data['document_name']
                ]
            );
        }

        $documentId = $this->dbal->insert('contract_documents', $documentData);

        $document = new ContractDocument(array_merge($documentData, ['id' => $documentId]));

        $this->logger->info('Contract document attached', [
            'document_id' => $documentId,
            'contract_id' => $data['contract_id'],
            'filename' => $document->getDocumentName()
        ]);

        $this->eventDispatcher->dispatch(new ContractDocumentAttachedEvent($document));

        return $document;
    }

    /**
     * Get contract report
     *
     * @param int $contractId
     * @return array Report data
     */
    public function getContractReport(int $contractId): array
    {
        $contract = $this->getContract($contractId);

        // Get milestones
        $milestones = $this->getContractMilestones($contractId);

        // Get documents
        $documents = $this->getContractDocuments($contractId);

        // Get revenue recognition data
        $revenueRecognition = $this->getRevenueRecognition($contractId);

        // Calculate summary
        $summary = [
            'total_milestones' => count($milestones),
            'completed_milestones' => count(array_filter($milestones, fn($m) => $m->getStatus() === 'completed')),
            'total_milestone_value' => array_sum(array_map(fn($m) => $m->getMilestoneValue(), $milestones)),
            'completed_milestone_value' => array_sum(array_map(
                fn($m) => $m->getStatus() === 'completed' ? $m->getMilestoneValue() : 0,
                $milestones
            )),
            'total_documents' => count($documents),
            'contract_progress' => $this->calculateContractProgress($contract, $milestones)
        ];

        return [
            'contract' => $contract->toArray(),
            'milestones' => array_map(fn($m) => $m->toArray(), $milestones),
            'documents' => array_map(fn($d) => $d->toArray(), $documents),
            'revenue_recognition' => $revenueRecognition,
            'summary' => $summary
        ];
    }

    /**
     * Get expiring contracts
     *
     * @param int $daysAhead
     * @return array Expiring contracts
     */
    public function getExpiringContracts(int $daysAhead = 30): array
    {
        $sql = "SELECT
                    c.*,
                    DATEDIFF(c.end_date, CURDATE()) as days_until_expiry,
                    cust.name as customer_name
                FROM contracts c
                LEFT JOIN debtors_master cust ON c.customer_id = cust.debtor_no
                WHERE c.status = 'active'
                    AND c.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
                ORDER BY c.end_date ASC";

        return $this->dbal->fetchAll($sql, [$daysAhead]);
    }

    /**
     * Get contract value analysis
     *
     * @return array Analysis data
     */
    public function getContractValueAnalysis(): array
    {
        // Total contract value
        $sql = "SELECT SUM(contract_value) as total_value FROM contracts WHERE status = 'active'";
        $totalValue = $this->dbal->fetchOne($sql)['total_value'] ?? 0;

        // Monthly recurring revenue (assuming monthly billing)
        $sql = "SELECT
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    SUM(contract_value / 12) as monthly_revenue
                FROM contracts
                WHERE status = 'active'
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month DESC
                LIMIT 12";

        $monthlyRevenue = $this->dbal->fetchAll($sql);

        $currentMonthRevenue = !empty($monthlyRevenue) ? $monthlyRevenue[0]['monthly_revenue'] : 0;
        $annualRecurringRevenue = $currentMonthRevenue * 12;

        return [
            'total_contract_value' => (float)$totalValue,
            'monthly_recurring_revenue' => (float)$currentMonthRevenue,
            'annual_recurring_revenue' => (float)$annualRecurringRevenue,
            'monthly_breakdown' => $monthlyRevenue
        ];
    }

    /**
     * Get contracts by customer
     *
     * @param string $customerId
     * @return Contract[]
     */
    public function getContractsByCustomer(string $customerId): array
    {
        $sql = "SELECT * FROM contracts WHERE customer_id = ? ORDER BY created_at DESC";
        $contractsData = $this->dbal->fetchAll($sql, [$customerId]);

        $contracts = [];
        foreach ($contractsData as $data) {
            $contracts[] = new Contract($data);
        }

        return $contracts;
    }

    // Private helper methods

    private function validateContractData(array $data): void
    {
        $errors = [];

        if (empty($data['contract_reference'])) {
            $errors['contract_reference'] = 'Contract reference is required';
        }

        if (empty($data['start_date']) || !strtotime($data['start_date'])) {
            $errors['start_date'] = 'Valid start date is required';
        }

        if (empty($data['end_date']) || !strtotime($data['end_date'])) {
            $errors['end_date'] = 'Valid end date is required';
        }

        if (!empty($data['start_date']) && !empty($data['end_date'])) {
            if (strtotime($data['start_date']) >= strtotime($data['end_date'])) {
                $errors['date_range'] = 'Start date must be before end date';
            }
        }

        if (isset($data['contract_value']) && $data['contract_value'] < 0) {
            $errors['contract_value'] = 'Contract value cannot be negative';
        }

        $validStatuses = ['draft', 'pending_approval', 'active', 'suspended', 'terminated', 'completed'];
        if (isset($data['status']) && !in_array($data['status'], $validStatuses)) {
            $errors['status'] = 'Invalid contract status';
        }

        if (!empty($errors)) {
            throw new ContractValidationException('Contract validation failed', '', $errors);
        }
    }

    private function validateMilestoneData(array $data): void
    {
        $errors = [];

        if (empty($data['contract_id'])) {
            $errors['contract_id'] = 'Contract ID is required';
        }

        if (empty($data['milestone_name'])) {
            $errors['milestone_name'] = 'Milestone name is required';
        }

        if (empty($data['due_date']) || !strtotime($data['due_date'])) {
            $errors['due_date'] = 'Valid due date is required';
        }

        if (isset($data['milestone_value']) && $data['milestone_value'] < 0) {
            $errors['milestone_value'] = 'Milestone value cannot be negative';
        }

        if (!empty($errors)) {
            throw new ContractValidationException('Milestone validation failed', '', $errors);
        }
    }

    private function validateDocumentData(array $data): void
    {
        $errors = [];

        if (empty($data['contract_id'])) {
            $errors['contract_id'] = 'Contract ID is required';
        }

        if (empty($data['document_name'])) {
            $errors['document_name'] = 'Document name is required';
        }

        if (empty($data['file_path'])) {
            $errors['file_path'] = 'File path is required';
        }

        if (!empty($errors)) {
            throw new ContractValidationException('Document validation failed', '', $errors);
        }
    }

    private function validateStatusTransition(string $currentStatus, string $newStatus): void
    {
        $validTransitions = [
            'draft' => ['pending_approval', 'cancelled'],
            'pending_approval' => ['active', 'draft', 'rejected'],
            'active' => ['suspended', 'terminated', 'completed'],
            'suspended' => ['active', 'terminated'],
            'terminated' => [],
            'completed' => [],
            'cancelled' => [],
            'rejected' => ['draft']
        ];

        if (!isset($validTransitions[$currentStatus]) || !in_array($newStatus, $validTransitions[$currentStatus])) {
            throw new ContractStatusTransitionException(
                0, // We don't have contract ID here
                $currentStatus,
                $newStatus
            );
        }
    }

    private function getContractMilestones(int $contractId): array
    {
        $sql = "SELECT * FROM contract_milestones WHERE contract_id = ? ORDER BY due_date ASC";
        $milestonesData = $this->dbal->fetchAll($sql, [$contractId]);

        $milestones = [];
        foreach ($milestonesData as $data) {
            $milestones[] = new ContractMilestone($data);
        }

        return $milestones;
    }

    private function getContractDocuments(int $contractId): array
    {
        $sql = "SELECT * FROM contract_documents WHERE contract_id = ? ORDER BY created_at DESC";
        $documentsData = $this->dbal->fetchAll($sql, [$contractId]);

        $documents = [];
        foreach ($documentsData as $data) {
            $documents[] = new ContractDocument($data);
        }

        return $documents;
    }

    private function getRevenueRecognition(int $contractId): array
    {
        // This would integrate with FA's revenue recognition system
        // For now, return basic monthly recognition
        $contract = $this->getContract($contractId);

        if ($contract->getContractValue() <= 0) {
            return [];
        }

        $startDate = new \DateTime($contract->getStartDate());
        $endDate = new \DateTime($contract->getEndDate());
        $totalMonths = $startDate->diff($endDate)->m + ($startDate->diff($endDate)->y * 12);

        if ($totalMonths <= 0) {
            return [];
        }

        $monthlyRevenue = $contract->getContractValue() / $totalMonths;
        $revenueData = [];

        $currentDate = clone $startDate;
        while ($currentDate <= $endDate) {
            $revenueData[] = [
                'period' => $currentDate->format('Y-m'),
                'recognized_revenue' => round($monthlyRevenue, 2)
            ];
            $currentDate->modify('+1 month');
        }

        return $revenueData;
    }

    private function calculateContractProgress(Contract $contract, array $milestones): float
    {
        if (empty($milestones)) {
            return 0.0;
        }

        $completedMilestones = count(array_filter($milestones, fn($m) => $m->getStatus() === 'completed'));
        $totalMilestones = count($milestones);

        return round(($completedMilestones / $totalMilestones) * 100, 2);
    }
}