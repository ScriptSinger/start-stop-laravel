// Проверка независимости виджета от навигации и уведомлений магазина.
async (page) => {
    const widgetUrl = 'https://code.jivo.ru/widget/**';
    let requests = 0;
    const widget = (route) => {
        requests++;
        return route.fulfill({contentType: 'application/javascript', body: `
            const button = document.createElement('jdiv');
            button.className = '__jivoMobileButton';
            button.textContent = 'Jivo';
            button.style.cssText = 'position:fixed;inset:auto 10px 10px auto;z-index:200000';
            document.body.append(button);
        `});
    };
    await page.route(widgetUrl, widget);
    try {
        await page.setViewportSize({width: 375, height: 667});
        await page.goto('http://localhost/', {waitUntil: 'domcontentloaded'});
        const launcher = page.locator('.__jivoMobileButton');
        await launcher.waitFor({state: 'visible'});
        await page.locator('[data-mobile-menu-open]').click();
        await launcher.click({trial: true});
        await page.keyboard.press('Escape');
        await page.setViewportSize({width: 1440, height: 900});
        await launcher.click({trial: true});
        if (requests !== 1) throw new Error('Виджет должен загрузиться один раз');
        return {requests};
    } finally {
        await page.unroute(widgetUrl, widget);
    }
}
