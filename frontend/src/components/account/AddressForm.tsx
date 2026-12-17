import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Input } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { ADDRESS_COUNTRY_OPTIONS } from '@/api/addresses'
import { EMPTY_ADDRESS_FORM, type AddressFormValues } from '@/lib/addressForm'
import type { Address } from '@/types'

interface AddressFormProps {
  formId: string
  initial?: Address | null
  serverError?: string | null
  onSubmit: (values: AddressFormValues) => void | Promise<void>
}

export function AddressForm({ formId, initial, serverError, onSubmit }: AddressFormProps) {
  const { t } = useTranslation()

  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<AddressFormValues>({
    mode: 'onTouched',
    defaultValues: initial
      ? {
          label: initial.label,
          firstName: initial.firstName,
          lastName: initial.lastName,
          phone: initial.phone,
          line1: initial.line1,
          line2: initial.line2 ?? '',
          city: initial.city,
          region: initial.region ?? '',
          postalCode: initial.postalCode,
          countryCode: initial.countryCode || 'MA',
          isDefault: initial.isDefault,
        }
      : { ...EMPTY_ADDRESS_FORM },
  })

  const countries = ADDRESS_COUNTRY_OPTIONS.map((entry) => ({
    value: entry.value,
    label: t(entry.labelKey),
  }))

  return (
    <form id={formId} onSubmit={handleSubmit(onSubmit)} noValidate className="space-y-5">
      {serverError && (
        <p role="alert" className="rounded-md border border-danger/25 bg-danger/5 px-4 py-3 text-sm text-danger">
          {serverError}
        </p>
      )}

      <Input
        label={t('account.addressLabel')}
        error={errors.label?.message}
        {...register('label')}
      />

      <div className="grid gap-5 sm:grid-cols-2">
        <Input
          label={t('common.firstName')}
          autoComplete="given-name"
          error={errors.firstName?.message}
          {...register('firstName', { required: t('common.required') })}
        />
        <Input
          label={t('common.lastName')}
          autoComplete="family-name"
          error={errors.lastName?.message}
          {...register('lastName', { required: t('common.required') })}
        />
      </div>

      <Input
        label={t('common.phone')}
        type="tel"
        autoComplete="tel"
        {...register('phone')}
      />

      <Input
        label={t('common.address')}
        autoComplete="address-line1"
        error={errors.line1?.message}
        {...register('line1', { required: t('common.required') })}
      />

      <Input
        label={t('account.addressLine2')}
        autoComplete="address-line2"
        {...register('line2')}
      />

      <div className="grid gap-5 sm:grid-cols-2">
        <Input
          label={t('common.city')}
          autoComplete="address-level2"
          error={errors.city?.message}
          {...register('city', { required: t('common.required') })}
        />
        <Input
          label={t('account.region')}
          autoComplete="address-level1"
          {...register('region')}
        />
      </div>

      <div className="grid gap-5 sm:grid-cols-2">
        <Input
          label={t('common.postalCode')}
          autoComplete="postal-code"
          {...register('postalCode')}
        />
        <Select
          label={t('common.country')}
          options={countries}
          error={errors.countryCode?.message}
          {...register('countryCode', { required: t('common.required') })}
        />
      </div>

      <label className="flex cursor-pointer items-center gap-3 text-sm text-dark-brown">
        <input
          type="checkbox"
          className="h-4 w-4 rounded border-line text-gold focus:ring-gold"
          {...register('isDefault')}
        />
        {t('account.setAsDefault')}
      </label>
    </form>
  )
}

export default AddressForm