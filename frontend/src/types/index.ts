export interface User {
  id: number
  name: string
  email: string
  phone?: string | null
  role: 'customer' | 'admin'
  avatar?: string | null
  created_at?: string
}

export interface Address {
  id: number
  label: string
  recipient_name: string
  phone: string
  street_address: string
  city: string
  state: string
  postal_code: string
  country: string
  is_default: boolean
}

export interface Category {
  id: number
  name: string
  slug: string
  description?: string | null
  image?: string | null
  is_active: boolean
  sort_order: number
  products_count?: number
}

export interface Brand {
  id: number
  name: string
  slug: string
  logo?: string | null
  is_active: boolean
}

export interface ProductImage {
  id: number
  url: string
  alt_text?: string | null
  is_primary: boolean
  sort_order: number
}

export interface ProductVariant {
  id: number
  name: string
  value: string
  sku?: string | null
  price_adjustment: number
  stock: number
  is_active: boolean
}

export interface ProductReview {
  id: number
  rating: number
  title?: string | null
  comment: string
  is_verified_purchase: boolean
  author: string
  created_at: string
}

export interface Product {
  id: number
  name: string
  slug: string
  sku: string
  short_description?: string | null
  description: string
  price: number
  compare_at_price?: number | null
  discount_percentage: number
  stock: number
  low_stock_threshold: number
  is_low_stock: boolean
  in_stock: boolean
  status: 'active' | 'draft' | 'archived'
  is_featured: boolean
  is_trending: boolean
  rating_avg: number
  rating_count: number
  sold_count: number
  category?: Category
  brand?: Brand
  primary_image?: string | null
  images?: ProductImage[]
  variants?: ProductVariant[]
  reviews?: ProductReview[]
  created_at?: string
}

export interface CartItem {
  id: number
  product_id: number
  product_variant_id?: number | null
  name: string
  slug: string
  brand?: string | null
  image?: string | null
  variant_label?: string | null
  unit_price: number
  quantity: number
  line_total: number
  available_stock: number
}

export interface Cart {
  id: number
  session_token?: string | null
  items: CartItem[]
  item_count: number
  subtotal: number
}

export interface ShippingMethod {
  id: number
  name: string
  code: string
  description?: string | null
  estimated_days: string
  price: number
}

export interface OrderItem {
  id: number
  product_id?: number | null
  product_name: string
  variant_label?: string | null
  sku: string
  unit_price: number
  quantity: number
  line_total: number
  image?: string | null
  slug?: string | null
}

export interface Payment {
  id: number
  payment_method: string
  transaction_reference: string
  amount: number
  status: 'pending' | 'paid' | 'failed'
  simulated_outcome?: string | null
  paid_at?: string | null
}

export interface Order {
  id: number
  order_number: string
  recipient_name: string
  recipient_email: string
  recipient_phone: string
  shipping_address: string
  shipping_city: string
  shipping_state: string
  shipping_postal_code: string
  shipping_country: string
  subtotal: number
  shipping_cost: number
  discount_amount: number
  total: number
  status: 'pending' | 'processing' | 'shipped' | 'delivered' | 'cancelled'
  payment_status: 'pending' | 'paid' | 'failed' | 'refunded'
  notes?: string | null
  shipping_method?: ShippingMethod
  payment?: Payment
  items?: OrderItem[]
  customer?: User
  created_at: string
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export interface PaginatedResponse<T> {
  data: T[]
  meta: PaginationMeta
}

export interface AdminCustomerRow {
  id: number
  name: string
  email: string
  phone?: string | null
  orders_count: number
  total_spent: number
  created_at: string
}
