// Проверяет правило Jivo на карточке товара с чистой сессией и оператором онлайн.
async (page) => {
    const context = await page.context().browser().newContext({
        viewport: {width: 390, height: 844}, isMobile: true, hasTouch: true,
        userAgent: 'Mozilla/5.0 (Linux; Android 12; Pixel 5) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36',
    });
    try {
        const mobile = await context.newPage();
        await mobile.goto('http://localhost/catalog/ursa-blue-60-ah-p-p', {waitUntil: 'domcontentloaded'});
        const invitation = mobile.locator('.__jivoMobileButton [class*="container__"][class*="__show__"]');
        await invitation.waitFor({state: 'visible', timeout: 60000});
        if (!(await invitation.innerText()).trim()) throw new Error('В приглашении нет текста');
        const box = await invitation.boundingBox();
        const nav = await mobile.locator('.mobile-navigation').boundingBox();
        if (!box || !nav || box.x < 0 || box.y < 0 || box.x + box.width > 390 || box.y + box.height > nav.y) {
            throw new Error('Приглашение выходит за экран или перекрывает нижнее меню');
        }
        await invitation.locator('[class*="close__"]').tap();
        await invitation.waitFor({state: 'hidden'});
        await mobile.locator('[data-chat-open]').tap();
        await mobile.waitForFunction(() => document.documentElement.classList.contains('jivo-chat-open'));
        return {invitationVisible: true, dismissedByTouch: true, manualOpen: true};
    } finally {
        await context.close();
    }
}
