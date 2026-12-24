async (page) => {
    const context = await page.context().browser().newContext({
        viewport: {width: 375, height: 812}, isMobile: true, hasTouch: true,
        userAgent: 'Mozilla/5.0 (Linux; Android 12; Pixel 5) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36',
    });
    try {
        const mobile = await context.newPage();
        await mobile.goto('https://start-stop.su/', {waitUntil: 'domcontentloaded'});
        await mobile.waitForFunction(() => window.Alpine?.store('alerts'));
        const launcher = mobile.locator('[data-layout] .launcher');
        await launcher.waitFor({state: 'visible'});
        await mobile.locator('[data-mobile-menu-open]').tap();
        await launcher.waitFor({state: 'hidden'});
        await mobile.getByRole('button', {name: 'Закрыть меню'}).tap();
        await mobile.evaluate(() => Alpine.store('alerts').showSnackbar('В сравнении: 4', '/compare-products'));
        await launcher.tap({trial: true, timeout: 10000});
        const button = await launcher.boundingBox();
        const snackbar = await mobile.locator('.snackbar-stack').boundingBox();
        if (button.y + button.height > snackbar.y) throw new Error('Чат перекрыл уведомление');
        await launcher.tap();
        await mobile.locator('.close-chat').tap();
        await mobile.locator('.snackbar-stack button').tap({trial: true, timeout: 4000});
        return {snackbarAccessible: true};
    } finally {
        await context.close();
    }
}
