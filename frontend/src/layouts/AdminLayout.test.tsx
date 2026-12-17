/**
 * @vitest-environment jsdom
 */
import { describe, expect, it, vi, beforeEach } from 'vitest'
import { createElement } from 'react'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter, Route, Routes } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { LOGIN_PATH } from '@/lib/postLoginRouting'
import { AdminLayout } from '@/layouts/AdminLayout'

const logoutMock = vi.fn()
const navigateSpy = vi.fn()

vi.mock('react-router-dom', async (importOriginal) => {
  const actual = await importOriginal<typeof import('react-router-dom')>()
  return {
    ...actual,
    useNavigate: () => navigateSpy,
  }
})

vi.mock('@/store/auth', () => ({
  useAuthStore: (selector: (state: { user: unknown; logout: () => void }) => unknown) =>
    selector({
      user: {
        id: '1',
        firstName: 'Admin',
        lastName: 'User',
        email: 'admin@test.com',
        loyaltyPoints: 0,
        tier: 'staff',
        createdAt: '2025-01-01',
        role: 'admin' as const,
      },
      logout: logoutMock,
    }),
}))

vi.mock('react-i18next', () => ({
  useTranslation: () => ({
    t: (key: string) => {
      if (key === 'admin.logout') return 'Déconnexion'
      if (key === 'admin.roleAdministrator') return 'Administrateur'
      if (key === 'admin.roleManager') return 'Gestionnaire'
      return key
    },
  }),
}))

function staffFixture(isAdministrator: boolean) {
  return {
    user: {
      id: '1',
      first_name: isAdministrator ? 'Admin' : 'Gestion',
      last_name: isAdministrator ? 'User' : 'Naire',
      email: 'staff@test.com',
    },
    capabilities: {
      backoffice: true,
      is_administrator: isAdministrator,
      is_manager: !isAdministrator,
      permissions: [],
    },
  }
}

vi.mock('@/hooks/useAdminOrders', () => ({
  useAdminStaff: vi.fn(),
  adminOrderKeys: { all: ['admin', 'orders'] },
}))

import { useAdminStaff } from '@/hooks/useAdminOrders'

describe('AdminLayout logout', () => {
  beforeEach(() => {
    logoutMock.mockClear()
    navigateSpy.mockClear()
    vi.mocked(useAdminStaff).mockReturnValue({
      data: staffFixture(true),
      isLoading: false,
    } as unknown as ReturnType<typeof useAdminStaff>)
  })

  function renderLayout() {
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    return render(
      createElement(
        QueryClientProvider,
        { client },
        createElement(
          MemoryRouter,
          { initialEntries: ['/admin'] },
          createElement(
            Routes,
            null,
            createElement(Route, { path: '/admin', element: createElement(AdminLayout) }),
          ),
        ),
      ),
    )
  }

  it('shows Déconnexion for administrator and calls store logout', async () => {
    renderLayout()
    const user = userEvent.setup()
    const buttons = screen.getAllByRole('button', { name: /Déconnexion/i })
    expect(buttons.length).toBeGreaterThanOrEqual(1)

    await user.click(buttons[0]!)

    expect(logoutMock).toHaveBeenCalledTimes(1)
    expect(navigateSpy).toHaveBeenCalledWith(LOGIN_PATH, { replace: true })
  })

  it('shows Déconnexion for gestionnaire', () => {
    vi.mocked(useAdminStaff).mockReturnValue({
      data: staffFixture(false),
      isLoading: false,
    } as unknown as ReturnType<typeof useAdminStaff>)

    renderLayout()
    expect(screen.getAllByRole('button', { name: /Déconnexion/i }).length).toBeGreaterThanOrEqual(1)
    expect(screen.getByText('Gestionnaire')).toBeTruthy()
  })
})