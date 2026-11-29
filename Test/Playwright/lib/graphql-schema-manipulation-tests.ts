import {
    test,
    expect,
    configureTheme,
    openPage,
    graphql,
    expectValidationError,
    expectNoErrors,
    FIXTURE_HINT,
} from './graphql-schema-manipulation';

/**
 * Shared test cases for Luma and Hyva. The fixture module removes Query.isEmailAvailable, the argument
 * Query.products(search:), the field ProductInterface.meta_keyword and the enum value CurrencyEnum.ZWD.
 */
export function defineGraphQlSchemaManipulationTests(theme: string) {
    test.beforeEach(async function ({page}) {
        await configureTheme(page, theme);
    });

    for (const path of ['/', '/catalogsearch/result/?q=yireo', '/checkout/cart/', '/customer/account/create/']) {
        test(`storefront page ${path} keeps working with the manipulated schema`, async function ({page}) {
            const consoleErrors: string[] = [];
            page.on('console', message => {
                if (message.type() === 'error' && /graphql/i.test(message.text())) {
                    consoleErrors.push(message.text());
                }
            });

            const results = await openPage(page, path);
            for (const result of results) {
                expectNoErrors(result);
            }

            expect(consoleErrors, 'GraphQL errors in the browser console').toEqual([]);
        });
    }

    test('rejects a query for a removed field, but keeps other fields', async function ({page}) {
        await openPage(page, '/');

        expectValidationError(
            await graphql(page, '{ isEmailAvailable(email: "foo@example.com") { is_email_available } }'),
            'Cannot query field "isEmailAvailable"'
        );

        const products = await graphql(page, '{ products(filter: {sku: {eq: "yireo-unknown-sku"}}) { total_count } }');
        expectNoErrors(products);
        expect(products.data?.products?.total_count).toBe(0);
    });

    test('rejects a removed argument and a removed interface field', async function ({page}) {
        await openPage(page, '/');

        expectValidationError(
            await graphql(page, '{ products(search: "yireo") { total_count } }'),
            'Unknown argument "search"'
        );

        expectValidationError(
            await graphql(page, '{ products(filter: {sku: {eq: "yireo"}}) { items { sku meta_keyword } } }'),
            'Cannot query field "meta_keyword"'
        );
    });

    test('hides the removed parts from introspection', async function ({page}) {
        await openPage(page, '/');

        const result = await graphql(page, `{
            query: __type(name: "Query") { fields { name args { name } } }
            productInterface: __type(name: "ProductInterface") { fields { name } }
            simpleProduct: __type(name: "SimpleProduct") { fields { name } }
            currency: __type(name: "CurrencyEnum") { enumValues { name } }
        }`);
        expectNoErrors(result);

        const queryFields: any[] = result.data?.query?.fields ?? [];
        const queryFieldNames = queryFields.map(field => field.name);
        expect(queryFieldNames, FIXTURE_HINT).not.toContain('isEmailAvailable');
        expect(queryFieldNames).toContain('products');

        const productsArguments = queryFields.find(field => field.name === 'products').args.map((arg: any) => arg.name);
        expect(productsArguments, FIXTURE_HINT).not.toContain('search');
        expect(productsArguments).toContain('filter');

        for (const type of ['productInterface', 'simpleProduct']) {
            const fieldNames = (result.data?.[type]?.fields ?? []).map((field: any) => field.name);
            expect(fieldNames, `${type} ${FIXTURE_HINT}`).not.toContain('meta_keyword');
            expect(fieldNames).toContain('sku');
        }

        const currencies = (result.data?.currency?.enumValues ?? []).map((value: any) => value.name);
        expect(currencies, FIXTURE_HINT).not.toContain('ZWD');
        expect(currencies).toContain('USD');
    });
}
