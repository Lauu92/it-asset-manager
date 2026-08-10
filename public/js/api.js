/**
 * API Service — Handles all communication with the PHP backend.
 *
 * This module is the ONLY place that knows the API URL and how to
 * make HTTP requests. The rest of the app calls these functions
 * without knowing the implementation details (SRP + Abstraction).
 *
 * All functions use async/await with proper error handling.
 */

const API_BASE_URL = '../api.php';

/**
 * Generic fetch wrapper that handles JSON parsing and error responses.
 * Every API function uses this — avoids repeating fetch logic (DRY).
 *
 * @param {string} url - Full URL to fetch
 * @param {object} options - Fetch options (method, body, headers)
 * @returns {Promise<object>} Parsed JSON response
 * @throws {Error} If the API returns success: false
 */
async function apiRequest(url, options = {}) {
  try {
    const response = await fetch(url, {
      headers: { 'Content-Type': 'application/json' },
      ...options,
    });

    const data = await response.json();

    // The API always returns { success: true/false, data/error }
    if (!data.success) {
      throw new Error(data.error || 'Unknown server error');
    }

    return data.data;
  } catch (error) {
    // Re-throw with context if it's a network error
    if (error.name === 'TypeError') {
      throw new Error('Cannot connect to server. Is XAMPP running?');
    }
    throw error;
  }
}

/**
 * Fetches all assets, optionally filtered by status and/or type.
 *
 * @param {object} filters - Optional filters { status, type }
 * @returns {Promise<Array>} List of asset objects
 */
export async function getAssets(filters = {}) {
  // Build query string from filters, ignoring empty values
  const params = new URLSearchParams();
  params.set('action', 'list');

  // Destructuring to extract filter values
  const { status, type } = filters;

  if (status) params.set('status', status);
  if (type) params.set('type', type);

  return apiRequest(`${API_BASE_URL}?${params.toString()}`);
}

/**
 * Fetches a single asset by ID.
 *
 * @param {number} id - The asset ID
 * @returns {Promise<object>} The asset object
 */
export async function getAsset(id) {
  return apiRequest(`${API_BASE_URL}?action=get&id=${id}`);
}

/**
 * Creates a new asset.
 *
 * @param {object} assetData - The asset fields to create
 * @returns {Promise<object>} The newly created asset
 */
export async function createAsset(assetData) {
  return apiRequest(`${API_BASE_URL}?action=create`, {
    method: 'POST',
    body: JSON.stringify(assetData),
  });
}

/**
 * Updates an existing asset (partial update supported).
 *
 * @param {number} id - The asset ID to update
 * @param {object} assetData - Only the fields to change
 * @returns {Promise<object>} The updated asset
 */
export async function updateAsset(id, assetData) {
  return apiRequest(`${API_BASE_URL}?action=update&id=${id}`, {
    method: 'PUT',
    body: JSON.stringify(assetData),
  });
}

/**
 * Deletes an asset by ID.
 *
 * @param {number} id - The asset ID to delete
 * @returns {Promise<object>} Confirmation message
 */
export async function deleteAsset(id) {
  return apiRequest(`${API_BASE_URL}?action=delete&id=${id}`, {
    method: 'DELETE',
  });
}
