// Проверяем, что уведомление о сравнении не перехватывает нажатия в штатном меню Jivo.
async (page) => {
    const context = await page.context().browser().newContext({
        viewport: {width: 375, height: 812}, isMobile: true, hasTouch: true,
        userAgent: 'Mozilla/5.0 (Linux; Android 12; Pixel 5) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36',
    });
    try {
        const mobile = await context.newPage();
        await mobile.goto('http://localhost/', {waitUntil: 'domcontentloaded'});
        await mobile.evaluate(() => Alpine.store('alerts').showSnackbar('В сравнении: 4', '/compare-products'));
        const launcher = mobile.locator('.__jivoMobileButton').first();
        await launcher.tap({timeout: 20000});
        const cancel = mobile.getByText('Отмена', {exact: true});
        const dialog = mobile.locator('jdiv textarea:visible').first();
        await cancel.or(dialog).first().waitFor({state: 'visible', timeout: 10000});
        if (await cancel.isVisible()) {
            await mobile.getByText(/^(Оставить сообщение|Онлайн чат)$/).tap({trial: true, timeout: 3000});
            await cancel.tap();
        } else {
            await dialog.tap({trial: true, timeout: 3000});
            await mobile.locator('jdiv[class*="closeBox__"]:visible').first().tap();
        }
        await mobile.locator('.snackbar-stack button').tap({trial: true, timeout: 4000});
        return {nativeMenu: true, snackbarAccessible: true};
    } finally {
        await context.close();
    }
}
