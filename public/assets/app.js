const type = document.querySelector('#tipo');
if (type) {
  const company = document.querySelector('#company-fields');
  const role = document.querySelector('#role-fields');
  const sync = () => { const isCompany = type.value === 'empresa'; company.hidden = !isCompany; role.hidden = isCompany; };
  type.addEventListener('change', sync); sync();
}
const entity = document.querySelector('#claim-entity');
if (entity) {
  const item = document.querySelector('#claim-item');
  const syncItems = () => { const selected = item.value; [...item.options].forEach(o => { o.hidden = o.dataset.type !== entity.value; }); if (!item.selectedOptions.length || item.selectedOptions[0].hidden) { const next = [...item.options].find(o => !o.hidden); if (next) next.selected = true; } else item.value = selected; };
  entity.addEventListener('change', syncItems); syncItems();
}
