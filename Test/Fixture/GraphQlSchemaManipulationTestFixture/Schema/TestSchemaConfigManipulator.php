<?php

declare(strict_types=1);

namespace Yireo\GraphQlSchemaManipulationTestFixture\Schema;

use Yireo\GraphQlSchemaManipulation\Schema\SchemaConfigEditor;
use Yireo\GraphQlSchemaManipulation\Schema\SchemaConfigManipulatorInterface;

class TestSchemaConfigManipulator implements SchemaConfigManipulatorInterface
{
    public function __construct(
        private readonly SchemaConfigEditor $schemaConfigEditor
    ) {
    }

    public function manipulate(array $schemaConfig): array
    {
        $schemaConfig = $this->schemaConfigEditor->removeField($schemaConfig, 'Query', 'isEmailAvailable');
        $schemaConfig = $this->schemaConfigEditor->removeArgument($schemaConfig, 'Query', 'products', 'search');
        $schemaConfig = $this->schemaConfigEditor->removeField($schemaConfig, 'ProductInterface', 'meta_keyword');

        return $this->schemaConfigEditor->removeEnumValue($schemaConfig, 'CurrencyEnum', 'ZWD');
    }
}
