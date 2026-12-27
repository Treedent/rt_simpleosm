/**
 * "Get coordinates" button of the map and address records: fills latitude and longitude from the address.
 */
import AjaxRequest from '@typo3/core/ajax/ajax-request.js';

const SELECTOR = '[data-rt-simpleosm-geocoder]';

function setField(record, name, value) {
  const fieldName = `${record}[${name}]`;
  const input = document.querySelector(`[data-formengine-input-name="${CSS.escape(fieldName)}"]`);
  if (input === null) {
    return;
  }
  input.value = value;
  // Lets FormEngine update the hidden field, the validation and the "changed" state
  input.dispatchEvent(new Event('change', { bubbles: true }));
}

function findAddressField(record, name) {
  return document.querySelector(`[name="${CSS.escape(`${record}[${name}]`)}"]`);
}

function getAddress(record, lines) {
  return lines
    .map((names) => names.map((name) => findAddressField(record, name)?.value.trim() ?? '').filter(Boolean).join(' '))
    .filter(Boolean)
    .join('\n');
}

function showMessage(status, type, text) {
  const message = document.createElement('div');
  message.className = `alert alert-${type} mb-0`;
  message.textContent = text;
  status.replaceChildren(message);

  return message;
}

function select(container, results, selected) {
  const status = container.querySelector('[role="status"]');
  const { record, messageFound, messageSeveralfound } = container.dataset;
  setField(record, 'latitude', results[selected].latitude);
  setField(record, 'longitude', results[selected].longitude);
  showMessage(status, 'success', `${messageFound} ${results[selected].label}`);

  if (results.length > 1) {
    const hint = document.createElement('p');
    hint.className = 'mt-2 mb-0';
    hint.textContent = messageSeveralfound;
    status.append(hint);

    const list = document.createElement('div');
    list.className = 'list-group mt-2';
    results.forEach((result, index) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'list-group-item list-group-item-action' + (index === selected ? ' active' : '');
      button.textContent = `${result.label} (${result.latitude}, ${result.longitude})`;
      button.addEventListener('click', () => select(container, results, index));
      list.append(button);
    });
    status.append(list);
  }
}

async function search(container, button) {
  const status = container.querySelector('[role="status"]');
  const messages = container.dataset;
  const address = getAddress(messages.record, JSON.parse(messages.addressFields));
  if (address === '') {
    showMessage(status, 'warning', messages.messageEmptyaddress);
    findAddressField(messages.record, 'address')?.focus();
    return;
  }

  const service = container.querySelector('select')?.value ?? '';
  button.disabled = true;
  showMessage(status, 'info', messages.messageSearching);
  try {
    const response = await new AjaxRequest(TYPO3.settings.ajaxUrls.rt_simpleosm_geocode).post({ address, service });
    const { success, results } = await response.resolve();
    if (!success) {
      showMessage(status, 'danger', messages.messageError);
    } else if (results.length === 0) {
      showMessage(status, 'warning', messages.messageNotfound);
    } else {
      select(container, results, 0);
    }
  } catch {
    showMessage(status, 'danger', messages.messageError);
  } finally {
    button.disabled = false;
  }
}

// One listener for the page: also covers records opened together
document.addEventListener('click', (event) => {
  const button = event.target.closest(`${SELECTOR} > button`);
  if (button !== null) {
    search(button.parentElement, button);
  }
});

document.addEventListener('change', (event) => {
  const select = event.target.closest(`${SELECTOR} > select`);
  if (select !== null) {
    select.parentElement.querySelector('[data-service-host]').textContent = select.selectedOptions[0].dataset.host;
  }
});
