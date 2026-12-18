// Выполняется Playwright MCP через browser_run_code_unsafe с filename этого файла.
async (page) => {
    await page.setViewportSize({width: 375, height: 667});
    await page.goto('http://localhost/', {waitUntil: 'domcontentloaded'});
    const opener = page.locator('[data-mobile-menu-open]');
    const panel = page.locator('#mobile-catalog-menu');
    const navigation = page.locator('.mobile-navigation');
    const scrollDown = async () => {
        await page.evaluate(() => window.scrollTo({top: innerHeight * 2, behavior: 'instant'}));
        await page.waitForFunction(() => window.scrollY > innerHeight, null, {timeout: 3000});
        if ((await navigation.boundingBox())?.y !== 0) throw new Error('Панель навигации ушла за экран');
    };
    if ((await navigation.boundingBox()).y <= 0) throw new Error('Навигация перекрывает шапку до прокрутки');
    await scrollDown();
    const position = await page.evaluate(() => window.scrollY);
    if (!await panel.evaluate((element) => element.inert)) throw new Error('Закрытое меню доступно для фокуса');
    await opener.click();
    if (await opener.getAttribute('aria-expanded') !== 'true') throw new Error('Состояние кнопки не обновилось');
    if (!await page.getByRole('button', {name: 'Закрыть меню'}).evaluate((element) => element === document.activeElement)) throw new Error('Фокус не перемещён в меню');
    const links = await panel.locator('.mobile-site-menu a').allTextContents();
    if (!links.includes('Доставка и оплата') || !links.includes('Контакты')) throw new Error('В меню отсутствуют разделы сайта');
    await page.keyboard.press('Escape');
    if (await page.evaluate(() => window.scrollY) !== position) throw new Error('Закрытие меню изменило позицию страницы');
    if (!await opener.evaluate((element) => element === document.activeElement)) throw new Error('Фокус не вернулся к кнопке');
    if (!await panel.evaluate((element) => element.inert)) throw new Error('Меню не закрылось');
    await opener.click();
    await page.setViewportSize({width: 1200, height: 800});
    if (await navigation.isVisible()) throw new Error('Мобильная навигация видна на десктопе');
    if (await panel.evaluate((element) => element.inert || element.classList.contains('show') || document.body.classList.contains('scroll-disabled'))) throw new Error('Состояние меню не сброшено при смене ширины');
    await page.setViewportSize({width: 320, height: 640});
    await page.goto('http://localhost/category/akkumulyatori', {waitUntil: 'domcontentloaded'});
    await scrollDown();
    const filters = page.locator('.catalog-toolbar');
    const bar = await navigation.boundingBox();
    if (Math.abs((await filters.boundingBox()).y - bar.height) > 1) throw new Error('Фильтры не стыкуются с навигацией');
    await filters.locator('.catalog-toolbar__filters').click();
    await page.locator('.catalog-filter-panel.open').waitFor({state: 'visible', timeout: 3000});
    await page.keyboard.press('Escape');
    return {keyboard: true, navigation: true, resize: true, sticky: true, filters: true};
}
