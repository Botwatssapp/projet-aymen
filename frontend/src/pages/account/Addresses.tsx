import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { FiMapPin, FiPlus } from 'react-icons/fi'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { EmptyState, LoadingSpinner } from '@/components/ui/Feedback'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { useAddresses } from '@/hooks/useOrders'
import { useUiStore } from '@/store/ui'
import type { Address } from '@/types'

export function Addresses() {
  const { t } = useTranslation()
  const { data, isLoading } = useAddresses()
  const pushToast = useUiStore((state) => state.pushToast)
  const [open, setOpen] = useState(false)
  const [local, setLocal] = useState<Address[]>([])

  const addresses = [...(data ?? []), ...local]

  return (
    <div className="space-y-6">
      <header className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="font-display text-3xl">{t('account.addresses')}</h1>
          <p className="mt-1.5 text-sm text-muted">{t('checkout.shippingAddress')}</p>
        </div>
        <Button leadingIcon={<FiPlus size={14} aria-hidden="true" />} onClick={() => setOpen(true)}>
          {t('account.addNew')}
        </Button>
      </header>

      {isLoading ? (
        <LoadingSpinner />
      ) : addresses.length === 0 ? (
        <EmptyState
          title={t('account.noAddresses')}
          icon={<FiMapPin size={22} aria-hidden="true" />}
        />
      ) : (
        <div className="grid gap-5 sm:grid-cols-2">
          {addresses.map((address) => (
            <Card key={address.id}>
              <div className="flex items-start justify-between gap-3">
                <h2 className="font-display text-lg">{address.label}</h2>
                {address.isDefault && <Badge tone="sand">{t('account.default')}</Badge>}
              </div>
              <address className="mt-4 space-y-0.5 text-sm not-italic text-muted">
                <p className="text-dark-brown">{address.fullName}</p>
                <p>{address.line1}</p>
                {address.line2 && <p>{address.line2}</p>}
                <p>
                  {address.postalCode} {address.city}
                </p>
                <p>{address.country}</p>
                <p className="pt-2">{address.phone}</p>
              </address>
              <div className="mt-5 flex gap-4 border-t border-line pt-4 text-xs">
                <button type="button" className="text-amber transition-colors hover:text-gold">
                  {t('common.edit')}
                </button>
                <button
                  type="button"
                  onClick={() => setLocal((current) => current.filter((e) => e.id !== address.id))}
                  className="text-muted transition-colors hover:text-danger"
                >
                  {t('common.delete')}
                </button>
              </div>
            </Card>
          ))}
        </div>
      )}

      <Modal
        open={open}
        onClose={() => setOpen(false)}
        title={t('account.addNew')}
        footer={
          <>
            <Button variant="ghost" onClick={() => setOpen(false)}>
              {t('common.cancel')}
            </Button>
            <Button
              onClick={() => {
                setLocal((current) => [
                  ...current,
                  {
                    id: `a-${Date.now()}`,
                    label: 'Nouvelle adresse',
                    fullName: '—',
                    line1: '—',
                    city: '—',
                    postalCode: '—',
                    country: 'Maroc',
                    phone: '—',
                    isDefault: false,
                  },
                ])
                setOpen(false)
                pushToast({ tone: 'success', title: t('common.save') })
              }}
            >
              {t('common.save')}
            </Button>
          </>
        }
      >
        <div className="grid gap-5 sm:grid-cols-2">
          <Input label={t('common.firstName')} />
          <Input label={t('common.lastName')} />
          <div className="sm:col-span-2">
            <Input label={t('common.address')} />
          </div>
          <Input label={t('common.city')} />
          <Input label={t('common.postalCode')} />
          <Input label={t('common.country')} defaultValue="Maroc" />
          <Input label={t('common.phone')} />
        </div>
      </Modal>
    </div>
  )
}

export default Addresses
