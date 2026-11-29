# The Playwright tests need the fixture module Yireo_GraphQlSchemaManipulationTestFixture, which removes parts of the GraphQL schema
case "${GITHUB_JOB:-$CI_JOB_NAME}" in playwright*)
  composer config repositories.local-source path /tmp/magento/package-source
  composer config repositories.local-source-fixture path /tmp/magento/package-source/Test/Fixture/GraphQlSchemaManipulationTestFixture
  composer require -n -- yireo/magento2-graph-ql-schema-manipulation:@dev yireo/magento2-graph-ql-schema-manipulation-test-fixture:@dev
  ;;
esac
