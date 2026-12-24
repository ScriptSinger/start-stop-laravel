async (page) => {
    const context = await page.context().browser().newContext({
        viewport: {width: 390, height: 844}, isMobile: true, hasTouch: true,
    });
    try {
        const mobile = await context.newPage();
        let attempts = 0;
        await mobile.route('https://chat.start-stop.su/widget.js', (route) => {
            attempts++;
            return route.abort();
        });
        await mobile.goto('https://start-stop.su/category/akkumulyatori', {waitUntil: 'domcontentloaded'});
        const product = mobile.locator('.product-thumb__name').first();
        await mobile.goto(await product.evaluate(link => link.href), {waitUntil: 'domcontentloaded'});
        if (attempts !== 2) throw new Error('Виджет не подключён на обеих страницах');
        if (await mobile.locator('script[src*="code.jivo.ru"], [data-chat-open], .mobile-chat-invitation').count()) throw new Error('Витрина показала второй чат');
        await mobile.locator('[data-mobile-menu-open]').tap();
        await mobile.getByRole('button', {name: 'Закрыть меню'}).tap();
        return {independentMenu: true};
    } finally {
        await context.close();
    }
}
