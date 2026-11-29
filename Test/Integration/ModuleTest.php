<?php

declare(strict_types=1);

namespace Yireo\GraphQlSchemaManipulation\Test\Integration;

use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;

class ModuleTest extends TestCase
{
    use AssertModuleIsEnabled;
    use AssertModuleIsRegistered;

    public function testModuleIsRegisteredAndEnabled(): void
    {
        $this->assertModuleIsRegistered('Yireo_GraphQlSchemaManipulation');
        $this->assertModuleIsEnabled('Yireo_GraphQlSchemaManipulation');
    }
}
