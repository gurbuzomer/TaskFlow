window.reorderStart = function (event, commit) {
    if (event.button !== 0 || window.__reorder) {
        return;
    }

    const handle = event.currentTarget;
    const item = handle.closest('[data-reorder-item]');
    const homeList = item?.closest('[data-reorder-list]');

    if (! item || ! homeList) {
        return;
    }

    event.preventDefault();

    const kind = homeList.dataset.reorderKind;
    const customHome = homeList.dataset.reorderMode === 'custom';
    const preview = item.tagName === 'TR' ? item : (item.querySelector('.task-row') || item);
    const rect = preview.getBoundingClientRect();
    const gap = Math.max(item.getBoundingClientRect().height, 28);
    const startX = event.clientX;
    const startY = event.clientY;
    let lastX = startX;
    let lastY = startY;
    let moved = false;
    let activeList = homeList;
    let frame = 0;

    const homeBefore = nextReorderId(item.nextElementSibling);
    const placeholder = makePlaceholder(item, gap);
    const float = makeFloat(item, preview, rect);
    const restoreTable = loosenTable(homeList);

    if (customHome) {
        homeList.insertBefore(placeholder, item);
        item.classList.add('reorder-origin');
    } else {
        item.classList.add('reorder-source');
    }

    document.body.appendChild(float);
    document.body.classList.add('is-reordering-page');
    window.__reorder = true;

    const swallow = (click) => {
        click.preventDefault();
        click.stopPropagation();
        handle.removeEventListener('click', swallow, true);
    };
    handle.addEventListener('click', swallow, true);

    const finish = (commitChange) => {
        if (! window.__reorder) {
            return;
        }

        window.__reorder = false;
        cancelAnimationFrame(frame);
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onCancel);
        window.removeEventListener('keydown', onKey);

        const list = placeholder.parentElement || activeList;
        const before = list?.dataset.reorderMode === 'custom'
            ? nextReorderId(placeholder.nextElementSibling)
            : null;
        const sameSpot = ! list || (list === homeList && (list.dataset.reorderMode !== 'custom' || before === homeBefore));
        const shouldCommit = commitChange && moved && ! sameSpot;

        item.classList.remove('reorder-origin', 'reorder-source');

        if (shouldCommit && placeholder.isConnected) {
            list.insertBefore(item, placeholder);
        }

        placeholder.remove();
        float.remove();
        restoreTable();
        document.body.classList.remove('is-reordering-page');
        document.querySelectorAll('[data-reorder-list].is-reorder-target').forEach((node) => {
            node.classList.remove('is-reorder-target');
        });
        document.querySelectorAll('[data-reorder-item]').forEach((node) => {
            node.getAnimations?.().forEach((animation) => animation.cancel());
        });

        if (shouldCommit) {
            commit(before, list.dataset.reorderId || null);
        }
    };

    const onMove = (pointer) => {
        lastX = pointer.clientX;
        lastY = pointer.clientY;

        if (Math.hypot(lastX - startX, lastY - startY) > 4) {
            moved = true;
        }

        if (pointer.cancelable) {
            pointer.preventDefault();
        }
    };

    const onUp = () => finish(true);
    const onCancel = () => finish(false);
    const onKey = (key) => {
        if (key.key === 'Escape') {
            key.preventDefault();
            finish(false);
        }
    };

    window.addEventListener('pointermove', onMove, { passive: false });
    window.addEventListener('pointerup', onUp);
    window.addEventListener('pointercancel', onCancel);
    window.addEventListener('keydown', onKey);

    const tick = () => {
        if (! window.__reorder) {
            return;
        }

        if (lastY < 72) {
            window.scrollBy(0, -16);
        } else if (lastY > window.innerHeight - 72) {
            window.scrollBy(0, 16);
        }

        const floatHeight = float.getBoundingClientRect().height || rect.height;
        const maxLeft = Math.max(8, window.innerWidth - rect.width - 8);
        const maxTop = Math.max(8, window.innerHeight - floatHeight - 8);
        float.style.left = `${Math.min(Math.max(8, rect.left + (lastX - startX)), maxLeft)}px`;
        float.style.top = `${Math.min(Math.max(8, rect.top + (lastY - startY) - 8), maxTop)}px`;

        const found = listUnder(lastX, lastY, kind);

        if (found) {
            activeList = found;
        }

        document.querySelectorAll(`[data-reorder-list][data-reorder-kind="${kind}"].is-reorder-target`).forEach((node) => {
            if (node !== activeList) {
                node.classList.remove('is-reorder-target');
            }
        });
        activeList.classList.add('is-reorder-target');

        const box = float.getBoundingClientRect();
        step(activeList, box.top + box.height / 2, placeholder, homeList);

        frame = requestAnimationFrame(tick);
    };

    frame = requestAnimationFrame(tick);
};

