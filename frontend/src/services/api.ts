import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('nova_auth_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  const cartToken = localStorage.getItem('nova_cart_token')
  if (cartToken) {
    config.headers['X-Cart-Token'] = cartToken
  }

  return config
})

api.interceptors.response.use(
  (response) => {
    const returnedCartToken = response.headers['x-cart-token']
    if (returnedCartToken) {
      localStorage.setItem('nova_cart_token', returnedCartToken)
    }
    return response
  },
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('nova_auth_token')
      localStorage.removeItem('nova_auth_user')
    }
    return Promise.reject(error)
  }
)

export default api
