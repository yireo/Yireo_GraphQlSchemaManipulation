<?php

declare(strict_types=1);

namespace Yireo\GraphQlSchemaManipulation\Test\Integration;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Config\DataInterface;
use Magento\Framework\GraphQl\Config;
use Magento\Framework\GraphQl\Config\Element\TypeInterface;
use Magento\Framework\GraphQl\Schema\SchemaGenerator;
use Magento\Framework\GraphQl\Schema\Type\TypeRegistry;
use Magento\Framework\GraphQlSchemaStitching\GraphQlReader;
use Magento\Framework\Interception\PluginList\PluginList;
use Magento\Framework\Interception\PluginListInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\GraphQl\Controller\GraphQl;
use Magento\GraphQl\Service\GraphQlRequest;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Yireo\GraphQlSchemaManipulation\Plugin\AddInterfaceSchemaManipulators;
use Yireo\GraphQlSchemaManipulation\Plugin\AddSchemaManipulators;
use Yireo\GraphQlSchemaManipulation\Plugin\ManipulateSchemaConfig;
use Yireo\GraphQlSchemaManipulation\Schema\ManipulationInterface;
use Yireo\GraphQlSchemaManipulation\Schema\SchemaConfigManipulatorInterface;

abstract class AbstractSchemaManipulationTestCase extends TestCase
{
    private const CONFIG_CACHE_ID = 'Magento_Framework_GraphQlSchemaStitching_Config_Data';

    private const PLUGIN_CLASSES = [
        ManipulateSchemaConfig::class,
        AddSchemaManipulators::class,
        AddInterfaceSchemaManipulators::class,
    ];

    private const SCHEMA_CLASSES = [
        'Magento\Framework\GraphQl\Config\Data',
        Config::class,
        SchemaGenerator::class,
        GraphQl::class,
    ];

    protected function tearDown(): void
    {
        $objectManager = $this->getObjectManager();
        foreach (self::PLUGIN_CLASSES as $pluginClass) {
            $objectManager->removeSharedInstance($pluginClass);
        }

        $this->resetPluginInstances();
        $this->resetSchema();
    }

    /**
     * @param SchemaConfigManipulatorInterface[] $schemaConfigManipulators
     */
    protected function useSchemaConfigManipulators(array $schemaConfigManipulators): void
    {
        $objectManager = $this->getObjectManager();
        $plugin = $objectManager->create(ManipulateSchemaConfig::class, [
            'schemaConfigManipulators' => $schemaConfigManipulators,
        ]);

        $objectManager->addSharedInstance($plugin, ManipulateSchemaConfig::class);
        $this->resetPluginInstances();
    }

    /**
     * @param ManipulationInterface[] $schemaManipulators
     */
    protected function useSchemaManipulators(array $schemaManipulators): void
    {
        $objectManager = $this->getObjectManager();
        $plugin = $objectManager->create(AddSchemaManipulators::class, [
            'schemaManipulators' => $schemaManipulators,
        ]);
        $interfacePlugin = $objectManager->create(AddInterfaceSchemaManipulators::class, [
            'addSchemaManipulators' => $plugin,
        ]);

        $objectManager->addSharedInstance($plugin, AddSchemaManipulators::class);
        $objectManager->addSharedInstance($interfacePlugin, AddInterfaceSchemaManipulators::class);
        $this->resetPluginInstances();
    }

    /**
     * Interceptors share a single plugin list, which caches the plugin instances once they are used
     */
    protected function resetPluginInstances(): void
    {
        $pluginList = $this->getObjectManager()->get(PluginListInterface::class);
        $property = new ReflectionProperty(PluginList::class, '_pluginInstances');
        $property->setValue($pluginList, []);
    }

    /**
     * Make sure the next GraphQL request builds the schema from scratch instead of reusing cached instances
     */
    protected function resetSchema(): void
    {
        $objectManager = $this->getObjectManager();
        $objectManager->get(CacheInterface::class)->remove(self::CONFIG_CACHE_ID);
        foreach (self::SCHEMA_CLASSES as $schemaClass) {
            $objectManager->removeSharedInstance($schemaClass);
        }

        $typeRegistry = $objectManager->get(TypeRegistry::class);
        if (method_exists($typeRegistry, '_resetState')) {
            $typeRegistry->_resetState();
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function readSchemaConfig(): array
    {
        return $this->getObjectManager()->create(GraphQlReader::class)->read();
    }

    /**
     * @param array<string, mixed> $schemaConfig
     */
    protected function createConfig(array $schemaConfig): Config
    {
        return $this->getObjectManager()->create(Config::class, ['data' => $this->createConfigData($schemaConfig)]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getFields(Config $config, string $typeName): array
    {
        $configElement = $config->getConfigElement($typeName);
        $this->assertInstanceOf(TypeInterface::class, $configElement);

        return $configElement->getFields();
    }

    /**
     * @return array<string, mixed>
     */
    protected function query(string $query): array
    {
        $this->resetSchema();
        $objectManager = $this->getObjectManager();
        // @phpstan-ignore-next-line GraphQlRequest is part of the Magento integration testsuite
        $response = $objectManager->create(GraphQlRequest::class)->send($query);

        return $objectManager->get(SerializerInterface::class)->unserialize($response->getContent());
    }

    protected function getObjectManager(): ObjectManager
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->assertInstanceOf(ObjectManager::class, $objectManager);

        return $objectManager;
    }

    /**
     * @param array<string, mixed> $schemaConfig
     */
    private function createConfigData(array $schemaConfig): DataInterface
    {
        return new class($schemaConfig) implements DataInterface {
            /**
             * @param array<string, mixed> $data
             */
            public function __construct(
                private array $data
            ) {
            }

            public function merge(array $config)
            {
                $this->data = array_replace_recursive($this->data, $config);
            }

            public function get($key, $default = null)
            {
                return $key === null ? $this->data : ($this->data[$key] ?? $default);
            }
        };
    }
}
