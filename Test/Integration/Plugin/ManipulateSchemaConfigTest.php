<?php

declare(strict_types=1);

namespace Yireo\GraphQlSchemaManipulation\Test\Integration\Plugin;

use LogicException;
use Magento\Framework\GraphQl\Config\Element\Enum;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQlSchemaStitching\GraphQlReader;
use Magento\Framework\ObjectManager\Config\Reader\Dom as DiConfigReader;
use Magento\TestFramework\Helper\Bootstrap;
use Yireo\GraphQlSchemaManipulation\Plugin\ManipulateSchemaConfig;
use Yireo\GraphQlSchemaManipulation\Schema\SchemaConfigEditor;
use Yireo\GraphQlSchemaManipulation\Schema\SchemaConfigManipulatorInterface;
use Yireo\GraphQlSchemaManipulation\Test\Integration\AbstractSchemaManipulationTestCase;
use Yireo\GraphQlSchemaManipulation\Test\Integration\Stub\ExampleSchemaConfigManipulator;

/**
 * @magentoAppArea graphql
 * @magentoAppIsolation enabled
 */
class ManipulateSchemaConfigTest extends AbstractSchemaManipulationTestCase
{
    public function testPluginIsRegisteredGlobally(): void
    {
        $diConfig = Bootstrap::getObjectManager()->get(DiConfigReader::class)->read('global');
        $plugins = $diConfig[GraphQlReader::class]['plugins'] ?? [];

        $this->assertArrayHasKey('Yireo_GraphQlSchemaManipulation::manipulateSchemaConfig', $plugins);
        $this->assertSame(
            ManipulateSchemaConfig::class,
            $plugins['Yireo_GraphQlSchemaManipulation::manipulateSchemaConfig']['instance']
        );
    }

    public function testFieldsAreRemovedFromTypesAndInterfaces(): void
    {
        $editor = $this->getObjectManager()->get(SchemaConfigEditor::class);
        $this->useSchemaConfigManipulators(['test' => new class($editor) implements SchemaConfigManipulatorInterface {
            public function __construct(
                private readonly SchemaConfigEditor $editor
            ) {
            }

            public function manipulate(array $schemaConfig): array
            {
                $schemaConfig = $this->editor->removeField($schemaConfig, 'Query', 'isEmailAvailable');
                return $this->editor->removeField($schemaConfig, 'ProductInterface', 'meta_title');
            }
        }]);

        $schemaConfig = $this->readSchemaConfig();

        $this->assertArrayNotHasKey('isEmailAvailable', $schemaConfig['Query']['fields']);
        $this->assertArrayHasKey('products', $schemaConfig['Query']['fields']);
        $this->assertArrayNotHasKey('meta_title', $schemaConfig['ProductInterface']['fields']);
        $this->assertArrayNotHasKey('meta_title', $schemaConfig['SimpleProduct']['fields']);
        $this->assertArrayHasKey('meta_title', $schemaConfig['ProductFilterInput']['fields']);

        $config = $this->createConfig($schemaConfig);
        $this->assertArrayNotHasKey('isEmailAvailable', $this->getFields($config, 'Query'));
        $this->assertArrayNotHasKey('meta_title', $this->getFields($config, 'ProductInterface'));
        $this->assertArrayNotHasKey('meta_title', $this->getFields($config, 'SimpleProduct'));
        $this->assertArrayHasKey('sku', $this->getFields($config, 'SimpleProduct'));
    }

    public function testManipulatorIsAddedViaDiArgument(): void
    {
        $objectManager = $this->getObjectManager();
        $objectManager->configure([
            ManipulateSchemaConfig::class => [
                'arguments' => [
                    'schemaConfigManipulators' => [
                        'example' => ['instance' => ExampleSchemaConfigManipulator::class],
                    ],
                ],
            ],
        ]);
        $objectManager->removeSharedInstance(ManipulateSchemaConfig::class);
        $this->resetPluginInstances();

        $schemaConfig = $this->readSchemaConfig();

        $this->assertArrayNotHasKey('isEmailAvailable', $schemaConfig['Query']['fields']);
        $productsArguments = $schemaConfig['Query']['fields']['products']['arguments'];
        $this->assertArrayNotHasKey('sort', $productsArguments);
        $this->assertArrayHasKey('filter', $productsArguments);
        $this->assertArrayHasKey('pageSize', $productsArguments);
        $this->assertArrayNotHasKey('EUR', $schemaConfig['CurrencyEnum']['items']);
        $this->assertArrayHasKey('USD', $schemaConfig['CurrencyEnum']['items']);

        $config = $this->createConfig($schemaConfig);
        $productsField = $this->getFields($config, 'Query')['products'];
        $this->assertInstanceOf(Field::class, $productsField);
        $this->assertArrayNotHasKey('sort', $productsField->getArguments());
        $this->assertArrayHasKey('filter', $productsField->getArguments());

        $currencyEnum = $config->getConfigElement('CurrencyEnum');
        $this->assertInstanceOf(Enum::class, $currencyEnum);
        $this->assertArrayNotHasKey('EUR', $currencyEnum->getValues());
        $this->assertArrayHasKey('USD', $currencyEnum->getValues());
    }

    public function testInvalidManipulatorOutputBreaksTheReader(): void
    {
        $manipulator = new class implements SchemaConfigManipulatorInterface {
            public function manipulate(array $schemaConfig): array
            {
                $schemaConfig['Query']['fields']['products']['arguments'] = null;
                return $schemaConfig;
            }
        };
        $this->useSchemaConfigManipulators([$manipulator]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(get_class($manipulator));
        $this->readSchemaConfig();
    }
}
