import { describe, expect, it } from 'vitest'
import { ApiClientError } from '@/api/errors'
import { resolveAdminGuardDecision } from './adminGuardLogic'

const baseMe = {
  user: {
    id: '1',
    first_name: 'A',
    last_name: 'B',
    email: 'a@test.com',
  },
  capabilities: {
    backoffice: true,
    is_administrator: true,
    is_manager: false,
    permissions: ['analytics.view'],
  },
}

describe('resolveAdminGuardDecision', () => {
  it('requires login when no token', () => {
    expect(
      resolveAdminGuardDecision({
        useMocks: false,
        hasToken: false,
        hasUser: false,
        isLoading: false,
        error: null,
      }).kind,
    ).toBe('redirect_login')
  })

  it('shows loading while fetching admin me', () => {
    expect(
      resolveAdminGuardDecision({
        useMocks: false,
        hasToken: true,
        hasUser: true,
        isLoading: true,
        error: null,
      }).kind,
    ).toBe('loading')
  })

  it('allows administrator from API', () => {
    expect(
      resolveAdminGuardDecision({
        useMocks: false,
        hasToken: true,
        hasUser: true,
        isLoading: false,
        data: baseMe,
        error: null,
      }).kind,
    ).toBe('allow')
  })

  it('allows manager in mock mode', () => {
    expect(
      resolveAdminGuardDecision({
        useMocks: true,
        hasToken: true,
        hasUser: true,
        mockUserRole: 'manager',
        isLoading: false,
        error: null,
      }).kind,
    ).toBe('allow')
  })

  it('denies client with 403 without treating as session loss', () => {
    const decision = resolveAdminGuardDecision({
      useMocks: false,
      hasToken: true,
      hasUser: true,
      isLoading: false,
      error: new ApiClientError('Forbidden', 403, { code: 'FORBIDDEN' }),
    })
    expect(decision.kind).toBe('redirect_home')
  })

  it('sends unauthenticated users to login on 401', () => {
    const decision = resolveAdminGuardDecision({
      useMocks: false,
      hasToken: true,
      hasUser: true,
      isLoading: false,
      error: new ApiClientError('Unauthenticated', 401, { code: 'UNAUTHENTICATED' }),
    })
    expect(decision.kind).toBe('redirect_login')
  })

  it('treats invalid auth errors as login redirect', () => {
    const decision = resolveAdminGuardDecision({
      useMocks: false,
      hasToken: true,
      hasUser: true,
      isLoading: false,
      error: new ApiClientError('Token invalid', 401),
    })
    expect(decision.kind).toBe('redirect_login')
  })
})