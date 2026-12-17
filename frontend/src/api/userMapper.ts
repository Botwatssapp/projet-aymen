import type { User } from '@/types'

export interface ApiUser {
  id: string
  first_name: string
  last_name: string
  email: string
  phone?: string | null
  roles?: string[]
  created_at?: string
}

export function mapApiUser(api: ApiUser): User {
  const roles = api.roles ?? []
  const isAdmin = roles.includes('admin')
  const isManager = roles.includes('manager')

  let tier = 'Client'
  if (isAdmin) tier = 'Administrateur'
  else if (isManager) tier = 'Gestionnaire'

  let role: User['role'] = 'customer'
  if (isAdmin) role = 'admin'
  else if (isManager) role = 'manager'

  return {
    id: api.id,
    firstName: api.first_name,
    lastName: api.last_name,
    email: api.email,
    phone: api.phone ?? undefined,
    loyaltyPoints: 0,
    tier,
    createdAt: api.created_at ?? new Date().toISOString(),
    role,
  }
}