const STORAGE_KEY = 'aurous-checkout-idempotency'

interface StoredCheckoutAttempt {
  attemptId: string
  idempotencyKey: string
}

let memory: StoredCheckoutAttempt | null = null

function readStorage(): StoredCheckoutAttempt | null {
  try {
    const raw = sessionStorage.getItem(STORAGE_KEY)
    if (!raw) return null
    const parsed = JSON.parse(raw) as StoredCheckoutAttempt
    if (!parsed.attemptId || !parsed.idempotencyKey) return null
    return parsed
  } catch {
    return null
  }
}

function writeStorage(value: StoredCheckoutAttempt | null): void {
  try {
    if (value === null) sessionStorage.removeItem(STORAGE_KEY)
    else sessionStorage.setItem(STORAGE_KEY, JSON.stringify(value))
  } catch {
    /* ignore */
  }
}

/** Démarre une nouvelle tentative checkout (nouvelle clé). */
export function beginCheckoutAttempt(): string {
  const attemptId = crypto.randomUUID()
  const idempotencyKey = `chk-${attemptId}`
  const payload = { attemptId, idempotencyKey }
  memory = payload
  writeStorage(payload)
  return idempotencyKey
}

/** Clé pour la tentative en cours (relit sessionStorage si besoin). */
export function getCheckoutIdempotencyKey(): string {
  const current = memory ?? readStorage()
  if (current) {
    memory = current
    return current.idempotencyKey
  }
  return beginCheckoutAttempt()
}

export function clearCheckoutAttempt(): void {
  memory = null
  writeStorage(null)
}

export function ensureCheckoutAttempt(): string {
  return getCheckoutIdempotencyKey()
}