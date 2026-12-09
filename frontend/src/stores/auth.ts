import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import api from '@/services/api'
import type { User } from '@/types'

export const useAuthStore = defineStore('auth', () => {
  const storedUser = localStorage.getItem('nova_auth_user')
  const user = ref<User | null>(storedUser ? JSON.parse(storedUser) : null)
  const token = ref<string | null>(localStorage.getItem('nova_auth_token'))
  const loading = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value && user.value))
  const isAdmin = computed(() => user.value?.role === 'admin')

  function setSession(newToken: string, newUser: User) {
    token.value = newToken
    user.value = newUser
    localStorage.setItem('nova_auth_token', newToken)
    localStorage.setItem('nova_auth_user', JSON.stringify(newUser))
  }

  function clearSession() {
    token.value = null
    user.value = null
    localStorage.removeItem('nova_auth_token')
    localStorage.removeItem('nova_auth_user')
  }

  async function login(email: string, password: string) {
    loading.value = true
    try {
      const { data } = await api.post('/auth/login', { email, password })
      setSession(data.token, data.user)
      return data.user as User
    } finally {
      loading.value = false
    }
  }

  async function register(payload: {
    name: string
    email: string
    phone?: string
    password: string
    password_confirmation: string
  }) {
    loading.value = true
    try {
      const { data } = await api.post('/auth/register', payload)
      setSession(data.token, data.user)
      return data.user as User
    } finally {
      loading.value = false
    }
  }

  async function fetchMe() {
    if (!token.value) return null
    try {
      const { data } = await api.get('/auth/me')
      user.value = data.user
      localStorage.setItem('nova_auth_user', JSON.stringify(data.user))
      return data.user as User
    } catch {
      clearSession()
      return null
    }
  }

  async function updateProfile(payload: { name: string; email: string; phone?: string }) {
    const { data } = await api.put('/auth/profile', payload)
    user.value = data.user
    localStorage.setItem('nova_auth_user', JSON.stringify(data.user))
    return data.user as User
  }

  async function logout() {
    try {
      if (token.value) {
        await api.post('/auth/logout')
      }
    } finally {
      clearSession()
    }
  }

  return {
    user,
    token,
    loading,
    isAuthenticated,
    isAdmin,
    login,
    register,
    fetchMe,
    updateProfile,
    logout,
    clearSession,
  }
})
