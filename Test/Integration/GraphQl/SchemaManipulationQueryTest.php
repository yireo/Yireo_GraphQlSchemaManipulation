<?php

declare(strict_types=1);

namespace Yireo\GraphQlSchemaManipulation\Test\Integration\GraphQl;

use Yireo\GraphQlSchemaManipulation\Schema\SchemaConfigEditor;
use Yireo\GraphQlSchemaManipulation\Test\Integration\AbstractSchemaManipulationTestCase;
use Yireo\GraphQlSchemaManipulation\Test\Integration\Stub\ExampleSchemaConfigManipulator;

/**
 * @magentoAppArea graphql
 * @magentoAppIsolation enabled
 */
class SchemaManipulationQueryTest extends AbstractSchemaManipulationTestCase
{
    protected function setUp(): void
    {
        $editor = $this->getObjectManager()->get(SchemaConfigEditor::class);
        $this->useSchemaConfigManipulators(['example' => new ExampleSchemaConfigManipulator($editor)]);
    }

    public function testQueryForRemovedFieldFailsValidation(): void
    {
        $result = $this->query('{ isEmailAvailable(email: "foo@example.com") { is_email_available } }');

        $this->assertArrayNotHasKey('data', $result, (string)json_encode($result));
        $this->assertStringContainsString(
            'Cannot query field "isEmailAvailable"',
            $result['errors'][0]['message'] ?? '',
            (string)json_encode($result)
        );
    }

    public function testQueryForRemovedArgumentFailsValidation(): void
    {
        $result = $this->query('{ products(filter: {sku: {eq: "foo"}}, sort: {name: ASC}) { total_count } }');

        $this->assertStringContainsString(
            'Unknown argument "sort"',
            $result['errors'][0]['message'] ?? '',
            (string)json_encode($result)
        );
    }

    public function testRemainingFieldsCanStillBeQueried(): void
    {
        $result = $this->query('{ products(filter: {sku: {eq: "yireo-unknown-sku"}}) { total_count } }');

        $this->assertArrayNotHasKey('errors', $result, (string)json_encode($result));
        $this->assertSame(0, $result['data']['products']['total_count']);
    }

    public function testIntrospectionNoLongerShowsRemovedParts(): void
    {
        $result = $this->query('{
            query: __type(name: "Query") { fields { name args { name } } }
            currency: __type(name: "CurrencyEnum") { enumValues { name } }
        }');
        $this->assertArrayNotHasKey('errors', $result, (string)json_encode($result));

        $fields = array_column($result['data']['query']['fields'], null, 'name');
        $this->assertArrayNotHasKey('isEmailAvailable', $fields);
        $this->assertArrayHasKey('products', $fields);

        $productsArguments = array_column($fields['products']['args'], 'name');
        $this->assertNotContains('sort', $productsArguments);
        $this->assertContains('filter', $productsArguments);

        $currencies = array_column($result['data']['currency']['enumValues'], 'name');
        $this->assertNotContains('EUR', $currencies);
        $this->assertContains('USD', $currencies);
    }
}
