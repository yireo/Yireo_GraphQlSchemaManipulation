import {test, HYVA_THEME} from './lib/graphql-schema-manipulation';
import {defineGraphQlSchemaManipulationTests} from './lib/graphql-schema-manipulation-tests';

test.describe('GraphQL schema manipulation (Hyva)', function () {
    defineGraphQlSchemaManipulationTests(HYVA_THEME);
});
