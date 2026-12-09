import { test, expect } from '@playwright/test'

test.describe('NOVA MARKET E2E & Responsive Suite (Indonesian IDR)', () => {
  test('Customer end-to-end flow: browse, search, filter, cart, checkout, payment simulation, confirmation, order history', async ({
    page,
  }) => {
    // 1. Open homepage & verify IDR currency + Bahasa Indonesia
    await page.goto('/')
    await expect(page.getByText('NOVA MARKET').first()).toBeVisible()
    await expect(page.getByText('Produk Unggulan').first()).toBeVisible()
    await expect(page.getByTestId('product-card').first()).toContainText('Rp')

    // 2. Search for a product
    const searchInput = page.getByLabel('Cari produk')
    await searchInput.fill('Aether')
    await searchInput.press('Enter')
    await expect(page).toHaveURL(/\/catalog\?search=Aether/)
    await expect(page.getByTestId('product-card').first()).toBeVisible()

    // 3. Filter & sort catalog
    await page.getByTestId('sort-select').selectOption('price_asc')
    await expect(page).toHaveURL(/sort=price_asc/)

    // 4. Open product detail
    await page.getByTestId('product-card').first().click()
    await expect(page.getByTestId('add-to-cart-btn')).toBeVisible()

    // 5. Add product to cart
    await page.getByTestId('add-to-cart-btn').click()
    await expect(page.getByTestId('cart-badge')).toHaveText('1')

    // Go to cart
    await page.getByTestId('header-cart-link').click()
    await expect(page).toHaveURL('/cart')
    await expect(page.getByTestId('cart-item')).toHaveCount(1)
    await expect(page.getByTestId('cart-subtotal')).toContainText('Rp')

    // 6. Update cart quantity
    await page.getByTestId('increase-qty').click()
    await expect(page.getByTestId('item-qty')).toHaveText('2')

    // 7. Remove product from cart
    await page.getByTestId('remove-cart-item').click()
    await expect(page.getByText('Keranjang belanja Anda kosong')).toBeVisible()

    // Add a product again for checkout
    await page.goto('/products/aether-studio-anc-headphones')
    await page.getByTestId('buy-now-btn').click()
    await expect(page).toHaveURL('/checkout')

    // 8. Complete checkout with Indonesian address format
    await page.getByLabel(/Nama Penerima/).fill('Budi Santoso')
    await page.getByLabel(/Email/).fill('budi.santoso@example.com')
    await page.getByLabel(/Nomor Telepon/).fill('+62 812-8888-9999')
    await page.getByLabel(/Detail Alamat/).fill('Jl. Kemang Raya No. 12, Kel. Bangka, Kec. Mampang Prapatan')
    await page.getByLabel(/Kota \/ Kabupaten/).fill('Jakarta Selatan')
    await page.getByLabel(/Provinsi/).fill('DKI Jakarta')
    await page.getByLabel(/Kode Pos/).fill('12730')
    await expect(page.getByTestId('place-order-btn')).toBeEnabled()
    await page.getByTestId('place-order-btn').click()

    // 9. Payment simulation (test failed, then success)
    await expect(page).toHaveURL(/\/payment\/NM-/, { timeout: 15000 })
    await page.getByTestId('simulate-failed-btn').click()
    await expect(page.getByTestId('payment-failed-banner')).toBeVisible()

    await page.getByTestId('simulate-success-btn').click()

    // 10. Verify order confirmation in IDR
    await expect(page).toHaveURL(/\/orders\/NM-.*\/confirmation/)
    await expect(page.getByText('Konfirmasi Pesanan')).toBeVisible()
    await expect(page.getByTestId('confirmed-order-number')).toBeVisible()

    // 11. Customer login & view order history
    await page.goto('/login')
    await page.getByRole('button', { name: 'Demo Pelanggan' }).click()
    await page.getByTestId('login-submit-btn').click()
    await expect(page).toHaveURL('/account')
    await expect(page.getByTestId('account-order-row').first()).toBeVisible()
    await expect(page.getByTestId('account-order-row').first()).toContainText('Rp')
  })

  test('Admin end-to-end flow: login, dashboard IDR check, product CRUD, inventory update, order status update', async ({
    page,
  }) => {
    // 1. Admin login
    await page.goto('/login')
    await page.getByRole('button', { name: 'Demo Admin' }).click()
    await page.getByTestId('login-submit-btn').click()

    // 2. Open dashboard & verify IDR + Bahasa Indonesia
    await expect(page).toHaveURL('/admin')
    await expect(page.getByText('Ringkasan Dashboard')).toBeVisible()
    await expect(page.getByText('Total Penjualan')).toBeVisible()
    await expect(page.locator('main, div').filter({ hasText: /Rp\d/ }).first()).toBeVisible()

    // 3. Create product
    await page.goto('/admin/products')
    await page.getByTestId('admin-add-product-btn').click()
    await page.getByLabel(/Nama Produk/).fill('Playwright Studio Monitor')
    await page.getByLabel(/Harga \(Rp\)/).fill('4500000')
    await page.getByLabel(/Stok/).fill('25')
    await page.locator('textarea').fill('Monitor studio referensi untuk pengujian Playwright.')
    await expect(page.getByTestId('save-product-btn')).toBeEnabled({ timeout: 10000 })
    await page.getByTestId('save-product-btn').click()
    await expect(page.getByText('Playwright Studio Monitor')).toBeVisible({ timeout: 10000 })

    // 4. Edit product
    const row = page.locator('tr', { hasText: 'Playwright Studio Monitor' })
    await row.getByTestId('edit-product-btn').click()
    await page.getByLabel(/Nama Produk/).fill('Playwright Studio Monitor Pro')
    await page.getByTestId('save-product-btn').click()
    await expect(page.getByText('Playwright Studio Monitor Pro')).toBeVisible({ timeout: 10000 })

    // 5. Delete product
    const updatedRow = page.locator('tr', { hasText: 'Playwright Studio Monitor Pro' })
    await updatedRow.getByTestId('delete-product-btn').click()
    await page.getByTestId('confirm-delete-product-btn').click()
    await expect(page.getByText('Playwright Studio Monitor Pro')).toHaveCount(0)

    // 6. Update inventory
    await page.goto('/admin/inventory')
    const firstInvRow = page.getByTestId('inventory-row').first()
    await firstInvRow.getByTestId('inventory-stock-input').fill('55')
    await firstInvRow.getByTestId('inventory-save-btn').click()
    await expect(page.getByText('Stok diperbarui')).toBeVisible()

    // 7. View customer orders & update order status
    await page.goto('/admin/orders')
    await page.getByTestId('view-order-btn').first().click()
    await page.getByTestId('admin-order-status-select').selectOption('shipped')
    await expect(page.getByText('Status pesanan diperbarui')).toBeVisible()
  })

  test('Responsive layout check across Mobile, Tablet, and Desktop with zero horizontal overflow', async ({
    page,
  }) => {
    const viewports = [
      { name: 'mobile', width: 375, height: 812 },
      { name: 'tablet', width: 768, height: 1024 },
      { name: 'desktop', width: 1280, height: 800 },
    ]

    for (const vp of viewports) {
      await page.setViewportSize({ width: vp.width, height: vp.height })

      // Homepage
      await page.goto('/')
      await expect(page.getByText('NOVA MARKET').first()).toBeVisible()
      const homeOverflow = await page.evaluate(
        () => document.documentElement.scrollWidth > window.innerWidth
      )
      expect(homeOverflow, `Horizontal overflow on Homepage (${vp.name})`).toBe(false)

      // Catalog + Mobile Filter Drawer check on mobile
      await page.goto('/catalog')
      await expect(page.getByTestId('product-card').first()).toBeVisible({ timeout: 10000 })
      const catalogOverflow = await page.evaluate(
        () => document.documentElement.scrollWidth > window.innerWidth
      )
      expect(catalogOverflow, `Horizontal overflow on Catalog (${vp.name})`).toBe(false)

      if (vp.name === 'mobile') {
        await expect(page.getByLabel('Navigasi bawah mobile')).toBeVisible()
        await page.getByTestId('mobile-filter-btn').click()
        await expect(page.getByTestId('mobile-filter-drawer')).toBeVisible()
      }
    }
  })
})
