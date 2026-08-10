<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Asset;
use App\Helpers\Response;
use App\Helpers\Validator;

/**
 * Handles HTTP requests for the /assets resource.
 *
 * This controller coordinates between the request, validation,
 * model, and response layers. It contains no SQL and no HTML —
 * only orchestration logic (SRP + Thin Controller pattern).
 */
class AssetController
{
    private Asset $assetModel;

    /**
     * Receives the Asset model via Dependency Injection.
     * The controller doesn't create its own dependencies.
     */
    public function __construct(Asset $assetModel)
    {
        $this->assetModel = $assetModel;
    }

    /**
     * GET — List all assets with optional filters.
     *
     * Query params:
     *   ?status=available    Filter by status
     *   ?type=laptop         Filter by asset type
     *   ?status=in_use&type=monitor  Combined filters
     */
    public function index(): void
    {
        // Null coalescing: use the filter if provided, otherwise null (no filter)
        $status = $_GET['status'] ?? null;
        $type = $_GET['type'] ?? null;

        $assets = $this->assetModel->findAll($status, $type);

        Response::success($assets);
    }

    /**
     * GET — Retrieve a single asset by ID.
     */
    public function show(int $id): void
    {
        $asset = $this->assetModel->findById($id);

        if ($asset === false) {
            Response::error("Asset with ID {$id} not found.", 404);
        }

        Response::success($asset);
    }

    /**
     * POST — Create a new asset.
     *
     * Reads JSON from the request body, validates, sanitizes,
     * checks for duplicate serial number, and saves to DB.
     */
    public function store(): void
    {
        $data = $this->getRequestBody();

        // Validate required fields and data formats
        $errors = Validator::validateAsset($data);

        if (!empty($errors)) {
            Response::error(implode(' ', $errors), 422);
        }

        // Sanitize all string inputs to prevent XSS
        $data = Validator::sanitizeAll($data);

        // Business rule: serial numbers must be unique
        if ($this->assetModel->serialNumberExists($data['serial_number'])) {
            Response::error("Serial number '{$data['serial_number']}' already exists.", 409);
        }

        $asset = $this->assetModel->create($data);

        // 201 Created — the standard response code for successful resource creation
        Response::success($asset, 201);
    }

    /**
     * PUT — Update an existing asset.
     *
     * Supports partial updates (only send the fields you want to change).
     */
    public function update(int $id): void
    {
        // First check if the asset exists
        $existing = $this->assetModel->findById($id);

        if ($existing === false) {
            Response::error("Asset with ID {$id} not found.", 404);
        }

        $data = $this->getRequestBody();

        // Validate with isUpdate=true (fields are optional)
        $errors = Validator::validateAsset($data, isUpdate: true);

        if (!empty($errors)) {
            Response::error(implode(' ', $errors), 422);
        }

        $data = Validator::sanitizeAll($data);

        // Check serial number uniqueness only if it's being changed
        if (isset($data['serial_number'])) {
            if ($this->assetModel->serialNumberExists($data['serial_number'], $id)) {
                Response::error("Serial number '{$data['serial_number']}' already exists.", 409);
            }
        }

        $asset = $this->assetModel->update($id, $data);

        Response::success($asset);
    }

    /**
     * DELETE — Remove an asset by ID.
     */
    public function destroy(int $id): void
    {
        $deleted = $this->assetModel->delete($id);

        if (!$deleted) {
            Response::error("Asset with ID {$id} not found.", 404);
        }

        Response::success(['message' => 'Asset deleted successfully.']);
    }

    /**
     * Parses the JSON request body into an associative array.
     *
     * php://input reads the raw POST body — this is necessary because
     * we're receiving JSON (not form-encoded data), so $_POST is empty.
     *
     * @return array<string, mixed>
     */
    private function getRequestBody(): array
    {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);

        if (!is_array($data)) {
            Response::error('Invalid JSON in request body.', 400);
        }

        return $data;
    }
}
