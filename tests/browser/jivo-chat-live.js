// Проверка интеграции с реальным Jivo; нужен доступ к сети и локальному сайту.
async (page) => {
    await page.setViewportSize({width: 375, height: 800});
    await page.goto('http://localhost/', {waitUntil: 'domcontentloaded'});
    await page.waitForFunction(() => window.jivo_api && document.querySelector('.__jivoDesktopButton, .__jivoMobileButton'), {timeout: 20000});
    const launcher = page.locator('.__jivoDesktopButton, .__jivoMobileButton').first();
    if (await launcher.evaluate((element) => getComputedStyle(element).visibility) !== 'hidden') throw new Error('Плавающий ярлык виден на мобильном экране');

    await page.locator('[data-widget-id]').click();
    await page.waitForFunction(() => document.querySelector('#jcont') && getComputedStyle(document.querySelector('#jcont')).visibility === 'visible', {timeout: 10000});
    await page.evaluate(() => window.jivo_api.close());
    await page.waitForFunction(() => document.documentElement.classList.contains('jivo-chat-minimized'));
    if (await launcher.evaluate((element) => getComputedStyle(element).visibility) !== 'hidden') throw new Error('Ярлык виден после закрытия чата');
    return {launcherHidden: true, chatOpened: true, launcherHiddenAfterClose: true};
}
