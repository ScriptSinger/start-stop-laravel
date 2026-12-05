// Выполняется Playwright MCP через browser_run_code_unsafe с filename этого файла.
async (page) => {
    await page.setViewportSize({width: 375, height: 667});
    await page.goto('http://localhost/', {waitUntil: 'domcontentloaded'});
    const opener = page.locator('[data-mobile-menu-open]');
    const panel = page.locator('#mobile-catalog-menu');
    if (!await panel.evaluate((element) => element.inert)) throw new Error('Закрытое меню доступно для фокуса');
    await opener.click();
    if (await opener.getAttribute('aria-expanded') !== 'true') throw new Error('Состояние кнопки не обновилось');
    if (!await page.getByRole('button', {name: 'Закрыть меню'}).evaluate((element) => element === document.activeElement)) throw new Error('Фокус не перемещён в меню');
    const links = await panel.locator('.mobile-site-menu a').allTextContents();
    if (!links.includes('Доставка и оплата') || !links.includes('Контакты')) throw new Error('В меню отсутствуют разделы сайта');
    await page.keyboard.press('Escape');
    if (!await opener.evaluate((element) => element === document.activeElement)) throw new Error('Фокус не вернулся к кнопке');
    if (!await panel.evaluate((element) => element.inert)) throw new Error('Меню не закрылось');
    await opener.click();
    await page.setViewportSize({width: 1200, height: 800});
    if (await panel.evaluate((element) => element.inert || element.classList.contains('show') || document.body.classList.contains('scroll-disabled'))) throw new Error('Состояние меню не сброшено при смене ширины');
    return {keyboard: true, navigation: true, resize: true};
}
