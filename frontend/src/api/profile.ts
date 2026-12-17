import { apiClient } from './client'
import { unwrapApiData } from './envelope'
import { mapApiUser, type ApiUser } from './userMapper'
import type { User } from '@/types'

export interface UpdateProfilePayload {
  first_name?: string
  last_name?: string
  phone?: string
  locale?: string
  newsletter_opt_in?: boolean
}

export async function updateProfile(payload: UpdateProfilePayload): Promise<User> {
  const { data } = await apiClient.patch('/account/profile', payload)
  return mapApiUser(unwrapApiData<ApiUser>(data))
}