function listUnder(x, y, kind) {
    const el = document.elementFromPoint(x, y);

    if (! el) {
        return null;
    }

    const direct = el.closest(`[data-reorder-list][data-reorder-kind="${kind}"]`);

    if (direct && direct.offsetParent !== null) {
        return direct;
    }

    const nested = el.closest('.task-group')?.querySelector(`[data-reorder-list][data-reorder-kind="${kind}"]`);

    if (nested && nested.offsetParent !== null) {
        return nested;
    }

    return null;
}

function step(list, centerY, placeholder, homeList) {
    if (! list) {
        return;
    }

    if (list.dataset.reorderMode !== 'custom') {
        if (list === homeList) {
            placeholder.remove();

            return;
        }

        relocate(placeholder, list, () => {
            list.insertBefore(placeholder, endOf(list));
        });

        return;
    }

    relocate(placeholder, list, () => {
        if (placeholder.parentElement !== list) {
            list.insertBefore(placeholder, anchorAt(list, centerY) || endOf(list));
        }

        let guard = 0;

        while (guard++ < 40) {
            const next = nextSlot(placeholder);

            if (next && centerY > layoutMid(next)) {
                list.insertBefore(placeholder, nextSlot(next) || endOf(list));
                continue;
            }

            const prev = prevSlot(placeholder);

            if (prev && centerY < layoutMid(prev)) {
                list.insertBefore(placeholder, prev);
                continue;
            }

            break;
        }
    });
}

function relocate(placeholder, list, place) {
    const lists = new Set([placeholder.parentElement, list].filter(Boolean));
    const nodes = [];

    lists.forEach((node) => {
        node.querySelectorAll(':scope > [data-reorder-item]').forEach((row) => {
            if (! row.classList.contains('reorder-origin')) {
                nodes.push(row);
            }
        });
    });

    const first = new Map(nodes.map((row) => [row, row.getBoundingClientRect()]));
    const beforeParent = placeholder.parentElement;
    const beforeNext = placeholder.nextElementSibling;

    place();

    if (placeholder.parentElement === beforeParent && placeholder.nextElementSibling === beforeNext) {
        return;
    }

    nodes.forEach((row) => row.getAnimations?.().forEach((animation) => animation.cancel()));
    nodes.forEach((row) => {
        const dy = first.get(row).top - row.getBoundingClientRect().top;

        if (Math.abs(dy) < 1) {
            return;
        }

        row.animate(
            [{ transform: `translateY(${dy}px)` }, { transform: 'translateY(0)' }],
            { duration: 180, easing: 'cubic-bezier(0.2, 0, 0, 1)' },
        );
    });
}

function anchorAt(list, centerY) {
    for (const slot of slotsOf(list)) {
        if (centerY < layoutMid(slot)) {
            return slot;
        }
    }

    return null;
}

function endOf(list) {
    return list.querySelector(':scope > .task-group__end, :scope > .admin__end');
}

