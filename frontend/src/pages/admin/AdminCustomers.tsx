import { useTranslation } from 'react-i18next'
import { USE_MOCKS } from '@/api/client'
import { EmptyState } from '@/components/ui/Feedback'
import { AdminHeading, AdminPanel, AdminTable } from './components'
import { initialsOf } from '@/lib/utils'

interface CustomerRow {
  name: string
  email: string
  city: string
  orders: number
  spent: string
  tier: string
}

const CUSTOMERS: CustomerRow[] = [
  { name: 'Sarah Jenkins', email: 'sarah@ritual.co', city: 'Londres', orders: 12, spent: '18 400 MAD', tier: 'Diamond Argan' },
  { name: 'Michael Chen', email: 'm.chen@mail.com', city: 'Singapour', orders: 8, spent: '11 250 MAD', tier: 'Golden Amber' },
  { name: 'Amara Okafor', email: 'amara@studio.ng', city: 'Lagos', orders: 6, spent: '7 900 MAD', tier: 'Golden Amber' },
  { name: 'Nadia Belkacem', email: 'nadia.b@mail.ma', city: 'Casablanca', orders: 15, spent: '21 300 MAD', tier: 'Diamond Argan' },
  { name: 'Tomás Ferreira', email: 'tomas@lisboa.pt', city: 'Lisbonne', orders: 3, spent: '2 450 MAD', tier: 'Amber Initiate' },
  { name: 'Claire Dubois', email: 'claire@paris.fr', city: 'Paris', orders: 9, spent: '9 800 MAD', tier: 'Golden Amber' },
]

export function AdminCustomers() {
  const { t } = useTranslation()

  if (!USE_MOCKS) {
    return (
      <EmptyState
        title={t('admin.customersApiUnavailable')}
        description={t('admin.dashboardRequiresApiBody')}
        className="border-white/10 bg-[#211814] text-[#e7dccb]"
      />
    )
  }

  return (
    <>
      <AdminHeading
        title={t('admin.customers')}
        subtitle={`${CUSTOMERS.length} ${t('admin.customers').toLowerCase()}`}
      />

      <AdminPanel>
        <AdminTable
          headers={[
            t('admin.customer'),
            t('common.city'),
            t('admin.orders'),
            t('account.tier'),
            t('admin.total'),
          ]}
        >
          {CUSTOMERS.map((customer) => (
            <tr key={customer.email}>
              <td className="py-3.5">
                <div className="flex items-center gap-3">
                  <span className="flex h-9 w-9 items-center justify-center rounded-full bg-gold/15 text-[10px] font-semibold text-gold">
                    {initialsOf(
                      customer.name.split(' ')[0] ?? '',
                      customer.name.split(' ')[1] ?? '',
                    )}
                  </span>
                  <span>
                    <span className="block text-[#e7dccb]">{customer.name}</span>
                    <span className="block text-[10px] text-[#e7dccb]/35">{customer.email}</span>
                  </span>
                </div>
              </td>
              <td className="py-3.5 text-[#e7dccb]/60">{customer.city}</td>
              <td className="py-3.5 text-[#e7dccb]/60">{customer.orders}</td>
              <td className="py-3.5 text-gold">{customer.tier}</td>
              <td className="py-3.5 text-end text-[#e7dccb]">{customer.spent}</td>
            </tr>
          ))}
        </AdminTable>
      </AdminPanel>
    </>
  )
}

export default AdminCustomers
