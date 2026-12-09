// Реальный мобильный Jivo: нужен доступ к сети и локальному сайту.
async (page) => {
    const context = await page.context().browser().newContext({
        viewport: {width: 375, height: 812},
        isMobile: true,
        hasTouch: true,
        deviceScaleFactor: 1,
        userAgent: 'Mozilla/5.0 (Linux; Android 12; Pixel 5) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36',
    });
    const mobile = await context.newPage();
    try {
        await mobile.goto('http://localhost/', {waitUntil: 'domcontentloaded'});
        await mobile.evaluate(() => Alpine.store('alerts').showSnackbar('В сравнении: 4', '/compare-products'));
        const consultant = mobile.locator('[data-chat-open]');
        const cancel = mobile.getByText('Отмена', {exact: true});
        const message = mobile.getByText('Оставить сообщение', {exact: true});
        const snackbar = mobile.locator('.snackbar-stack');

        await mobile.waitForFunction(() => window.jivo_api);
        const offline = await mobile.evaluate(() => window.jivo_api.chatMode() === 'offline');
        if (offline) {
            await consultant.tap();
            await cancel.waitFor({timeout: 20000});
            if (await snackbar.evaluate((element) => getComputedStyle(element).visibility) !== 'hidden') throw new Error('Пилюля перекрывает меню Jivo');
            await cancel.tap();
            await mobile.waitForFunction(() => getComputedStyle(document.querySelector('.snackbar-stack')).visibility === 'visible');
        }

        await consultant.tap();
        if (offline) {
            await message.tap();
            await mobile.getByText('Отправьте нам сообщение').waitFor();
        } else {
            await mobile.locator('jdiv textarea:visible').first().waitFor();
        }
        if (await snackbar.evaluate((element) => getComputedStyle(element).visibility) !== 'hidden') throw new Error('Пилюля перекрывает диалог Jivo');
        await mobile.locator('jdiv[class*="closeBox__"]:visible').first().tap();
        if (await cancel.isVisible()) await cancel.tap();
        await mobile.waitForFunction(() => getComputedStyle(document.querySelector('.snackbar-stack')).visibility === 'visible', null, {timeout: 10000});

        return {mode: offline ? 'offline' : 'online', dialogCloseRestoresSnackbar: true};
    } finally {
        await context.close();
    }
}
