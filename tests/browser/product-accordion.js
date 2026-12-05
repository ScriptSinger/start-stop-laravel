// Выполняется Playwright MCP через browser_run_code_unsafe с filename этого файла.
// Для проверки нужен локальный сайт с товарами в каталоге.
async (page) => {
    await page.setViewportSize({width: 375, height: 667});
    await page.goto('http://localhost/category/akkumulyatori', {waitUntil: 'domcontentloaded'});
    const products = await page.locator('.product-thumb__name').evaluateAll((links) => links.map((link) => link.href));
    if (!products.length) throw new Error('В локальном каталоге нет товаров для проверки.');

    await page.goto(products[0], {waitUntil: 'domcontentloaded'});
    const pickup = page.locator('#toggle-pickup');
    const target = page.locator('#toggle-question');
    await pickup.waitFor({state: 'visible'});
    await target.waitFor({state: 'attached'});
    if (await pickup.getAttribute('aria-expanded') !== 'true') await pickup.click();
    await target.evaluate((button) => {
        button.scrollIntoView({block: 'end', behavior: 'instant'});
        button.focus({preventScroll: true});
    });
    await target.press('Enter');
    await page.waitForTimeout(1200);

    const result = await target.evaluate((button) => {
        const bounds = button.getBoundingClientRect();
        const navigation = document.querySelector('.mobile-navigation')?.getBoundingClientRect();
        return {
            expanded: button.getAttribute('aria-expanded') === 'true',
            focused: document.activeElement === button,
            visible: bounds.top >= -1 && bounds.bottom <= (navigation?.height ? navigation.top : innerHeight) + 1,
            panelVisible: document.getElementById(button.getAttribute('aria-controls'))?.classList.contains('active'),
        };
    });
    if (!Object.values(result).every(Boolean)) throw new Error(`Аккордеон: ${JSON.stringify(result)}`);

    await page.evaluate(() => {
        document.querySelector('#toggle-pickup').click();
        document.querySelector('#toggle-warranty').click();
        document.querySelector('#toggle-question').click();
    });
    await page.waitForTimeout(600);
    if (await target.getAttribute('aria-expanded') !== 'true') throw new Error('Быстрое переключение изменило последний выбранный раздел');
    await pickup.click();
    await target.evaluate((button) => button.click());
    await page.setViewportSize({width: 1024, height: 768});
    await page.waitForTimeout(500);
    if (await page.locator('#label-question').getAttribute('aria-selected') !== 'true') throw new Error('Выбранный раздел потерян при смене размера');

    await page.emulateMedia({reducedMotion: 'reduce'});
    await page.setViewportSize({width: 320, height: 667});
    await page.goto(products[0], {waitUntil: 'domcontentloaded'});
    const reducedTarget = page.locator('#toggle-description').or(page.locator('#toggle-warranty')).first();
    await reducedTarget.scrollIntoViewIfNeeded();
    await reducedTarget.click();
    await page.waitForTimeout(100);
    const reduced = await reducedTarget.evaluate((button) => {
        const bounds = button.getBoundingClientRect();
        const navigation = document.querySelector('.mobile-navigation')?.getBoundingClientRect();
        return button.getAttribute('aria-expanded') === 'true'
            && bounds.top >= -1
            && bounds.bottom <= (navigation?.height ? navigation.top : innerHeight) + 1;
    });
    await page.emulateMedia({reducedMotion: 'no-preference'});
    if (!reduced) throw new Error('Аккордеон ушёл за экран при отключённой анимации');
    return {...result, reducedMotionVisible: reduced};
}
