import {test, LUMA_THEME} from './lib/disable-csp';
import {defineDisableCspTests} from './lib/disable-csp-tests';

test.describe('Disable CSP (Luma)', function () {
    defineDisableCspTests(LUMA_THEME);
});
