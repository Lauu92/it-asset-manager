/**
 * UI Module — Handles all DOM manipulation and rendering.
 *
 * This module is responsible for building HTML and updating the page.
 * It does NOT make API calls or handle business logic (SRP).
 * Uses template literals, destructuring, and event delegation throughout.
 */

// ── DOM Element References ──────────────────────────────────────
// Cached once to avoid repeated querySelector calls
const elements = {
  tableBody: document.getElementById('asset-table-body'),
  form: document.getElementById('asset-form'),
  formTitle: document.getElementById('form-title'),
  formSubmitBtn: document.getElementById('form-submit-btn'),
  formCancelBtn: document.getElementById('form-cancel-btn'),
  formSection: document.getElementById('form-section'),
  addBtn: document.getElementById('add-asset-btn'),
  filterStatus: document.getElementById('filter-status'),
  filterType: document.getElementById('filter-type'),
  notification: document.getElementById('notification'),
  assetCount: document.getElementById('asset-count'),
};

// ── Status & Type Display Maps ──────────────────────────────────
// Maps internal values to human-readable labels and CSS classes (DRY)
const STATUS_CONFIG = {
  available: { label: 'Available', cssClass: 'status-available' },
  in_use:    { label: 'In Use',    cssClass: 'status-in-use' },
  repair:    { label: 'Repair',    cssClass: 'status-repair' },
  retired:   { label: 'Retired',   cssClass: 'status-retired' },
};

const TYPE_ICONS = {
  laptop:   '💻', monitor:  '🖥️', keyboard: '⌨️', mouse:    '🖱️',
  headset:  '🎧', license:  '📄', server:   '🖧',  other:    '📦',
};

/**
 * Renders the full asset table from an array of assets.
 * Replaces the entire table body content each time (simple and predictable).
 *
 * @param {Array<object>} assets - List of asset objects from the API
 */
export function renderAssetTable(assets) {
  if (assets.length === 0) {
    elements.tableBody.innerHTML = `
      <tr>
        <td colspan="8" class="empty-state">
          No assets found. Add your first asset or adjust the filters.
        </td>
      </tr>
    `;
    elements.assetCount.textContent = '0 assets';
    return;
  }

  // map() transforms each asset object into an HTML table row string
  elements.tableBody.innerHTML = assets.map(asset => buildAssetRow(asset)).join('');
  elements.assetCount.textContent = `${assets.length} asset${assets.length !== 1 ? 's' : ''}`;
}

/**
 * Builds a single table row HTML string for an asset.
 * Uses destructuring to extract fields and template literals for the HTML.
 *
 * @param {object} asset - A single asset object
 * @returns {string} HTML string for a <tr> element
 */
function buildAssetRow(asset) {
  // Destructuring — extracts all needed fields in one line
  const {
    id, asset_type, brand, model, serial_number,
    assigned_to, status, purchase_date,
  } = asset;

  const { label, cssClass } = STATUS_CONFIG[status] ?? { label: status, cssClass: '' };
  const icon = TYPE_ICONS[asset_type] ?? '📦';

  // Optional chaining + nullish coalescing for nullable fields
  const assignee = assigned_to ?? '<span class="unassigned">Unassigned</span>';
  const date = purchase_date ?? '—';

  // data-id attribute stores the asset ID for event delegation
  return `
    <tr data-id="${id}">
      <td>${icon} ${capitalize(asset_type)}</td>
      <td>${brand}</td>
      <td>${model}</td>
      <td><code>${serial_number}</code></td>
      <td>${assignee}</td>
      <td><span class="status-badge ${cssClass}">${label}</span></td>
      <td>${date}</td>
      <td class="actions-cell">
        <button class="btn btn-edit" data-action="edit" data-id="${id}" title="Edit asset">
          Edit
        </button>
        <button class="btn btn-delete" data-action="delete" data-id="${id}" title="Delete asset">
          Delete
        </button>
      </td>
    </tr>
  `;
}

/**
 * Shows the asset form for creating or editing.
 *
 * @param {object|null} asset - If provided, pre-fills the form for editing
 */
export function showForm(asset = null) {
  const isEditing = asset !== null;

  elements.formTitle.textContent = isEditing ? 'Edit Asset' : 'New Asset';
  elements.formSubmitBtn.textContent = isEditing ? 'Update' : 'Create';
  elements.formSection.classList.add('visible');

  if (isEditing) {
    // Pre-fill form fields with existing asset data
    const {
      id, asset_type, brand, model, serial_number,
      assigned_to, status, purchase_date, notes,
    } = asset;

    elements.form.dataset.editId = id;
    elements.form.asset_type.value = asset_type;
    elements.form.brand.value = brand;
    elements.form.model.value = model;
    elements.form.serial_number.value = serial_number;
    elements.form.assigned_to.value = assigned_to ?? '';
    elements.form.status.value = status;
    elements.form.purchase_date.value = purchase_date ?? '';
    elements.form.notes.value = notes ?? '';
  } else {
    elements.form.reset();
    delete elements.form.dataset.editId;
  }

  // Scroll to form and focus the first field
  elements.formSection.scrollIntoView({ behavior: 'smooth' });
  elements.form.asset_type.focus();
}

/**
 * Hides and resets the asset form.
 */
export function hideForm() {
  elements.formSection.classList.remove('visible');
  elements.form.reset();
  delete elements.form.dataset.editId;
}

/**
 * Extracts form field values into a clean object.
 * Converts empty strings to null for optional fields.
 *
 * @returns {{ data: object, editId: number|null }}
 */
export function getFormData() {
  const formData = new FormData(elements.form);
  const data = {};

  // Convert FormData entries to a plain object
  for (const [key, value] of formData.entries()) {
    // Trim all values; convert empty optional fields to null
    const trimmed = value.trim();
    data[key] = trimmed === '' ? null : trimmed;
  }

  // Required fields should be empty string if not filled (for validation)
  const requiredFields = ['asset_type', 'brand', 'model', 'serial_number'];
  for (const field of requiredFields) {
    if (data[field] === null) {
      data[field] = '';
    }
  }

  const editId = elements.form.dataset.editId
    ? parseInt(elements.form.dataset.editId, 10)
    : null;

  return { data, editId };
}

/**
 * Shows a temporary notification message.
 *
 * @param {string} message - The message to display
 * @param {'success'|'error'} type - Visual style of the notification
 */
export function showNotification(message, type = 'success') {
  const { notification } = elements;

  notification.textContent = message;
  notification.className = `notification ${type} visible`;

  // Auto-hide after 3 seconds
  setTimeout(() => {
    notification.classList.remove('visible');
  }, 3000);
}

/**
 * Returns the current filter values from the dropdowns.
 *
 * @returns {{ status: string, type: string }}
 */
export function getFilters() {
  return {
    status: elements.filterStatus.value,
    type: elements.filterType.value,
  };
}

/**
 * Returns cached DOM elements for event binding in app.js.
 * Avoids exposing raw DOM queries outside this module.
 */
export function getElements() {
  return elements;
}

/**
 * Capitalizes the first letter of a string.
 * Utility function used for display purposes.
 *
 * @param {string} str
 * @returns {string}
 */
function capitalize(str) {
  return str.charAt(0).toUpperCase() + str.slice(1);
}
