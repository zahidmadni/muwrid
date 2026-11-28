const menu = document.querySelector('.mawrid-menu');
const navigation = document.querySelector('.mawrid-nav');
const compactLayout = window.matchMedia('(max-width: 1260px)');
const industryMenu = navigation.querySelector('.mawrid-industry-menu');

function setMenu(open) {
    if (!open) industryMenu.open = false;
    menu.hidden = !compactLayout.matches;
    menu.setAttribute('aria-expanded', String(open && compactLayout.matches));
    navigation.hidden = compactLayout.matches && !open;
}

setMenu(false);
compactLayout.addEventListener('change', () => setMenu(false));
menu.addEventListener('click', () => setMenu(menu.getAttribute('aria-expanded') !== 'true'));
navigation.addEventListener('click', (event) => {
    if (event.target.closest('a') && compactLayout.matches) {
        setMenu(false);
    }
});
navigation.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;

    if (industryMenu.open && industryMenu.contains(event.target)) {
        industryMenu.open = false;
        industryMenu.querySelector('summary').focus();
    } else if (compactLayout.matches) {
        setMenu(false);
        menu.focus();
    }
});
document.addEventListener('click', (event) => {
    if (!industryMenu.contains(event.target)) industryMenu.open = false;
});

const quotePicker = document.querySelector('[data-quote-picker]');
if (quotePicker) {
    const quoteCount = quotePicker.querySelector('[data-quote-count]');
    const selection = quotePicker.querySelector('[data-quote-selection]');
    const emptyQuote = quotePicker.querySelector('[data-quote-empty]');
    const shortcut = quotePicker.querySelector('[data-quote-shortcut]');
    const shortcutCount = quotePicker.querySelector('[data-quote-shortcut-count]');
    const categoryInputs = [...quotePicker.querySelectorAll('input[type="checkbox"]')];
    const categoryNumbers = new Intl.NumberFormat(document.documentElement.lang);
    const categorySearch = quotePicker.querySelector('[data-category-search]');
    const categoryCards = categoryInputs.map((input) => input.closest('.mawrid-category-tile'));
    const selectionFilter = quotePicker.querySelector('[data-selection-filter]');
    const categoryDropdown = quotePicker.querySelector('[data-category-dropdown]');
    const dropdownTrigger = categoryDropdown.querySelector('summary');
    const dropdownLabel = categoryDropdown.querySelector('[data-category-dropdown-label]');
    const dropdownSearch = categoryDropdown.querySelector('[data-category-dropdown-search]');
    const dropdownEmpty = categoryDropdown.querySelector('[data-category-dropdown-empty]');
    const dropdownOptions = [...categoryDropdown.querySelectorAll('[data-category-option]')];
    let activeOption = dropdownOptions[0];
    const visibleCount = quotePicker.querySelector('[data-catalogue-count]');
    const selectVisible = quotePicker.querySelector('[data-select-visible]');
    const pagination = quotePicker.querySelector('[data-catalogue-pagination]');
    const previous = pagination.querySelector('[data-category-previous]');
    const next = pagination.querySelector('[data-category-next]');
    const pageSize = 6;
    let addableCategories = [];
    let page = 0;

    quotePicker.querySelector('[data-catalogue-toolbar]').hidden = false;
    quotePicker.querySelector('[data-catalogue-footer]').hidden = false;
    function filterCategories() {
        const query = categorySearch.value.trim().toLocaleLowerCase();
        const selectedOnly = selectionFilter.getAttribute('aria-pressed') === 'true';
        const types = (activeOption.dataset.categoryTypes || '').split(' ').filter(Boolean);
        const categoryKey = activeOption.dataset.categoryKey;
        const matches = categoryInputs.filter((input, index) => {
            const card = categoryCards[index];
            const name = card.querySelector('[data-category-name]').textContent;
            const searchable = [name, card.dataset.categoryExamples].join(' ').toLocaleLowerCase();
            const matchesLens = !types.length || types.includes(card.dataset.categoryArt);
            return matchesLens && (!categoryKey || input.value === categoryKey) && searchable.includes(query) && (!selectedOnly || input.checked);
        });
        const pageCount = Math.max(1, Math.ceil(matches.length / pageSize));
        page = Math.min(page, pageCount - 1);
        const start = page * pageSize;
        const visible = matches.slice(start, start + pageSize);
        const visibleInputs = new Set(visible);
        categoryCards.forEach((card, index) => { card.hidden = !visibleInputs.has(categoryInputs[index]); });
        visibleCount.textContent = matches.length ? visibleCount.dataset.rangeLabel
            .replace(':first', categoryNumbers.format(start + 1))
            .replace(':last', categoryNumbers.format(start + visible.length))
            .replace(':total', categoryNumbers.format(matches.length)) : visibleCount.dataset.emptyLabel;
        pagination.hidden = pageCount === 1;
        previous.setAttribute('aria-disabled', String(page === 0));
        next.setAttribute('aria-disabled', String(page === pageCount - 1));
        addableCategories = visible.filter((input) => !input.checked);
        const overLimit = categoryInputs.filter((input) => input.checked).length + addableCategories.length > 40;
        selectVisible.hidden = (!types.length && !categoryKey) || addableCategories.length === 0;
        selectVisible.disabled = overLimit;
        selectVisible.querySelector('span').textContent = overLimit ? selectVisible.dataset.limitLabel : selectVisible.dataset.addLabel;
    }
    function resetCategoryPage() {
        page = 0;
        filterCategories();
    }
    [[previous, -1], [next, 1]].forEach(([button, direction]) => {
        button.addEventListener('click', () => {
            if (button.getAttribute('aria-disabled') === 'true') return;
            page += direction;
            filterCategories();
        });
    });
    function filterDropdownOptions() {
        const query = dropdownSearch.value.trim().toLocaleLowerCase();
        dropdownOptions.forEach((option) => {
            option.hidden = !option.textContent.toLocaleLowerCase().includes(query);
        });
        dropdownEmpty.hidden = dropdownOptions.some((option) => !option.hidden);
    }
    function chooseCategoryOption(option) {
        activeOption.setAttribute('aria-pressed', 'false');
        activeOption = option;
        activeOption.setAttribute('aria-pressed', 'true');
        dropdownLabel.textContent = option.textContent.trim();
        categoryDropdown.open = false;
        dropdownTrigger.focus();
        resetCategoryPage();
    }
    dropdownOptions.forEach((option) => option.addEventListener('click', () => chooseCategoryOption(option)));
    dropdownSearch.addEventListener('input', filterDropdownOptions);
    dropdownSearch.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== 'ArrowDown') return;
        event.preventDefault();
        const firstMatch = dropdownOptions.find((option) => !option.hidden);
        if (!firstMatch) return;
        if (event.key === 'Enter') chooseCategoryOption(firstMatch);
        else firstMatch.focus();
    });
    categoryDropdown.addEventListener('toggle', () => {
        if (!categoryDropdown.open) return;
        dropdownSearch.value = '';
        filterDropdownOptions();
        dropdownSearch.focus();
    });
    categoryDropdown.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !categoryDropdown.open) return;
        event.preventDefault();
        categoryDropdown.open = false;
        dropdownTrigger.focus();
    });
    document.addEventListener('click', (event) => {
        if (!categoryDropdown.contains(event.target)) categoryDropdown.open = false;
    });
    selectVisible.addEventListener('click', () => {
        addableCategories.forEach((input) => { input.checked = true; });
        updateQuoteSelection();
        dropdownTrigger.focus();
    });
    categorySearch.addEventListener('input', resetCategoryPage);
    selectionFilter.addEventListener('click', () => {
        selectionFilter.setAttribute('aria-pressed', String(selectionFilter.getAttribute('aria-pressed') !== 'true'));
        resetCategoryPage();
    });

    function updateQuoteSelection() {
        const selected = categoryInputs.filter((input) => input.checked);
        quoteCount.textContent = quoteCount.dataset.countLabel.replace(':count', categoryNumbers.format(selected.length));
        shortcutCount.textContent = quoteCount.textContent;
        shortcut.hidden = selected.length === 0;
        selection.replaceChildren(...selected.map((input) => {
            const item = document.createElement('li');
            const name = input.closest('label').querySelector('[data-category-name]').textContent.trim();
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.setAttribute('aria-label', selection.dataset.removeLabel.replace(':category', () => name));
            remove.addEventListener('click', () => {
                input.checked = false;
                updateQuoteSelection();
                quotePicker.querySelector('.mawrid-brief-submit').focus({ preventScroll: true });
            });
            item.append(name, remove);
            return item;
        }));
        selection.hidden = selected.length === 0;
        emptyQuote.hidden = selected.length > 0;
        filterCategories();
    }

    categoryInputs.forEach((input) => input.addEventListener('change', updateQuoteSelection));
    quotePicker.addEventListener('quote:list-restored', updateQuoteSelection);
    window.addEventListener('pageshow', updateQuoteSelection);
    updateQuoteSelection();
}

