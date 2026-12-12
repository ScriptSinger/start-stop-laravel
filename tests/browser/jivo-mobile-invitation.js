// Проверяет правило Jivo на карточке товара с чистой сессией.
async (page) => {
    const context = await page.context().browser().newContext({
        viewport: {width: 390, height: 844}, isMobile: true, hasTouch: true,
        userAgent: 'Mozilla/5.0 (Linux; Android 12; Pixel 5) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36',
    });
    try {
        const mobile = await context.newPage();
        await mobile.goto('http://localhost/catalog/ursa-blue-60-ah-p-p', {waitUntil: 'domcontentloaded'});
        const close = mobile.locator('jdiv[class*="closeBox__"]:visible').first();
        await close.waitFor({state: 'visible', timeout: 60000});
        await close.tap();
        await mobile.waitForFunction(() => document.documentElement.classList.contains('jivo-chat-minimized'));
        await mobile.reload({waitUntil: 'domcontentloaded'});
        await mobile.waitForFunction(() => window.jivo_api);
        if (await close.isVisible()) throw new Error('Чат открылся повторно');
        await mobile.locator('[data-chat-open]').tap();
        await mobile.waitForFunction(() => document.documentElement.classList.contains('jivo-chat-open'));
        return {openedAutomatically: true, dismissedByTouch: true, manualOpen: true};
    } finally {
        await context.close();
    }
}
