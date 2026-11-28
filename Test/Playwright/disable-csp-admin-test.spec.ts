import {
    test,
    expect,
    configureCsp,
    openPage,
    expectNoCspHeaders,
    expectNoSri,
    loginAsAdmin,
    adminPath,
    LUMA_THEME,
} from './lib/disable-csp';

test.describe('Disable CSP (Admin)', function () {
    test('sends no CSP headers in the admin', async function ({page}) {
        await configureCsp(page, LUMA_THEME, 'strict');
        await loginAsAdmin(page);

        await expectNoCspHeaders(await openPage(page, `/${adminPath()}/admin/dashboard/`));
    });

    test('adds no SRI to the admin order creation page', async function ({page}) {
        await configureCsp(page, LUMA_THEME, 'strict');
        await loginAsAdmin(page);

        const response = await openPage(page, `/${adminPath()}/sales/order_create/index/`);
        expect(new URL(page.url()).pathname, 'Order creation page').toContain('/sales/order_create/');
        await expectNoCspHeaders(response);
        await expectNoSri(page);
    });
});
