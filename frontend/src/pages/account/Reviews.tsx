import { useTranslation } from 'react-i18next'
import { FiStar } from 'react-icons/fi'
import { Card } from '@/components/ui/Card'
import { EmptyState, LoadingSpinner } from '@/components/ui/Feedback'
import { Rating } from '@/components/ui/Rating'
import { useMyReviews } from '@/hooks/useContent'
import { useFormatters } from '@/hooks/useUi'

export function Reviews() {
  const { t } = useTranslation()
  const { shortDate } = useFormatters()
  const { data, isLoading } = useMyReviews()

  return (
    <div className="space-y-6">
      <header>
        <h1 className="font-display text-3xl">{t('account.reviews')}</h1>
        <p className="mt-1.5 text-sm text-muted">{t('product.reviewsTitle')}</p>
      </header>

      {isLoading ? (
        <LoadingSpinner />
      ) : (data ?? []).length === 0 ? (
        <EmptyState title={t('account.noReviews')} icon={<FiStar size={22} aria-hidden="true" />} />
      ) : (
        <div className="space-y-4">
          {(data ?? []).map((review) => (
            <Card key={review.id}>
              <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="font-display text-lg">{review.productName}</p>
                <p className="text-xs text-muted">{shortDate(review.date)}</p>
              </div>
              <Rating value={review.rating} className="mt-2" />
              <p className="mt-3 font-medium text-dark-brown">{review.title}</p>
              <p className="mt-1.5 text-sm leading-relaxed text-muted">{review.body}</p>
            </Card>
          ))}
        </div>
      )}
    </div>
  )
}

export default Reviews
