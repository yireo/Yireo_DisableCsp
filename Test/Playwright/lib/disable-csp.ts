import {test, expect, Page, Response} from '@playwright/test';

export {test, expect};

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export type CspMode = 'strict' | 'report-only';

export const CSP_HEADERS = ['content-security-policy', 'content-security-policy-report-only'];

export const PRODUCT_SKU = 'yireo-disable-csp-product';

export const ADMIN_USER = {
    username: 'disablecsp_admin',
    password: process.env.DISABLECSP_ADMIN_PASSWORD || 'P@ssw0rd1234x',
    email: 'disablecsp_admin@example.com',
    firstname: 'Disable',
    lastname: 'Csp',
    resources: [
        'Magento_Backend::admin',
        'Magento_Backend::dashboard',
        'Magento_Catalog::catalog',
        'Magento_Catalog::products',
        'Magento_Sales::sales',
        'Magento_Sales::sales_operation',
        'Magento_Sales::sales_order',
        'Magento_Sales::actions',
        'Magento_Sales::create',
    ],
};

export const adminPath = (): string => (process.env.ADMIN_PATH ?? '').trim().replace(/^\/+|\/+$/g, '') || 'admin';

const token = () => process.env.TEST_TOKEN;

/**
 * Configure CSP to be as strict as possible, so that any CSP header that would still be sent blocks inline scripts
 *
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configureCsp(page: Page, theme: string, mode: CspMode, settings: Record<string, string | number> = {}) {
    const reportOnly = mode === 'report-only' ? 1 : 0;
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify({
                theme,
                product: {sku: PRODUCT_SKU, name: 'DisableCsp Product', price: 10, qty: 100, tax_class_id: 0},
                adminUser: ADMIN_USER,
                config: {
                    'csp/mode/storefront/report_only': reportOnly,
                    'csp/mode/admin/report_only': reportOnly,
                    'csp/policies/storefront/scripts/inline': 0,
                    'csp/policies/storefront/scripts/eval': 0,
                    'csp/policies/admin/scripts/inline': 0,
                    'csp/policies/admin/scripts/eval': 0,
                    'dev/js/merge_files': 0,
                    'admin/security/use_form_key': 0,
                    ...settings,
                },
            }),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
    expect(data.result?.product?.errors ?? [], 'Product errors').toEqual([]);
    for (const adminUser of data.result?.adminUser ?? []) {
        expect(adminUser.errors ?? [], 'Admin user errors').toEqual([]);
    }

    return data.result ?? {};
}

/**
 * Open a page with a unique query string, so it is never served from the full page cache
 */
export async function openPage(page: Page, path: string): Promise<Response> {
    const separator = path.includes('?') ? '&' : '?';
    const response = await page.goto(path + separator + 'disable_csp=' + Date.now());
    expect(response, `Response of ${path}`).not.toBeNull();
    expect(response!.status(), `Status of ${path}`).toBe(200);
    await page.waitForLoadState('load');
    return response!;
}

export async function expectNoCspHeaders(response: Response) {
    const headers = await response.headersArray();
    for (const headerName of CSP_HEADERS) {
        expect(headers.filter(header => header.name.toLowerCase() === headerName), headerName).toEqual([]);
    }
}

/**
 * Record CSP violations of all following navigations
 */
export async function collectCspViolations(page: Page) {
    await page.addInitScript(() => {
        const violations: string[] = [];
        (window as any).disableCspViolations = violations;
        document.addEventListener('securitypolicyviolation', event => {
            violations.push(event.violatedDirective + ': ' + event.blockedURI);
        });
    });
}

export async function getCspViolations(page: Page): Promise<string[]> {
    return page.evaluate(() => (window as any).disableCspViolations ?? []);
}

/**
 * Inline JavaScript that is only executed when no CSP blocks it: The RequireJS bootstrap in Luma, the window.hyva helper in Hyva
 */
export async function expectThemeScriptsExecuted(page: Page, theme: string) {
    const globalName = theme === HYVA_THEME ? 'hyva' : 'require';
    await expect.poll(
        () => page.evaluate(name => typeof (window as any)[name], globalName),
        `window.${globalName} is defined`
    ).not.toBe('undefined');
}

export async function expectNoSri(page: Page) {
    expect(await page.evaluate(() => 'sriHashes' in window), 'window.sriHashes').toBe(false);
    expect(await page.locator('script[src*="Magento_Csp/js/sri"]').count(), 'Script sri.js').toBe(0);
    expect(await page.locator('script[integrity]').count(), 'Scripts with integrity attribute').toBe(0);
    expect(await page.content(), 'Inline SRI hashes').not.toContain('window.sriHashes');
}

async function getProductId(page: Page, result: any): Promise<number> {
    if (result.product?.id) {
        return result.product.id;
    }

    const tokenResponse = await page.request.post('/rest/V1/integration/admin/token', {
        data: {username: ADMIN_USER.username, password: ADMIN_USER.password},
    });
    expect(tokenResponse.ok(), `Admin token: ${(await tokenResponse.text()).slice(0, 500)}`).toBeTruthy();

    const productResponse = await page.request.get('/rest/V1/products/' + encodeURIComponent(PRODUCT_SKU), {
        headers: {Authorization: 'Bearer ' + await tokenResponse.json()},
    });
    expect(productResponse.ok(), `Product ${PRODUCT_SKU}: ${(await productResponse.text()).slice(0, 500)}`).toBeTruthy();

    return (await productResponse.json()).id;
}

/**
 * Return the form key cookie set by the theme, or set a self-chosen one, which Magento picks up from the cookie
 */
async function getFormKey(page: Page): Promise<string> {
    const cookies = await page.context().cookies();
    const formKeyCookie = cookies.find(cookie => cookie.name === 'form_key');
    if (formKeyCookie) {
        return formKeyCookie.value;
    }

    const formKey = 'disablecsp' + Date.now().toString().slice(-6);
    await page.context().addCookies([{name: 'form_key', value: formKey, url: page.url()}]);
    return formKey;
}

/**
 * Add the product to the cart of the browser session
 */
export async function addProductToCart(page: Page, result: any) {
    const productId = await getProductId(page, result);

    await page.goto('/');
    await page.waitForLoadState('load');
    const formKey = await getFormKey(page);

    const response = await page.request.post('/checkout/cart/add/', {
        form: {product: String(productId), qty: '1', form_key: formKey},
        maxRedirects: 0,
    });
    expect(response.status(), 'Add to cart redirect').toBeLessThan(400);

    const cart = await page.request.get('/customer/section/load/?sections=cart&force_new_section_timestamp=true');
    expect((await cart.json()).cart?.summary_count ?? 0, 'Products in the cart').toBeGreaterThan(0);
}

export async function loginAsAdmin(page: Page) {
    await page.goto('/' + adminPath() + '/');

    const usernameField = page.locator('#username');
    if (await usernameField.count() === 0) {
        return;
    }

    await usernameField.fill(ADMIN_USER.username);
    await page.locator('#login').fill(ADMIN_USER.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#username'), 'Admin login failed').toHaveCount(0);
}
