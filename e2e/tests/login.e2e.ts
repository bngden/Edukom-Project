import { test } from '@e2e-dev/web';
import { expect } from 'e2e';

test('halaman login tampil', async ({ app, screen, browser }) => {
  await app.open('/login');
  await expect(browser).toHaveURL(/\/login/);
  await expect(screen.getByLabel('Email')).toBeVisible();
  await expect(screen.getByRole('button', 'Masuk')).toBeVisible();
});
