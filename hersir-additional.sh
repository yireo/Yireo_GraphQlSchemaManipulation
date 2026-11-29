#!/bin/bash
# Install the fixture module Yireo_GraphQlSchemaManipulationTestFixture, needed by the Playwright tests (never in production)
set -e
MODULE_DIR=$(cd "$(dirname "$(readlink -f "$0")")" && pwd)

composer config repositories.yireo-graph-ql-schema-manipulation-test-fixture path "$MODULE_DIR/Test/Fixture/GraphQlSchemaManipulationTestFixture"
composer show yireo/magento2-graph-ql-schema-manipulation-test-fixture >/dev/null 2>&1 \
  || composer require -n -- yireo/magento2-graph-ql-schema-manipulation-test-fixture:@dev
bin/magento module:enable Yireo_GraphQlSchemaManipulationTestFixture