const categoryDialog = document.querySelector('[data-category-dialog]');
if (categoryDialog && typeof categoryDialog.showModal === 'function') {
    const photo = categoryDialog.querySelector('[data-category-dialog-photo]');
    const title = categoryDialog.querySelector('h2');
    const examples = categoryDialog.querySelector('[data-category-dialog-examples]');
    const close = categoryDialog.querySelector('[data-category-preview-close]');
    document.querySelectorAll('[data-category-preview]').forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', () => {
            const tile = button.closest('.mawrid-category-tile');
            const artwork = tile.querySelector('.mawrid-category-image').cloneNode(true);
            photo.replaceChildren(artwork);
            title.textContent = tile.querySelector('[data-category-name]').textContent.trim();
            examples.textContent = tile.dataset.categoryExamples;
            categoryDialog.showModal();
        });
    });
    close.addEventListener('click', () => categoryDialog.close());
    categoryDialog.addEventListener('click', (event) => {
        if (event.target === categoryDialog) categoryDialog.close();
    });
}

const inquiryNav = document.querySelector('[data-inquiry-nav]');
if (inquiryNav && window.history.replaceState) {
    const slot = document.querySelector('#mawrid-inquiry-slot');
    const panels = new Map();
    const current = slot.querySelector('[data-inquiry-panel]');
    panels.set(current.dataset.inquiryPanel, current);

    document.querySelectorAll('[data-inquiry-template]').forEach((template) => {
        panels.set(template.dataset.inquiryTemplate, template.content.firstElementChild);
    });

    inquiryNav.addEventListener('click', (event) => {
        const link = event.target.closest('[data-inquiry-choice]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const panel = panels.get(link.dataset.inquiryChoice);
        if (!panel) return;

        event.preventDefault();
        if (slot.firstElementChild === panel) return;

        slot.replaceChildren(panel);
        inquiryNav.querySelector('[aria-current]')?.removeAttribute('aria-current');
        link.setAttribute('aria-current', 'true');

        if (!inquiryNav.hasAttribute('data-home-inquiry')) {
            const url = new URL(link.href);
            window.history.replaceState(window.history.state, '', url);
            navigation.querySelectorAll('nav a').forEach((item) => {
                if (new URL(item.href).pathname === url.pathname) {
                    item.setAttribute('aria-current', 'page');
                } else {
                    item.removeAttribute('aria-current');
                }
            });
            document.querySelectorAll('.language-switcher input[name="return_to"]').forEach((input) => {
                input.value = url.pathname + url.search;
            });
        }
        panel.querySelector('h3').focus({ preventScroll: true });
    });
}

const buyingList = document.querySelector('[data-buying-list]');
if (buyingList) {
    const importButton = buyingList.querySelector('[data-import-button]');
    const fileField = buyingList.querySelector('[data-import-file]');
    const status = buyingList.querySelector('[data-import-status]');
    const message = buyingList.querySelector('textarea');
    const starters = document.querySelector('[data-quote-starters]');
    let importSequence = 0;

    if (starters) {
        starters.hidden = false;
        starters.addEventListener('click', (event) => {
            const button = event.target.closest('[data-starter-list]');
            if (!button) return;

            const existing = new Set(message.value.split(/\r?\n/).map((line) => line.trim()));
            const additions = button.dataset.starterList.split('\n').filter((line) => !existing.has(line));
            const updated = [message.value.trimEnd(), ...additions].filter(Boolean).join('\n');
            if (updated.length > message.maxLength) {
                status.textContent = status.dataset.tooLong;
                return;
            }

            importSequence++;
            message.value = updated;
            status.textContent = additions.length ? status.dataset.starterAdded : status.dataset.starterPresent;
            message.focus();
            message.setSelectionRange(message.value.length, message.value.length);
        });
    }

    importButton.hidden = false;
    message.addEventListener('input', () => { importSequence++; });
    importButton.addEventListener('click', () => fileField.click());
    fileField.addEventListener('change', async () => {
        const file = fileField.files[0];
        if (!file) return;
        fileField.value = '';
        const sequence = ++importSequence;

        if (!/\.(csv|txt)$/i.test(file.name)) {
            status.textContent = status.dataset.invalid;
            return;
        }

        if (file.size > message.maxLength * 4) {
            status.textContent = status.dataset.tooLong;
            return;
        }

        try {
            const text = (await file.text()).replace(/\r\n?/g, '\n').trim();
            if (sequence !== importSequence) return;
            if (!text || text.includes('\0') || text.includes('\uFFFD')) {
                status.textContent = status.dataset.unreadable;
            } else if (text.length > message.maxLength) {
                status.textContent = status.dataset.tooLong;
            } else {
                message.value = text;
                status.textContent = status.dataset.success;
            }
        } catch {
            if (sequence === importSequence) status.textContent = status.dataset.unreadable;
        }
    });
}

const savedList = document.querySelector('[data-saved-list]');
if (savedList) {
    const storageKey = 'mawrid.buying-list.v1';
    const form = savedList.closest('form');
    const editor = form.querySelector('#purchase-list');
    const categories = [...form.querySelectorAll('input[name="categories[]"]')];
    const preview = savedList.querySelector('[data-saved-preview]');
    const previewText = savedList.querySelector('[data-saved-preview-text]');
    const status = savedList.querySelector('[data-saved-status]');

    function readList() {
        const draft = JSON.parse(localStorage.getItem(storageKey) || 'null');
        if (typeof draft?.items !== 'string' || !Array.isArray(draft.categories)) return null;
        return draft;
    }

    function showSavedList(draft) {
        preview.hidden = !draft;
        previewText.textContent = draft ? [
            ...categories.filter((input) => draft.categories.includes(input.value))
                .map((input) => input.closest('label').querySelector('[data-category-name]').textContent.trim()),
            ...draft.items.split(/\r?\n/).filter((line) => line.trim()),
        ].join(' · ') : '';
    }

    function restoreList(draft) {
        if (!draft) {
            showSavedList(null);
            return;
        }
        const lines = new Set(editor.value.split(/\r?\n/).map((line) => line.trim()));
        const additions = [];
        draft.items.split(/\r?\n/).forEach((line) => {
            const item = line.trim();
            if (!item || lines.has(item)) return;
            lines.add(item);
            additions.push(item);
        });
        const items = additions.length ? [editor.value.trimEnd(), ...additions].filter(Boolean).join('\n') : editor.value;
        const selected = categories.filter((input) => input.checked || draft.categories.includes(input.value));
        if (items.length > editor.maxLength || selected.length > 40) {
            status.textContent = savedList.dataset.overLimit;
            return;
        }
        editor.value = items;
        editor.dispatchEvent(new Event('input', { bubbles: true }));
        selected.forEach((input) => { input.checked = true; });
        form.dispatchEvent(new Event('quote:list-restored'));
        status.textContent = savedList.dataset.restored;
    }

    savedList.hidden = false;
    try {
        const draft = readList();
        showSavedList(draft);
        if (draft && savedList.hasAttribute('data-resume-list')) {
            restoreList(draft);
            const url = new URL(window.location.href);
            url.searchParams.delete('resume');
            window.history.replaceState(window.history.state, '', url);
        }
    } catch {
        status.textContent = savedList.dataset.unavailable;
    }

    savedList.addEventListener('click', (event) => {
        const action = event.target.closest('button');
        if (!action) return;

        try {
            if (action.hasAttribute('data-save-list')) {
                const draft = {
                    items: editor.value.trim(),
                    categories: categories.filter((input) => input.checked).map((input) => input.value),
                };
                if (!draft.items && !draft.categories.length) {
                    status.textContent = savedList.dataset.empty;
                    return;
                }
                if (draft.categories.length > 40) {
                    status.textContent = savedList.dataset.overLimit;
                    return;
                }
                localStorage.setItem(storageKey, JSON.stringify(draft));
                showSavedList(draft);
                status.textContent = savedList.dataset.saved;
                if (savedList.dataset.registerUrl) window.location.assign(savedList.dataset.registerUrl);
            } else if (action.hasAttribute('data-restore-list')) {
                restoreList(readList());
            } else if (action.hasAttribute('data-remove-list')) {
                localStorage.removeItem(storageKey);
                showSavedList(null);
                savedList.querySelector('[data-save-list]').focus();
                status.textContent = savedList.dataset.removed;
            }
        } catch {
            status.textContent = savedList.dataset.unavailable;
        }
    });
}

const quoteReview = document.querySelector('[data-quote-review]');
if (quoteReview && typeof quoteReview.showModal === 'function') {
    const form = quoteReview.closest('form');
    const editor = form.querySelector('#purchase-list');
    const requirements = quoteReview.querySelector('textarea');
    const contactFields = quoteReview.querySelector('[data-review-fields]');
    const sendQuote = quoteReview.querySelector('[data-send-quote]');
    const reviewButton = form.querySelector('[data-review-quote]');

    function openQuoteReview() {
        const categories = quoteReview.querySelector('[data-review-categories]');
        categories.replaceChildren(...[...form.querySelectorAll('input[name="categories[]"]:checked')].map((input) => {
            const item = document.createElement('li');
            item.textContent = input.closest('label').querySelector('[data-category-name]').textContent.trim();
            return item;
        }));
        categories.hidden = categories.childElementCount === 0;
        categories.parentElement.hidden = categories.hidden;
        requirements.value = editor.value;
        contactFields.disabled = false;
        quoteReview.showModal();
    }

    form.addEventListener('submit', (event) => {
        if (event.submitter === sendQuote) return;
        event.preventDefault();

        if (quoteReview.open) {
            form.requestSubmit(sendQuote);
        } else {
            openQuoteReview();
        }
    });
    quoteReview.querySelectorAll('[data-close-quote]').forEach((button) => {
        button.addEventListener('click', () => quoteReview.close());
    });
    quoteReview.addEventListener('close', () => {
        editor.value = requirements.value;
        contactFields.disabled = true;
        reviewButton.focus();
    });
    if (quoteReview.hasAttribute('data-reopen')) openQuoteReview();
}

const industryContact = document.querySelector('[data-industry-contact]');
if (industryContact) {
    const context = industryContact.querySelector('[data-industry-context]');
    const contextLabel = industryContact.querySelector('[data-industry-context-label]');
    const clear = industryContact.querySelector('[data-industry-context-clear]');
    const heading = industryContact.querySelector('h2');
    const contactCard = industryContact.querySelector('.mawrid-industry-contact-form');
    const contactForm = industryContact.querySelector('form');
    const operationInput = contactForm.elements.namedItem('operation');
    const drawer = document.querySelector('[data-industry-drawer]');
    const drawerHeading = drawer.querySelector('h2');
    const drawerBody = drawer.querySelector('[data-industry-drawer-body]');
    const receipt = drawer.querySelector('[data-inquiry-receipt]');
    const drawerAction = drawer.querySelector('[data-industry-drawer-action]');
    const scrollArea = drawer.querySelector('[data-industry-drawer-scroll]');
    const drawerOnly = industryContact === drawer;
    let opener;

    const drawerContexts = drawer.querySelectorAll('[data-drawer-context]');
    const supplyOptions = drawer.querySelectorAll('[data-supply-operation]');

    function updateDrawerContext() {
        const operation = contactForm.querySelector('input[name="operation"]:checked');
        if (!operation) return;

        drawer.style.setProperty('--drawer-art', `url(${JSON.stringify(operation.dataset.drawerArt)})`);
        drawerContexts.forEach((label) => {
            label.hidden = label.dataset.drawerContext !== operation.value;
        });
        supplyOptions.forEach((label) => {
            label.hidden = Boolean(operation.value) && label.dataset.supplyOperation !== operation.value
                && !label.querySelector('input').checked;
        });
    }

    function openDrawer(trigger) {
        if (drawer.open) return;
        opener = trigger;
        if (drawerOnly && trigger && receipt) {
            receipt.hidden = true;
            contactForm.hidden = false;
            if (drawerAction) drawerAction.hidden = false;
        }
        if (!drawerOnly) {
            drawerBody.append(contactCard);
            contactForm.setAttribute('aria-labelledby', drawerHeading.id);
        }
        if (drawerOnly) updateDrawerContext();
        drawer.showModal();
        drawer.scrollTop = 0;
        if (scrollArea) scrollArea.scrollTop = 0;
        const focusTarget = receipt && !receipt.hidden ? receipt.querySelector('[data-inquiry-receipt-heading]') : drawerHeading;
        focusTarget.focus({ preventScroll: true });
    }

    function setOperation(key, label) {
        operationInput.value = key;
        if (drawerOnly) return;
        contextLabel.textContent = label;
        context.hidden = !key;

        const url = new URL(window.location.href);
        if (key) url.searchParams.set('operation', key);
        else url.searchParams.delete('operation');
        window.history.replaceState(window.history.state, '', url);
    }

    if (clear) {
        clear.hidden = false;
        clear.addEventListener('click', () => {
            setOperation('', '');
            (drawer.open ? drawerHeading : heading).focus({ preventScroll: true });
        });
    }
    document.querySelectorAll('[data-industry-contact-open]').forEach((link) => {
        if (typeof drawer.showModal !== 'function') return;
        link.setAttribute('aria-haspopup', 'dialog');
        link.addEventListener('click', (event) => {
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (link.dataset.industryOperation) {
                setOperation(link.dataset.industryOperation, link.dataset.operationLabel);
            }
            openDrawer(link);
        });
    });
    drawer.querySelectorAll('[data-industry-drawer-close]').forEach((button) => {
        button.addEventListener('click', () => drawer.close());
    });
    drawer.addEventListener('click', (event) => {
        const bounds = drawer.getBoundingClientRect();
        if (event.target === drawer &&
            (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom)) {
            drawer.close();
        }
    });
    drawer.addEventListener('close', () => {
        if (!drawerOnly) {
            industryContact.append(contactCard);
            contactForm.setAttribute('aria-labelledby', heading.id);
        } else if (window.location.hash === '#lets-talk') {
            const url = new URL(window.location.href);
            url.hash = '';
            window.history.replaceState(window.history.state, '', url);
        }
        opener?.focus({ preventScroll: true });
    });
    if (drawerOnly && typeof drawer.showModal === 'function') {
        contactForm.addEventListener('change', (event) => {
            if (event.target.matches('input[name="operation"], input[name="supplies[]"]')) updateDrawerContext();
        });
        const openFromHash = () => {
            if (window.location.hash === '#lets-talk') openDrawer();
        };
        window.addEventListener('hashchange', openFromHash);
        if (drawer.hasAttribute('data-industry-feedback')) openDrawer();
        else openFromHash();
    }
}

for (const buyingGuides of document.querySelectorAll('[data-buying-guides]')) {
    const tabList = buyingGuides.querySelector('[data-guide-tabs]');
    const tabs = [...tabList.querySelectorAll('[data-guide-tab]')];
    const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));
    const rtl = document.documentElement.dir === 'rtl';

    function showGuide(index) {
        tabs.forEach((tab, position) => {
            const active = position === index;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            panels[position].hidden = !active;
        });
    }

    tabList.setAttribute('role', 'tablist');
    tabs.forEach((tab, index) => {
        tab.setAttribute('role', 'tab');
        panels[index].setAttribute('role', 'tabpanel');
        panels[index].setAttribute('aria-labelledby', tab.id);
        tab.addEventListener('click', () => showGuide(index));
        tab.addEventListener('keydown', (event) => {
            let next;
            if (event.key === 'Home') next = 0;
            if (event.key === 'End') next = tabs.length - 1;
            if (event.key === 'ArrowRight') next = (index + (rtl ? -1 : 1) + tabs.length) % tabs.length;
            if (event.key === 'ArrowLeft') next = (index + (rtl ? 1 : -1) + tabs.length) % tabs.length;
            if (next === undefined) return;
            event.preventDefault();
            showGuide(next);
            tabs[next].focus();
        });
    });
    const initial = panels.findIndex((panel) => panel.id === buyingGuides.dataset.initialGuide);
    showGuide(Math.max(0, initial));
    tabList.hidden = false;
}

const mobileTrial = document.querySelector('[data-mobile-trial]');

if (mobileTrial && 'IntersectionObserver' in window) {
    const pricingHero = document.querySelector('[data-pricing-hero]');
    const pricingClose = document.querySelector('[data-pricing-close]');
    const mobileViewport = window.matchMedia('(max-width: 700px)');

    function updateMobileTrial() {
        const pastPlans = pricingHero.getBoundingClientRect().bottom <= 0;
        const beforeClosing = pricingClose.getBoundingClientRect().top > document.documentElement.clientHeight;
        const focused = mobileTrial.contains(document.activeElement);
        mobileTrial.hidden = !mobileViewport.matches || (!focused && (!pastPlans || !beforeClosing));
    }

    const trialObserver = new IntersectionObserver(updateMobileTrial);
    trialObserver.observe(pricingHero);
    trialObserver.observe(pricingClose);
    mobileViewport.addEventListener('change', updateMobileTrial);
    mobileTrial.addEventListener('focusout', () => requestAnimationFrame(updateMobileTrial));
}
