/*
 * Housing 4 Raajje (H4R): the only script in the app. Every page still works without it:
 * the menu stays open, tables scroll sideways and the Print button stays hidden.
 * The matching styles are in the "Small screens" part of css/h4r.css.
 */

document.documentElement.classList.add('js');

// 1. Menu button: shows and hides the main menu on screens narrower than 900px.
//    Escape or a tap outside the menu closes it again.
const button = document.querySelector('.menu-btn');
const menu = document.getElementById('menu');
if (button && menu) {
    const setOpen = (open) => {
        menu.classList.toggle('is-open', open);
        button.setAttribute('aria-expanded', open);
    };
    button.addEventListener('click', () => setOpen(!menu.classList.contains('is-open')));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.classList.contains('is-open')) {
            setOpen(false);
            button.focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (menu.classList.contains('is-open') && !menu.contains(event.target) && !button.contains(event.target)) {
            setOpen(false);
        }
    });
}

// 2. Tables: copy each column name onto its cells, so a phone can show a row as a stacked list.
for (const table of document.querySelectorAll('.data-table')) {
    const heads = table.tHead ? [...table.tHead.rows[0].cells] : [];
    const names = heads.map((cell) => (cell.querySelector('.visually-hidden') ? '' : cell.textContent.trim()));
    for (const row of table.tBodies[0]?.rows ?? []) {
        if (row.cells.length !== names.length) continue; // "nothing here yet" rows span every column
        [...row.cells].forEach((cell, i) => { cell.dataset.label = names[i]; });
    }
}

// 3. Print buttons (leases): hidden until the script can make them work.
for (const print of document.querySelectorAll('.print-btn')) {
    print.hidden = false;
    print.addEventListener('click', () => window.print());
}
