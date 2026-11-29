<?php

declare(strict_types=1);

namespace Yireo\GraphQlSchemaManipulation\Test\Integration\Stub;

use Yireo\GraphQlSchemaManipulation\Schema\SchemaConfigEditor;
use Yireo\GraphQlSchemaManipulation\Schema\SchemaConfigManipulatorInterface;

class ExampleSchemaConfigManipulator implements SchemaConfigManipulatorInterface
{
    public function __construct(
        private readonly SchemaConfigEditor $schemaConfigEditor
    ) {
    }

    public function manipulate(array $schemaConfig): array
    {
        $schemaConfig = $this->schemaConfigEditor->removeField($schemaConfig, 'Query', 'isEmailAvailable');
        $schemaConfig = $this->schemaConfigEditor->removeArgument($schemaConfig, 'Query', 'products', 'sort');

        return $this->schemaConfigEditor->removeEnumValue($schemaConfig, 'CurrencyEnum', 'EUR');
    }
}
