/**
 * App Entry Point — Initializes the application and wires up event listeners.
 *
 * This module orchestrates the interaction between the API service (api.js)
 * and the UI renderer (ui.js). It handles user actions and coordinates
 * data flow without knowing the implementation details of either layer.
 *
 * Patterns used:
 * - ES Modules (import/export) for clean code organization
 * - Event delegation for table actions (edit/delete buttons)
 * - Async/await for all asynchronous operations
 * - Immutable data flow (fetch → render, never mutate in place)
 */

import { getAssets, getAsset, createAsset, updateAsset, deleteAsset } from './api.js';
import {
  renderAssetTable, showForm, hideForm, getFormData,
  showNotification, getFilters, getElements,
} from './ui.js';

// ── Application State ───────────────────────────────────────────
// Single source of truth for the current asset list
let currentAssets = [];

// ── Initialization ──────────────────────────────────────────────
// DOMContentLoaded ensures the HTML is fully parsed before we run
document.addEventListener('DOMContentLoaded', () => {
  initEventListeners();
  loadAssets();
});

/**
 * Loads assets from the API and renders them.
 * Called on init and after any CRUD operation to keep the UI in sync.
 */
async function loadAssets() {
  try {
    const filters = getFilters();
    currentAssets = await getAssets(filters);
    renderAssetTable(currentAssets);
  } catch (error) {
    showNotification(error.message, 'error');
  }
}

/**
 * Sets up all event listeners.
 *
 * Uses event delegation on the table body — a single listener
 * handles clicks on ALL edit/delete buttons, even for rows
 * that don't exist yet (added dynamically after API calls).
 */
function initEventListeners() {
  const { tableBody, form, addBtn, formCancelBtn, filterStatus, filterType } = getElements();

  // ── Table actions (Event Delegation) ────────────────────────
  // Instead of one listener per button, one listener on the parent
  tableBody.addEventListener('click', handleTableAction);

  // ── Form events ─────────────────────────────────────────────
  form.addEventListener('submit', handleFormSubmit);
  formCancelBtn.addEventListener('click', hideForm);
  addBtn.addEventListener('click', () => showForm());

  // ── Filter changes ──────────────────────────────────────────
  // Reload the list whenever a filter dropdown changes
  filterStatus.addEventListener('change', loadAssets);
  filterType.addEventListener('change', loadAssets);
}

/**
 * Handles click events on the asset table using event delegation.
 *
 * Checks the data-action attribute of the clicked element to determine
 * which action to perform. This is cleaner than adding individual
 * listeners to each button.
 *
 * @param {Event} event - The click event from the table body
 */
async function handleTableAction(event) {
  const { target } = event;

  // Find the closest button with a data-action (handles clicking on button text)
  const button = target.closest('[data-action]');

  if (!button) return;

  const { action, id } = button.dataset;
  const assetId = parseInt(id, 10);

  if (action === 'edit') {
    await handleEdit(assetId);
  } else if (action === 'delete') {
    await handleDelete(assetId);
  }
}

/**
 * Fetches the asset data and opens the edit form.
 *
 * @param {number} id - The asset ID to edit
 */
async function handleEdit(id) {
  try {
    const asset = await getAsset(id);
    showForm(asset);
  } catch (error) {
    showNotification(error.message, 'error');
  }
}

/**
 * Confirms and deletes an asset.
 *
 * @param {number} id - The asset ID to delete
 */
async function handleDelete(id) {
  // Find the asset in our local state for the confirmation message
  // Note: a.id comes from the API as int/string, so we use == for loose comparison
  const asset = currentAssets.find(a => Number(a.id) === id);
  const name = asset ? `${asset.brand} ${asset.model}` : `ID ${id}`;

  // Always confirm destructive actions with the user
  const confirmed = window.confirm(`Delete "${name}"? This cannot be undone.`);

  if (!confirmed) return;

  try {
    await deleteAsset(id);
    showNotification('Asset deleted successfully.');
    await loadAssets();
  } catch (error) {
    showNotification(error.message, 'error');
  }
}

/**
 * Handles form submission for both create and update operations.
 *
 * Determines whether to create or update based on the presence
 * of an editId in the form's dataset (set by showForm).
 *
 * @param {Event} event - The form submit event
 */
async function handleFormSubmit(event) {
  // Prevent default form submission (page reload)
  event.preventDefault();

  const { data, editId } = getFormData();
  const isEditing = editId !== null;

  try {
    if (isEditing) {
      await updateAsset(editId, data);
      showNotification('Asset updated successfully.');
    } else {
      await createAsset(data);
      showNotification('Asset created successfully.');
    }

    hideForm();
    await loadAssets();
  } catch (error) {
    showNotification(error.message, 'error');
  }
}
