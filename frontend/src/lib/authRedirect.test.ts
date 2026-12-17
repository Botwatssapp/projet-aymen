import { describe, expect, it } from 'vitest'
import {
  DEFAULT_POST_LOGIN_PATH,
  buildLoginRedirectPath,
  captureInitialPostLoginPath,
  extractLoginRedirectStateFrom,
  isSafeInternalRedirect,
  readRedirectSearchParam,
  resolvePostLoginDestination,
  resolvePostLoginPath,
} from './authRedirect'

describe('authRedirect', () => {
  it('builds connexion URL with redirect query for /admin', () => {
    expect(buildLoginRedirectPath('/admin')).toBe('/connexion?redirect=%2Fadmin')
    expect(buildLoginRedirectPath('/admin/commandes')).toBe(
      '/connexion?redirect=%2Fadmin%2Fcommandes',
    )
  })

  it('parses redirect query for deep-link intent (role resolved separately)', () => {
    expect(resolvePostLoginPath('/admin', undefined)).toBe('/admin')
  })

  it('falls back to state.from when redirect query is absent', () => {
    expect(resolvePostLoginPath(null, '/admin')).toBe('/admin')
  })

  it('prefers redirect query over state.from', () => {
    expect(resolvePostLoginPath('/admin', '/compte')).toBe('/admin')
  })

  it('defaults client login to /compte', () => {
    expect(resolvePostLoginPath(null, undefined)).toBe(DEFAULT_POST_LOGIN_PATH)
    expect(resolvePostLoginPath('', null)).toBe(DEFAULT_POST_LOGIN_PATH)
  })

  it('rejects unsafe external redirect values', () => {
    expect(isSafeInternalRedirect('//evil.com')).toBe(false)
    expect(isSafeInternalRedirect('https://evil.com')).toBe(false)
    expect(isSafeInternalRedirect('http://evil.com')).toBe(false)
    expect(resolvePostLoginPath('//evil.com', '/admin')).toBe('/admin')
    expect(resolvePostLoginPath('https://evil.com', undefined)).toBe(DEFAULT_POST_LOGIN_PATH)
  })

  it('reads redirect from window search string', () => {
    expect(readRedirectSearchParam('?redirect=%2Fadmin')).toBe('/admin')
    expect(readRedirectSearchParam('redirect=%2Fadmin')).toBe('/admin')
  })

  it('extracts from router and history state shapes', () => {
    expect(extractLoginRedirectStateFrom({ from: '/admin' })).toBe('/admin')
    expect(extractLoginRedirectStateFrom({ usr: { from: '/admin' } })).toBe('/admin')
  })

  it('prefers preserved destination over cleared query at submit', () => {
    expect(
      resolvePostLoginDestination('/admin', {
        redirectParam: null,
        stateFrom: null,
        windowSearch: '',
        historyState: null,
      }),
    ).toBe('/admin')
  })

  it('captureInitialPostLoginPath returns null for default client login', () => {
    expect(captureInitialPostLoginPath(null, undefined)).toBeNull()
  })
})