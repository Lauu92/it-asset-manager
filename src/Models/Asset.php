<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Asset model — handles all database operations for IT assets.
 *
 * This class is the only layer that talks to the database (SRP).
 * All queries use prepared statements to prevent SQL injection.
 * The controller never writes raw SQL — it delegates to this model.
 */
class Asset
{
    private PDO $db;

    /**
     * Receives the PDO connection via constructor (Dependency Injection).
     * This makes the class testable and decoupled from the Database config.
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Retrieves all assets, optionally filtered by status and/or type.
     *
     * Builds the WHERE clause dynamically based on which filters are provided.
     * Uses named placeholders (:status, :type) in the prepared statement.
     *
     * @param string|null $status  Filter by asset status
     * @param string|null $type    Filter by asset type
     * @return array<int, array<string, mixed>>  List of asset records
     */
    public function findAll(?string $status = null, ?string $type = null): array
    {
        $sql = "SELECT * FROM assets";
        $conditions = [];
        $params = [];

        // Build WHERE clause dynamically — only adds conditions if filters are set
        if ($status !== null) {
            $conditions[] = "status = :status";
            $params['status'] = $status;
        }

        if ($type !== null) {
            $conditions[] = "asset_type = :type";
            $params['type'] = $type;
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }

        $sql .= " ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Finds a single asset by its ID.
     *
     * @return array<string, mixed>|false  The asset record or false if not found
     */
    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM assets WHERE id = :id");
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Creates a new asset record.
     *
     * Uses named placeholders for clarity and security.
     * Returns the full asset record (not just the ID) for convenience.
     *
     * @param array<string, mixed> $data  Validated and sanitized asset data
     * @return array<string, mixed>       The newly created asset record
     */
    public function create(array $data): array
    {
        $stmt = $this->db->prepare(
            "INSERT INTO assets (asset_type, brand, model, serial_number, assigned_to, status, purchase_date, notes)
             VALUES (:asset_type, :brand, :model, :serial_number, :assigned_to, :status, :purchase_date, :notes)"
        );

        $stmt->execute([
            'asset_type'    => $data['asset_type'],
            'brand'         => $data['brand'],
            'model'         => $data['model'],
            'serial_number' => $data['serial_number'],
            'assigned_to'   => $data['assigned_to'] ?? null,
            'status'        => $data['status'] ?? 'available',
            'purchase_date' => $data['purchase_date'] ?? null,
            'notes'         => $data['notes'] ?? null,
        ]);

        // Return the full record so the frontend has all fields including timestamps
        $newId = (int) $this->db->lastInsertId();
        return $this->findById($newId);
    }

    /**
     * Updates an existing asset record.
     *
     * Only updates the fields that are provided (PATCH behavior).
     * Builds the SET clause dynamically to avoid overwriting fields
     * that weren't included in the request.
     *
     * @param int                  $id    The asset ID to update
     * @param array<string, mixed> $data  Fields to update (only provided ones)
     * @return array<string, mixed>|false The updated record or false if not found
     */
    public function update(int $id, array $data): array|false
    {
        // Only allow updating these specific fields (whitelist approach)
        $allowedFields = [
            'asset_type', 'brand', 'model', 'serial_number',
            'assigned_to', 'status', 'purchase_date', 'notes',
        ];

        $setClauses = [];
        $params = ['id' => $id];

        // Build SET clause only for fields that are present in $data
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $setClauses[] = "{$field} = :{$field}";
                $params[$field] = $data[$field];
            }
        }

        // Nothing to update
        if (empty($setClauses)) {
            return $this->findById($id);
        }

        $sql = "UPDATE assets SET " . implode(", ", $setClauses) . " WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $this->findById($id);
    }

    /**
     * Deletes an asset by its ID.
     *
     * @return bool  True if a row was actually deleted, false if ID didn't exist
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM assets WHERE id = :id");
        $stmt->execute(['id' => $id]);

        // rowCount() returns how many rows were affected
        return $stmt->rowCount() > 0;
    }

    /**
     * Checks if a serial number already exists in the database.
     * Optionally excludes a specific asset ID (useful when updating).
     *
     * @param string   $serialNumber  The serial number to check
     * @param int|null $excludeId     Asset ID to exclude from the check
     */
    public function serialNumberExists(string $serialNumber, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM assets WHERE serial_number = :serial";
        $params = ['serial' => $serialNumber];

        if ($excludeId !== null) {
            $sql .= " AND id != :id";
            $params['id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }
}
