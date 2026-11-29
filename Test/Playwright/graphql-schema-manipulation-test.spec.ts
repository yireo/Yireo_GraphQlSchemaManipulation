import {test, LUMA_THEME} from './lib/graphql-schema-manipulation';
import {defineGraphQlSchemaManipulationTests} from './lib/graphql-schema-manipulation-tests';

test.describe('GraphQL schema manipulation (Luma)', function () {
    defineGraphQlSchemaManipulationTests(LUMA_THEME);
});
