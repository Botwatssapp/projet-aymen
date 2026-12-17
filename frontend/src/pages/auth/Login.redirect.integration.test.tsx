/**
 * @vitest-environment jsdom
 */
import { describe, expect, it, vi, beforeEach, afterEach } from 'vitest'
import { createElement, forwardRef, useEffect, type InputHTMLAttributes } from 'react'
import { createRoot, type Root } from 'react-dom/client'
import { act } from 'react'
import userEvent from '@testing-library/user-event'
import { waitFor } from '@testing-library/react'
import {
  MemoryRouter,
  Navigate,
  Route,
  Routes,
  useLocation,
  type InitialEntry,
} from 'react-router-dom'
import { LOGIN_PATH, STAFF_HOME_PATH } from '@/lib/postLoginRouting'
import { DEFAULT_POST_LOGIN_PATH } from '@/lib/authRedirect'

let authenticated = false
let mockUser: {
  id: string
  firstName: string
  lastName: string
  email: string
  loyaltyPoints: number
  tier: string
  createdAt: string
  role: 'customer' | 'admin' | 'manager'
} | null = null

const { staffBackofficeMock } = vi.hoisted(() => ({
  staffBackofficeMock: vi.fn<() => Promise<boolean>>(),
}))

const loginMock = vi.fn(async () => {
  authenticated = true
  mockUser = {
    id: '1',
    firstName: 'A',
    lastName: 'B',
    email: 'user@test.com',
    loyaltyPoints: 0,
    tier: 'T',
    createdAt: '2025-01-01',
    role: 'customer',
  }
  return true
})

vi.mock('@/store/auth', () => {
  const store = {
    get login() {
      return loginMock
    },
    status: 'idle' as const,
    error: null,
    get user() {
      return mockUser
    },
  }

  const useAuthStore = Object.assign(
    (selector: (state: typeof store) => unknown) => selector(store),
    { getState: () => store },
  )

  return { useAuthStore }
})

vi.mock('@/lib/postLoginRouting', async (importOriginal) => {
  const actual = await importOriginal<typeof import('@/lib/postLoginRouting')>()
  return {
    ...actual,
    resolveStaffBackofficeAccess: staffBackofficeMock,
  }
})

vi.mock('@/store/ui', () => ({
  useUiStore: (selector: (state: { pushToast: () => void }) => unknown) =>
    selector({ pushToast: vi.fn() }),
}))

vi.mock('react-i18next', () => ({
  useTranslation: () => ({
    t: (key: string) => key,
  }),
}))

vi.mock('@/components/ui/Button', () => ({
  Button: (props: {
    type?: string
    children?: React.ReactNode
  }) => createElement('button', { type: props.type ?? 'button' }, props.children),
}))

vi.mock('@/components/ui/Input', () => ({
  Input: forwardRef<
    HTMLInputElement,
    InputHTMLAttributes<HTMLInputElement> & { label?: string; error?: string }
  >(function MockInput(props, ref) {
    const { label, error: _error, ...rest } = props
    return createElement('input', { ref, ...rest, 'aria-label': label })
  }),
}))

import { Login } from './Login'

function AdminRoute() {
  if (!authenticated) {
    return createElement(Navigate, {
      to: LOGIN_PATH,
      replace: true,
      state: { from: STAFF_HOME_PATH },
    })
  }
  return createElement('div', { 'data-testid': 'admin-landing' }, 'admin')
}

function TrackPath({ onChange }: { onChange: (path: string) => void }) {
  const location = useLocation()
  useEffect(() => {
    onChange(location.pathname)
  }, [location.pathname, onChange])
  return null
}

function AppShell() {
  return createElement(
    Routes,
    null,
    createElement(Route, { path: STAFF_HOME_PATH, element: createElement(AdminRoute) }),
    createElement(Route, { path: LOGIN_PATH, element: createElement(Login) }),
    createElement(Route, {
      path: DEFAULT_POST_LOGIN_PATH,
      element: createElement('div', { 'data-testid': 'compte-landing' }, 'compte'),
    }),
    createElement(Route, {
      path: '/commande',
      element: createElement('div', { 'data-testid': 'checkout-landing' }, 'checkout'),
    }),
  )
}

function RouterHarness({
  initialEntries,
  onPath,
}: {
  initialEntries: InitialEntry[]
  onPath: (path: string) => void
}) {
  return createElement(
    MemoryRouter,
    { initialEntries, initialIndex: 0 },
    createElement(TrackPath, { onChange: onPath }),
    createElement(AppShell, null),
  )
}

