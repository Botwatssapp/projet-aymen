import { describe, expect, it } from 'vitest'
import {
  orderFilterToApiStatus,
  paymentFilterToApi,
  staffCanManageOrder,
  staffCanManageShipping,
} from './adminOrderMapper'

describe('adminOrderMapper', () => {
  it('maps status filter to API enum', () => {
    expect(orderFilterToApiStatus('processing')).toBe('PROCESSING')
    expect(orderFilterToApiStatus('all')).toBeUndefined()
  })

  it('maps payment filter', () => {
    expect(paymentFilterToApi('paid')).toBe('paid')
    expect(paymentFilterToApi('all')).toBeUndefined()
  })

  it('permission helpers', () => {
    expect(staffCanManageOrder(['orders.view'], false)).toBe(false)
    expect(staffCanManageOrder(['orders.manage'], false)).toBe(true)
    expect(staffCanManageShipping(['orders.manage_shipping'], false)).toBe(true)
    expect(staffCanManageOrder([], true)).toBe(true)
  })
})