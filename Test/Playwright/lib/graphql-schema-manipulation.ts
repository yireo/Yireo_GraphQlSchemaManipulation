import {test, expect, Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const FIXTURE_HINT = 'is Yireo_GraphQlSchemaManipulationTestFixture enabled?';

export type GraphQlResult = {data?: Record<string, any>; errors?: {message: string}[]};

const token = () => process.env.TEST_TOKEN;

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configureTheme(page: Page, theme: string) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {config: JSON.stringify({theme, config: {}})},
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
}

/**
 * Open a storefront page and return the GraphQL responses that the page itself made
 */
export async function openPage(page: Page, path: string): Promise<GraphQlResult[]> {
    const pending: Promise<GraphQlResult | null>[] = [];
    page.on('response', response => {
        if (new URL(response.url()).pathname.startsWith('/graphql')) {
            pending.push(response.json().catch(() => null));
        }
    });

    const response = await page.goto(path, {waitUntil: 'load'});
    expect(response, `Response of ${path}`).not.toBeNull();
    expect(response!.status(), `Status of ${path}`).toBe(200);
    await page.waitForLoadState('networkidle');

    const results = await Promise.all(pending);
    return results.filter((result): result is GraphQlResult => result !== null);
}

/**
 * Send a GraphQL query from within the page, like a storefront component would do
 */
export async function graphql(page: Page, query: string): Promise<GraphQlResult> {
    return page.evaluate(async query => {
        const response = await fetch('/graphql', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Store': 'default'},
            credentials: 'omit',
            body: JSON.stringify({query}),
        });

        return response.json();
    }, query);
}

export function expectValidationError(result: GraphQlResult, message: string) {
    expect(result.errors?.[0]?.message ?? '', JSON.stringify(result)).toContain(message);
    expect(result.data, JSON.stringify(result)).toBeUndefined();
}

export function expectNoErrors(result: GraphQlResult) {
    expect(result.errors ?? [], JSON.stringify(result)).toEqual([]);
}

export {test, expect};
