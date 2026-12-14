'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const grid = document.querySelector('.grid');
    const toggleBtn = document.getElementById('toggle-descriptions-btn');
    const counterEl = document.getElementById('visible-cards-counter');

    if (!grid || !toggleBtn || !counterEl) {
        return;
    }

    const LABEL_HIDE = 'Скрыть описания';
    const LABEL_SHOW = 'Показать описания';

    const cards = Array.from(grid.querySelectorAll('.card'));
    const summaries = Array.from(grid.querySelectorAll('.card .card-summary'));

    // Проверяем, что текстовые узлы описаний остаются простым текстом (без HTML-парсинга)
    summaries.forEach((summary) => {
        summary.textContent = summary.textContent ?? '';
    });

    let descriptionsHidden = false;

    function isCardVisible(card) {
        if (card.hidden) {
            return false;
        }
        const style = window.getComputedStyle(card);
        return style.display !== 'none' && style.visibility !== 'hidden';
    }

    function updateCounter() {
        const visibleCount = cards.filter(isCardVisible).length;
        counterEl.textContent = `Видимых карточек: ${visibleCount}`;
    }

    function applyDescriptionsState() {
        summaries.forEach((summary) => {
            summary.hidden = descriptionsHidden;
        });

        toggleBtn.textContent = descriptionsHidden ? LABEL_SHOW : LABEL_HIDE;
        toggleBtn.setAttribute('aria-pressed', String(descriptionsHidden));
        updateCounter();
    }

    toggleBtn.addEventListener('click', () => {
        descriptionsHidden = !descriptionsHidden;
        applyDescriptionsState();
    });

    applyDescriptionsState();
});