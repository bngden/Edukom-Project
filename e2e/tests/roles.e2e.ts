import { test } from '@e2e-dev/web';
import { expect, credentials } from 'e2e';

// Each role logs in through the real form and must leave /login.
for (const role of ['owner', 'admin', 'tentor', 'kurir', 'teknisi'] as const) {
  test(`login ${role}`, async ({ app, screen, browser }) => {
    const user = credentials.user(role);
    await app.open('/login');
    await screen.getByLabel('Email').fill(user.username);
    await screen.getByLabel('Kata sandi').fill(user.password);
    await screen.getByRole('button', 'Masuk').tap();
    await expect(browser).not.toHaveURL(/\/login/);
  });
}
