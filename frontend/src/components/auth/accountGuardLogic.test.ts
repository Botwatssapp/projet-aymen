import { describe, expect, it } from 'vitest'
import { ApiClientError } from '@/api/errors'
import { resolveAccountGuardDecision } from './accountGuardLogic'

const staffMe = {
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

describe('resolveAccountGuardDecision', () => {
  it('sends guests to login', () => {
    expect(
      resolveAccountGuardDecision({
        hasToken: false,
        hasUser: false,
        isLoading: false,
        error: null,
      }).kind,
    ).toBe('redirect_login')
  })

  it('redirects staff with backoffice to admin home', () => {
    expect(
      resolveAccountGuardDecision({
        hasToken: true,
        hasUser: true,
        isLoading: false,
        data: staffMe,
        error: null,
      }).kind,
    ).toBe('redirect_staff_home')
  })

  it('allows client after 403 on admin/me', () => {
    expect(
      resolveAccountGuardDecision({
        hasToken: true,
        hasUser: true,
        isLoading: false,
        error: new ApiClientError('Forbidden', 403),
      }).kind,
    ).toBe('allow')
  })

  it('allows manager without backoffice payload (403)', () => {
    expect(
      resolveAccountGuardDecision({
        hasToken: true,
        hasUser: true,
        isLoading: false,
        data: undefined,
        error: new ApiClientError('Forbidden', 403),
      }).kind,
    ).toBe('allow')
  })

  it('manager with backoffice API response goes to admin, not compte', () => {
    expect(
      resolveAccountGuardDecision({
        hasToken: true,
        hasUser: true,
        isLoading: false,
        data: {
          ...staffMe,
          capabilities: {
            ...staffMe.capabilities,
            is_administrator: false,
            is_manager: true,
            permissions: ['catalog.view'],
          },
        },
        error: null,
      }).kind,
    ).toBe('redirect_staff_home')
  })

  it('shows loading while admin/me is in flight', () => {
    expect(
      resolveAccountGuardDecision({
        hasToken: true,
        hasUser: true,
        isLoading: true,
        error: null,
      }).kind,
    ).toBe('loading')
  })

  it('401 returns to login without granting account access', () => {
    expect(
      resolveAccountGuardDecision({
        hasToken: true,
        hasUser: true,
        isLoading: false,
        error: new ApiClientError('Unauthenticated', 401),
      }).kind,
    ).toBe('redirect_login')
  })
})