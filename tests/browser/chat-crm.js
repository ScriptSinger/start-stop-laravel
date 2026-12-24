async (page) => {
    const widgetUrl = 'https://chat.start-stop.su/widget.js';
    let requests = 0;
    const widget = (route) => {
        requests++;
        return route.fulfill({contentType: 'application/javascript', body: `
            const button = document.createElement('button');
            button.className = 'chat-crm-stub';
            button.textContent = document.currentScript.dataset.site;
            button.style.cssText = 'position:fixed;inset:auto 10px 10px auto;z-index:200000';
            document.body.append(button);
        `});
    };
    await page.route(widgetUrl, widget);
    try {
        await page.setViewportSize({width: 375, height: 667});
        await page.goto('https://start-stop.su/', {waitUntil: 'domcontentloaded'});
        const launcher = page.locator('.chat-crm-stub');
        await launcher.waitFor({state: 'visible'});
        if (!await launcher.textContent()) throw new Error('Не передан ключ сайта');
        await page.locator('[data-mobile-menu-open]').click();
        await page.getByRole('button', {name: 'Закрыть меню'}).click({trial: true});
        await page.keyboard.press('Escape');
        await page.setViewportSize({width: 1440, height: 900});
        await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
        if (await page.locator('.fly-block__scrollup').count()) throw new Error('Вернулась кнопка «Наверх»');
        await launcher.click({trial: true});
        if (requests !== 1) throw new Error('Виджет должен загрузиться один раз');
        return {requests};
    } finally {
        await page.unroute(widgetUrl, widget);
    }
}
