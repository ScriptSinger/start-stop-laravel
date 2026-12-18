// Даже если Jivo недоступен, магазин не должен показывать собственное приглашение.
async (page) => {
    const context = await page.context().browser().newContext({
        viewport: {width: 390, height: 844}, isMobile: true, hasTouch: true,
    });
    try {
        const mobile = await context.newPage();
        await mobile.route('https://code.jivo.ru/widget/**', (route) => route.abort());
        await mobile.goto('http://localhost/category/akkumulyatori', {waitUntil: 'domcontentloaded'});
        const product = mobile.locator('.product-thumb__name').first();
        await mobile.goto(await product.getAttribute('href'), {waitUntil: 'domcontentloaded'});
        if (await mobile.locator('[data-chat-open], .mobile-chat-invitation').count()) throw new Error('Витрина показала собственное приглашение');
        await mobile.locator('[data-mobile-menu-open]').tap();
        await mobile.getByRole('button', {name: 'Закрыть меню'}).tap();
        return {independentMenu: true};
    } finally {
        await context.close();
    }
}