function layoutMid(node) {
    const rect = node.getBoundingClientRect();
    const value = getComputedStyle(node).transform;
    const shift = ! value || value === 'none' ? 0 : new DOMMatrix(value).m42;

    return rect.top - shift + rect.height / 2;
}

function slotsOf(list) {
    return [...list.querySelectorAll(':scope > [data-reorder-item]')].filter(isSlot);
}

function isSlot(node) {
    return !! (node?.dataset?.reorderId && ! node.hidden && ! node.classList.contains('reorder-origin'));
}

function nextSlot(node) {
    let next = node?.nextElementSibling;

    while (next && ! isSlot(next)) {
        next = next.nextElementSibling;
    }

    return next || null;
}

function prevSlot(node) {
    let prev = node?.previousElementSibling;

    while (prev && ! isSlot(prev)) {
        prev = prev.previousElementSibling;
    }

    return prev || null;
}

function nextReorderId(node) {
    while (node) {
        if (isSlot(node)) {
            return node.dataset.reorderId;
        }

        node = node.nextElementSibling;
    }

    return null;
}

function makePlaceholder(item, gap) {
    if (item.tagName === 'TR') {
        const row = document.createElement('tr');
        row.className = 'reorder-placeholder';
        const cell = document.createElement('td');
        cell.colSpan = item.children.length || 1;
        cell.style.height = `${gap}px`;
        row.appendChild(cell);

        return row;
    }

    const block = document.createElement('div');
    block.className = 'reorder-placeholder';
    block.style.height = `${gap}px`;

    return block;
}

function makeFloat(item, preview, rect) {
    let float;

    if (item.tagName === 'TR') {
        float = document.createElement('table');
        float.className = 'admin__table reorder-float';
        const body = document.createElement('tbody');
        const clone = item.cloneNode(true);
        strip(clone);
        [...clone.children].forEach((cell, index) => {
            cell.style.width = `${item.children[index].getBoundingClientRect().width}px`;
        });
        body.appendChild(clone);
        float.appendChild(body);
    } else {
        float = preview.cloneNode(true);
        strip(float);
        float.classList.add('reorder-float');
        const host = item.closest('.task-group');

        if (host) {
            const style = getComputedStyle(host);
            float.style.setProperty('--ts-cols', style.getPropertyValue('--ts-cols'));
            float.style.setProperty('--group-color', style.getPropertyValue('--group-color'));
        }
    }

    float.style.width = `${rect.width}px`;
    float.style.left = `${rect.left}px`;
    float.style.top = `${rect.top}px`;

    return float;
}

function strip(node) {
    [...node.attributes].forEach((attr) => {
        if (attr.name === 'id' || attr.name.startsWith('wire:') || attr.name.startsWith('x-')) {
            node.removeAttribute(attr.name);
        }
    });
    [...node.children].forEach(strip);
}

function loosenTable(list) {
    if (list.tagName !== 'TBODY') {
        return () => {};
    }

    const table = list.closest('table');
    const headers = [...table.querySelectorAll(':scope > thead th')];
    const widths = headers.map((cell) => cell.getBoundingClientRect().width);
    const tableWidth = table.getBoundingClientRect().width;

    headers.forEach((cell, index) => {
        cell.style.flex = `0 0 ${widths[index]}px`;
        cell.style.width = `${widths[index]}px`;
    });
    list.querySelectorAll(':scope > tr[data-reorder-item]').forEach((row) => {
        [...row.children].forEach((cell, index) => {
            if (! widths[index]) {
                return;
            }

            cell.style.flex = `0 0 ${widths[index]}px`;
            cell.style.width = `${widths[index]}px`;
        });
    });
    table.style.width = `${tableWidth}px`;
    table.classList.add('is-reordering');

    return () => {
        table.classList.remove('is-reordering');
        table.style.width = '';
        table.querySelectorAll('th, td').forEach((cell) => {
            cell.style.flex = '';
            cell.style.width = '';
        });
    };
}
