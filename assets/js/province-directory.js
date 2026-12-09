'use strict';

const provinceSearch = document.querySelector('#province-search');
const provinceCards = Array.from(document.querySelectorAll('.province-card'));
const provinceRegions = Array.from(document.querySelectorAll('.province-region'));
const provinceDialog = document.querySelector('#province-dialog');
const provinceDialogBody = document.querySelector('#province-dialog-body');

document.addEventListener('error', event => {
    const image = event.target;
    if (!(image instanceof HTMLImageElement) || !image.closest('.province-photo-link')) return;
    image.hidden = true;
    image.nextElementSibling.hidden = false;
}, true);

function provinceSearchText(value) {
    return value.toLowerCase().normalize('NFD').replace(/\p{M}+/gu, '').replace(/đ/g, 'd')
        .replace(/[^a-z0-9]+/g, ' ').trim();
}

const provinceSearchIndex = provinceCards.map(card => ({
    row: card.closest('li'),
    labels: card.dataset.search.split('|').map(provinceSearchText),
}));
provinceSearch.closest('.province-search').hidden = false;
provinceSearch.addEventListener('input', () => {
    const query = provinceSearchText(provinceSearch.value);
    let count = 0;
    provinceSearchIndex.forEach(({row, labels}) => {
        const matches = !query || labels.some(label => (' ' + label).includes(' ' + query));
        row.hidden = !matches;
        if (matches) count++;
    });
    provinceRegions.forEach(region => {
        region.hidden = !region.querySelector('.province-grid > li:not([hidden])');
    });
    document.querySelector('#province-empty').hidden = count !== 0;
    document.querySelector('#province-result-count').textContent = `${count} địa phương`;
});

if (typeof provinceDialog.showModal === 'function') {
    let opener = null;
    provinceCards.forEach(card => {
        card.setAttribute('aria-haspopup', 'dialog');
        card.addEventListener('click', event => {
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            const template = document.getElementById('province-' + card.dataset.province);
            if (!template) return;
            event.preventDefault();
            opener = card;
            provinceDialogBody.replaceChildren(template.content.cloneNode(true));
            provinceDialog.showModal();
            provinceDialog.scrollTop = 0;
        });
    });
    provinceDialog.addEventListener('close', () => {
        opener?.focus();
        opener = null;
    });
}
