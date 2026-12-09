export const formatCurrency = (amount: number | string | undefined | null): string => {
  const num = Number(amount ?? 0)
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  })
    .format(num)
    .replace(/\u00A0/g, '')
}

export const formatPrice = formatCurrency

export function formatDate(isoString?: string | null): string {
  if (!isoString) return '—'
  return new Intl.DateTimeFormat('en-US', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'Asia/Jakarta',
  }).format(new Date(isoString))
}

export function formatDateTime(isoString?: string | null): string {
  if (!isoString) return '—'
  const datePart = formatDate(isoString)
  const timePart = new Intl.DateTimeFormat('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
    timeZone: 'Asia/Jakarta',
  }).format(new Date(isoString))
  return `${datePart}, ${timePart} WIB`
}

export function formatOrderStatus(status: string): string {
  const map: Record<string, string> = {
    pending: 'Pending',
    processing: 'Processing',
    shipped: 'Shipped',
    delivered: 'Delivered',
    cancelled: 'Cancelled',
  }
  return map[status] || status
}

export function formatPaymentStatus(status: string): string {
  const map: Record<string, string> = {
    pending: 'Pending',
    paid: 'Paid',
    failed: 'Failed',
    refunded: 'Refunded',
  }
  return map[status] || status
}

export function formatPaymentMethod(method?: string | null): string {
  const map: Record<string, string> = {
    bank_transfer: 'Bank Transfer',
    virtual_account: 'Virtual Account',
    qris: 'QRIS',
    e_wallet: 'E-Wallet',
    cod: 'Cash on Delivery (COD)',
    credit_card: 'Credit Card',
  }
  return method ? map[method] || method.replace('_', ' ') : 'Bank Transfer'
}
