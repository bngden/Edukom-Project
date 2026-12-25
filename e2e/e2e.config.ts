import { readFileSync, existsSync } from 'node:fs';
import type { E2EConfig } from 'e2e';
import { web } from '@e2e-dev/web';

// Demo accounts live in ../storage/app/demo-accounts.txt (git-ignored, never committed).
// Lines look like "<email> <password>". Mapped to E2E_USER_<ROLE>_* env vars at runtime.
const file = process.env.DEMO_ACCOUNTS_FILE ?? new URL('../storage/app/demo-accounts.txt', import.meta.url).pathname;
const roles: Record<string, string> = { owner: 'owner', admin: 'admin', krr001: 'kurir', tkn001: 'teknisi', tnt001: 'tentor' };
if (existsSync(file)) {
  for (const line of readFileSync(file, 'utf8').split('\n')) {
    const m = line.trim().match(/^(\w+)@edukom\.test\s+(\S+)/);
    const role = m && roles[m[1]];
    if (m && role) {
      process.env[`E2E_USER_${role.toUpperCase()}_USERNAME`] ??= `${m[1]}@edukom.test`;
      process.env[`E2E_USER_${role.toUpperCase()}_PASSWORD`] ??= m[2];
    }
  }
}

const app = { url: process.env.APP_URL ?? 'http://127.0.0.1:8003' };

export default {
  credentials: {
    owner: undefined, admin: undefined, kurir: undefined, teknisi: undefined, tentor: undefined,
  },
  targets: [
    { name: 'desktop', engine: web({ viewport: { width: 1280, height: 800 } }), app },
    { name: 'mobile', engine: web({ viewport: { width: 390, height: 844 } }), app },
  ],
} satisfies E2EConfig;
