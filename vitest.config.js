// Configuration propre aux tests : n'utilise pas le greffon Laravel de vite.config.js.
import { defineConfig } from 'vitest/config';

export default defineConfig({
    test: { include: ['tests/js/**/*.test.js'], testTimeout: 30000 },
});
