<?php

/**
 * API Entry Point — Routes incoming HTTP requests to the correct controller method.
 *
 * This file acts as a simple router / front controller.
 * All API requests go through here, which keeps routing centralized
 * instead of scattered across multiple PHP files.
 *
 * Endpoints:
 *   GET    /api.php?action=list               List all assets (with optional ?status=X&type=Y)
 *   GET    /api.php?action=get&id=1            Get a single asset
 *   POST   /api.php?action=create              Create a new asset (JSON body)
 *   PUT    /api.php?action=update&id=1          Update an asset (JSON body)
 *   DELETE /api.php?action=delete&id=1          Delete an asset
 */

declare(strict_types=1);

// Load Composer's autoloader — handles all class loading automatically
require_once __DIR__ . '/vendor/autoload.php';

use App\Config\Database;
use App\Models\Asset;
use App\Controllers\AssetController;
use App\Helpers\Response;

// ── Response headers ────────────────────────────────────────────
// Tell the browser we're returning JSON, not HTML
header('Content-Type: application/json; charset=utf-8');

// CORS headers — allow the frontend (served from a different port/origin) to call this API
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests (browsers send OPTIONS before PUT/DELETE)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ── Dependency setup ────────────────────────────────────────────
// Wire up dependencies manually (Dependency Injection without a framework)
// Database → Model → Controller — each layer only knows the one below it
try {
    $db = Database::getConnection();
    $assetModel = new Asset($db);
    $controller = new AssetController($assetModel);
} catch (\PDOException $e) {
    Response::error('Database connection failed. Check your configuration.', 500);
}

// ── Routing ─────────────────────────────────────────────────────
$action = $_GET['action'] ?? '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Map action parameter to controller methods
match ($action) {
    'list'   => $controller->index(),
    'get'    => $id > 0 ? $controller->show($id) : Response::error('Missing or invalid ID.', 400),
    'create' => $controller->store(),
    'update' => $id > 0 ? $controller->update($id) : Response::error('Missing or invalid ID.', 400),
    'delete' => $id > 0 ? $controller->destroy($id) : Response::error('Missing or invalid ID.', 400),
    default  => Response::error('Unknown action. Use: list, get, create, update, delete.', 400),
};
