import { HSDropdown } from 'preline';
import './bootstrap';
import 'preline';


function initPrelineElements() {

    console.log('elements init');
    // Initialize all Preline components
    if (window.HSStaticMethods && typeof window.HSStaticMethods.autoInit === 'function') {
        window.HSStaticMethods.autoInit();
    }
    if (window.HSDropdown && typeof window.HSDropdown.autoInit === 'function') {
        window.HSDropdown.autoInit();
    }
    if (window.HSModal && typeof window.HSModal.autoInit === 'function') {
        window.HSModal.autoInit();
    }
    if (window.HSTabs && typeof window.HSTabs.autoInit === 'function') {
        window.HSTabs.autoInit();
    }
    if (window.HSTooltip && typeof window.HSTooltip.autoInit === 'function') {
        window.HSTooltip.autoInit();
    }
    if (window.HSAccordion && typeof window.HSAccordion.autoInit === 'function') {
        window.HSAccordion.autoInit();
    }
    if (window.HSCollapse && typeof window.HSCollapse.autoInit === 'function') {
        window.HSCollapse.autoInit();
    }



}

document.addEventListener('livewire:navigated', () => {
    Livewire.hook('element.init', initPrelineElements);
}, { once: true });

// Preline 2.7 HSSelect bug: its global keydown handler treats Space as "select option",
// so typing a space in a searchable select's search box selects '' and closes the dropdown.
// Stop Space from reaching that handler while typing in the search input (the space is still typed).
document.addEventListener('keydown', (event) => {
    if (event.code === 'Space' && event.target instanceof HTMLInputElement
        && event.target.closest('[data-hs-select-dropdown]')) {
        event.stopPropagation();
    }
}, true);

// Keyboard shortcut for document search modal
document.addEventListener('keydown', (event) => {
    // Check if '/' key is pressed and not in an input/textarea
    if (event.key === '/' && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
        event.preventDefault();
        const searchModal = document.getElementById('document-search-modal');
        if (searchModal && window.HSOverlay) {
            window.HSOverlay.open(searchModal);
            // Focus on search input after modal opens
            setTimeout(() => {
                const searchInput = searchModal.querySelector('input[type="text"]');
                if (searchInput) {
                    searchInput.focus();
                }
            }, 100);
        }
    }
});
// document.addEventListener('livewire:init', () => {
//     Livewire.on('close-modal', ({ class: className }) => {
//         const modal = document.querySelector(className);
//     });
// });

// document.addEventListener('livewire:init', () => {
//     Livewire.hook('component.init', () => {
//         const dropdown = new HSDropdown(document.querySelector('.hs-dropdown'));
//         const openBtn = document.querySelector('#table-actions');

//         openBtn.addEventListener('click', () => {
//             window.HSDropdown.autoInit()
//             window.HSDropdown.open(dropdown);
//         });
//     });
// });

// document.addEventListener('livewire:load', () => {
//     Livewire.hook('page-changed', () => {
//         const dropdown = new HSDropdown(document.querySelector('.hs-dropdown'));
//         const openBtn = document.querySelector('.hs-dropdown-toggle');

//         openBtn.addEventListener('click', () => {
//             console.log('page-changed');
//         });
//     });

// });
