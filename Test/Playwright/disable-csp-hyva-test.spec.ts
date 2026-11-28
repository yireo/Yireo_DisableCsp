import {test, HYVA_THEME} from './lib/disable-csp';
import {defineDisableCspTests} from './lib/disable-csp-tests';

test.describe('Disable CSP (Hyva)', function () {
    defineDisableCspTests(HYVA_THEME);
});
