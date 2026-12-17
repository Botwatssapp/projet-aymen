import { useId, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { FiMapPin, FiPlus, FiStar } from 'react-icons/fi'
import { AddressForm } from '@/components/account/AddressForm'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { EmptyState, ErrorState, LoadingSpinner } from '@/components/ui/Feedback'
import { Modal } from '@/components/ui/Modal'
import { ApiClientError } from '@/api/errors'
import {
  useAddresses,
  useCreateAddress,
  useDeleteAddress,
  useSetDefaultAddress,
  useUpdateAddress,
} from '@/hooks/useAddresses'
import { firstFieldError, formValuesToPayload, type AddressFormValues } from '@/lib/addressForm'
import { useUiStore } from '@/store/ui'
import type { Address } from '@/types'

type ModalMode = 'create' | 'edit'

export function Addresses() {
  const { t } = useTranslation()
  const formId = useId()
  const { data, isLoading, isError, refetch } = useAddresses()
  const createMutation = useCreateAddress()
  const updateMutation = useUpdateAddress()
  const deleteMutation = useDeleteAddress()
  const setDefaultMutation = useSetDefaultAddress()
  const pushToast = useUiStore((state) => state.pushToast)

  const [modalOpen, setModalOpen] = useState(false)
  const [modalMode, setModalMode] = useState<ModalMode>('create')
  const [editing, setEditing] = useState<Address | null>(null)
  const [formError, setFormError] = useState<string | null>(null)
  const [pendingDelete, setPendingDelete] = useState<Address | null>(null)

  const addresses = data ?? []
  const saving =
    createMutation.isPending || updateMutation.isPending || deleteMutation.isPending

  const openCreate = () => {
    setModalMode('create')
    setEditing(null)
    setFormError(null)
    setModalOpen(true)
  }

  const openEdit = (address: Address) => {
    setModalMode('edit')
    setEditing(address)
    setFormError(null)
    setModalOpen(true)
  }

  const closeModal = () => {
    if (saving) return
    setModalOpen(false)
    setEditing(null)
    setFormError(null)
  }

  const handleFormError = (error: unknown) => {
    if (error instanceof ApiClientError) {
      setFormError(firstFieldError(error.validationErrors) ?? error.message)
      return
    }
    setFormError(t('common.error'))
  }

  const submitForm = async (values: AddressFormValues) => {
    setFormError(null)
    const payload = formValuesToPayload(values)

    try {
      if (modalMode === 'create') {
        await createMutation.mutateAsync(payload)
        pushToast({ tone: 'success', title: t('account.addressSaved') })
      } else if (editing) {
        await updateMutation.mutateAsync({ id: editing.id, payload })
        pushToast({ tone: 'success', title: t('account.addressUpdated') })
      }
      closeModal()
    } catch (error) {
      handleFormError(error)
    }
  }

  const confirmDelete = () => {
    if (!pendingDelete) return
    deleteMutation.mutate(pendingDelete.id, {
      onSuccess: () => {
        pushToast({ tone: 'success', title: t('account.addressDeleted') })
        setPendingDelete(null)
      },
      onError: () => pushToast({ tone: 'error', title: t('common.error') }),
    })
  }

  const setDefault = (address: Address) => {
    if (address.isDefault) return
    setDefaultMutation.mutate(address.id, {
      onSuccess: () => pushToast({ tone: 'success', title: t('account.defaultUpdated') }),
      onError: () => pushToast({ tone: 'error', title: t('common.error') }),
    })
  }

  return (
    <div className="space-y-6">
      <header className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="font-display text-3xl">{t('account.addresses')}</h1>
          <p className="mt-1.5 text-sm text-muted">{t('checkout.shippingAddress')}</p>
        </div>
        <Button leadingIcon={<FiPlus size={14} aria-hidden="true" />} onClick={openCreate}>
          {t('account.addNew')}
        </Button>
      </header>

      {isLoading ? (
        <LoadingSpinner className="py-16" />
      ) : isError ? (
        <ErrorState onRetry={() => void refetch()} />
      ) : addresses.length === 0 ? (
        <EmptyState
          title={t('account.noAddresses')}
          description={t('account.noAddressesBody')}
          icon={<FiMapPin size={22} aria-hidden="true" />}
          action={
            <Button onClick={openCreate} leadingIcon={<FiPlus size={14} aria-hidden="true" />}>
              {t('account.addNew')}
            </Button>
          }
        />
      ) : (
        <div className="grid gap-5 sm:grid-cols-2">
          {addresses.map((address) => (
            <Card key={address.id} className={address.isDefault ? 'ring-1 ring-gold/40' : undefined}>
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
                {address.region && <p>{address.region}</p>}
                <p>{address.country}</p>
                <p className="pt-2">{address.phone}</p>
              </address>
              <div className="mt-5 flex flex-wrap gap-3 border-t border-line pt-4 text-xs">
                {!address.isDefault && (
                  <button
                    type="button"
                    onClick={() => setDefault(address)}
                    disabled={setDefaultMutation.isPending}
                    className="inline-flex items-center gap-1 text-amber transition-colors hover:text-gold disabled:opacity-50"
                  >
                    <FiStar size={12} aria-hidden="true" />
                    {t('account.setAsDefault')}
                  </button>
                )}
                <button
                  type="button"
                  onClick={() => openEdit(address)}
                  className="text-amber transition-colors hover:text-gold"
                >
                  {t('common.edit')}
                </button>
                <button
                  type="button"
                  onClick={() => setPendingDelete(address)}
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
        open={modalOpen}
        onClose={closeModal}
        title={modalMode === 'create' ? t('account.addNew') : t('account.editAddress')}
        footer={
          <>
            <Button variant="ghost" onClick={closeModal} disabled={saving}>
              {t('common.cancel')}
            </Button>
            <Button type="submit" form={formId} loading={saving}>
              {t('common.save')}
            </Button>
          </>
        }
      >
        <AddressForm
          formId={formId}
          initial={modalMode === 'edit' ? editing : null}
          serverError={formError}
          onSubmit={submitForm}
        />
      </Modal>

      <Modal
        open={pendingDelete !== null}
        onClose={() => {
          if (!deleteMutation.isPending) setPendingDelete(null)
        }}
        title={t('account.deleteAddressTitle')}
        footer={
          <>
            <Button
              variant="ghost"
              onClick={() => setPendingDelete(null)}
              disabled={deleteMutation.isPending}
            >
              {t('common.cancel')}
            </Button>
            <Button variant="dark" onClick={confirmDelete} loading={deleteMutation.isPending}>
              {t('common.delete')}
            </Button>
          </>
        }
      >
        <p className="text-sm text-muted">{t('account.deleteAddressBody')}</p>
      </Modal>
    </div>
  )
}

export default Addresses