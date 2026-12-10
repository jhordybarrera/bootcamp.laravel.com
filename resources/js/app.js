import './bootstrap';
import Alpine from 'alpinejs';
import { toDarkMode, toLightMode, toSystemMode } from './components/theme';
import './components/accessibility';

function getStoredTabs() {
    try {
        return JSON.parse(localStorage.getItem('tabs') ?? '{}');
    } catch {
        return {};
    }
}

function selectTab(group, tab, save = true) {
    document.querySelectorAll('.tabbed-code').forEach((tabbedCode) => {
        if (tabbedCode.dataset.group !== group) {
            return;
        }

        tabbedCode.querySelectorAll('.tabbed-code-nav-button').forEach((button) => {
            button.classList.toggle('active', button.dataset.tab === tab);
        });

        tabbedCode.querySelectorAll('.code-container').forEach((container) => {
            container.classList.toggle('active', container.dataset.tab === tab);
        });
    });

    if (save) {
        localStorage.setItem('tabs', JSON.stringify({
            ...getStoredTabs(),
            [group]: tab,
        }));
    }
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const button = event.target.closest('.tabbed-code-nav-button');
    const tabbedCode = button?.closest('.tabbed-code');

    if (button && tabbedCode) {
        selectTab(tabbedCode.dataset.group, button.dataset.tab);
    }
});

Object.entries(getStoredTabs()).forEach(([group, tab]) => selectTab(group, tab, false));

window.Alpine = Alpine;
Alpine.start();

window.toDarkMode = toDarkMode;
window.toLightMode = toLightMode;
window.toSystemMode = toSystemMode;
