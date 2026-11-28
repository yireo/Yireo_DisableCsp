import {
    test,
    expect,
    configureCsp,
    openPage,
    expectNoCspHeaders,
    collectCspViolations,
    getCspViolations,
    expectThemeScriptsExecuted,
    expectNoSri,
    addProductToCart,
    CspMode,
} from './disable-csp';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineDisableCspTests(theme: string) {
    for (const mode of ['strict', 'report-only'] as CspMode[]) {
        test(`sends no CSP headers on the homepage in ${mode} mode`, async function ({page}) {
            await configureCsp(page, theme, mode);
            await expectNoCspHeaders(await openPage(page, '/'));
        });
    }

    test('sends no CSP headers on the uncacheable cart page', async function ({page}) {
        await configureCsp(page, theme, 'strict');
        await expectNoCspHeaders(await openPage(page, '/checkout/cart/'));
    });

    test('executes inline scripts without CSP violations', async function ({page}) {
        await configureCsp(page, theme, 'strict');
        await collectCspViolations(page);
        await openPage(page, '/');

        await expectThemeScriptsExecuted(page, theme);
        expect(await getCspViolations(page), 'CSP violations').toEqual([]);
    });

    for (const mergeFiles of [0, 1]) {
        test(`adds no CSP headers and no SRI to the checkout with JS merging ${mergeFiles ? 'enabled' : 'disabled'}`, async function ({page}) {
            const result = await configureCsp(page, theme, 'strict', {'dev/js/merge_files': mergeFiles});
            try {
                await addProductToCart(page, result);
                const response = await openPage(page, '/checkout/');
                expect(new URL(page.url()).pathname, 'Checkout is not redirected to the cart').toMatch(/^\/checkout\/?$/);

                await expectNoCspHeaders(response);
                await expectNoSri(page);
            } finally {
                await configureCsp(page, theme, 'strict');
            }
        });
    }
}