async function submitLogin(container: HTMLElement) {
  const user = userEvent.setup()
  const emailInput = container.querySelector('input[name="email"]')!
  const passwordInput = container.querySelector('input[name="password"]')!
  await user.type(emailInput, 'staff@aurous.test')
  await user.type(passwordInput, 'secret-password')
  await user.click(container.querySelector('button[type="submit"]')!)
}

describe('Login redirect integration', () => {
  let container: HTMLDivElement
  let root: Root
  let currentPath = ''

  beforeEach(() => {
    authenticated = false
    mockUser = null
    container = document.createElement('div')
    document.body.appendChild(container)
    root = createRoot(container)
    currentPath = ''
    loginMock.mockClear()
    staffBackofficeMock.mockReset()
    loginMock.mockImplementation(async () => {
      authenticated = true
      return true
    })
  })

  afterEach(() => {
    act(() => {
      root.unmount()
    })
    document.body.removeChild(container)
  })

  it('staff plain /connexion → /admin', async () => {
    staffBackofficeMock.mockResolvedValue(true)
    const onPath = (path: string) => {
      currentPath = path
    }

    await act(async () => {
      root.render(
        createElement(RouterHarness, {
          initialEntries: [LOGIN_PATH],
          onPath,
        }),
      )
    })

    await submitLogin(container)
    await waitFor(() => expect(loginMock).toHaveBeenCalled())
    await waitFor(() => expect(currentPath).toBe(STAFF_HOME_PATH))
  })

  it('client plain /connexion → /compte', async () => {
    staffBackofficeMock.mockResolvedValue(false)
    const onPath = (path: string) => {
      currentPath = path
    }

    await act(async () => {
      root.render(
        createElement(RouterHarness, {
          initialEntries: [LOGIN_PATH],
          onPath,
        }),
      )
    })

    await submitLogin(container)
    await waitFor(() => expect(currentPath).toBe(DEFAULT_POST_LOGIN_PATH))
  })

  it('/admin visit → /connexion sans query → staff → /admin', async () => {
    staffBackofficeMock.mockResolvedValue(true)
    const onPath = (path: string) => {
      currentPath = path
    }

    await act(async () => {
      root.render(
        createElement(RouterHarness, {
          initialEntries: [STAFF_HOME_PATH],
          onPath,
        }),
      )
    })

    await waitFor(() => expect(currentPath).toBe(LOGIN_PATH))
    await submitLogin(container)
    await waitFor(() => expect(currentPath).toBe(STAFF_HOME_PATH))
  })

  it('client with state from /admin cannot land in back-office', async () => {
    staffBackofficeMock.mockResolvedValue(false)
    const onPath = (path: string) => {
      currentPath = path
    }

    await act(async () => {
      root.render(
        createElement(RouterHarness, {
          initialEntries: [{ pathname: LOGIN_PATH, state: { from: STAFF_HOME_PATH } }],
          onPath,
        }),
      )
    })

    await submitLogin(container)
    await waitFor(() => expect(currentPath).toBe(DEFAULT_POST_LOGIN_PATH))
  })

  it('staff authorized deep link /admin/commandes preserved', async () => {
    staffBackofficeMock.mockResolvedValue(true)
    let currentPath = ''

    await act(async () => {
      root.render(
        createElement(
          MemoryRouter,
          {
            initialEntries: [{ pathname: LOGIN_PATH, state: { from: '/admin/commandes' } }],
            initialIndex: 0,
          },
          createElement(TrackPath, {
            onChange: (path) => {
              currentPath = path
            },
          }),
          createElement(
            Routes,
            null,
            createElement(Route, { path: LOGIN_PATH, element: createElement(Login) }),
            createElement(Route, {
              path: '/admin/commandes',
              element: createElement('div', { 'data-testid': 'admin-orders' }, 'orders'),
            }),
          ),
        ),
      )
    })

    await submitLogin(container)
    await waitFor(() => expect(currentPath).toBe('/admin/commandes'))
  })

  it('client may preserve storefront deep link /commande', async () => {
    staffBackofficeMock.mockResolvedValue(false)
    let currentPath = ''

    await act(async () => {
      root.render(
        createElement(
          MemoryRouter,
          {
            initialEntries: [{ pathname: LOGIN_PATH, state: { from: '/commande' } }],
            initialIndex: 0,
          },
          createElement(TrackPath, {
            onChange: (path) => {
              currentPath = path
            },
          }),
          createElement(
            Routes,
            null,
            createElement(Route, { path: LOGIN_PATH, element: createElement(Login) }),
            createElement(Route, {
              path: '/commande',
              element: createElement('div', { 'data-testid': 'checkout-landing' }, 'checkout'),
            }),
          ),
        ),
      )
    })

    await submitLogin(container)
    await waitFor(() => expect(currentPath).toBe('/commande'))
  })
})