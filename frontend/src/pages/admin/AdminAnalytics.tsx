import { useTranslation } from 'react-i18next'
import { AdminHeading, AdminPanel } from './components'
import { adminKpis, salesSeries, topRituals } from '@/data/admin'
import { cn } from '@/lib/utils'

const CHANNELS = [
  { label: 'Recherche organique', share: 38 },
  { label: 'Instagram', share: 27 },
  { label: 'Direct', share: 19 },
  { label: 'Newsletter', share: 11 },
  { label: 'Affiliation', share: 5 },
]

const MARKETS = [
  { label: 'Maroc', share: 42 },
  { label: 'France', share: 21 },
  { label: 'Royaume-Uni', share: 14 },
  { label: 'États-Unis', share: 12 },
  { label: 'Autres', share: 11 },
]

export function AdminAnalytics() {
  const { t } = useTranslation()
  const maxSales = Math.max(...salesSeries.map((point) => point.previous))

  return (
    <>
      <AdminHeading title={t('admin.analytics')} subtitle={t('admin.overviewSubtitle')} />

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {adminKpis.map((kpi) => (
          <article key={kpi.key} className="rounded-xl border border-white/6 bg-[#211814] p-5">
            <p className="text-[9px] uppercase tracking-[0.18em] text-[#e7dccb]/40">
              {t(kpi.labelKey)}
            </p>
            <p className="mt-2 font-display text-2xl text-[#e7dccb]">{kpi.value}</p>
            <p
              className={cn(
                'mt-1 text-[11px]',
                kpi.delta >= 0 ? 'text-[#8dc194]' : 'text-[#e08b76]',
              )}
            >
              {kpi.delta >= 0 ? '+' : ''}
              {kpi.delta}% · {t('admin.lastDays')}
            </p>
          </article>
        ))}
      </div>

      <div className="mt-5 grid gap-5 lg:grid-cols-[1.5fr_1fr]">
        <AdminPanel title={t('admin.salesPerformance')}>
          <div className="flex h-56 items-end gap-3">
            {salesSeries.map((point) => (
              <div key={point.label} className="flex flex-1 flex-col items-center gap-2">
                <div className="flex h-48 w-full items-end gap-1">
                  <div
                    className="w-1/2 rounded-t-sm bg-white/8"
                    style={{ height: `${(point.previous / maxSales) * 100}%` }}
                  />
                  <div
                    className="w-1/2 rounded-t-sm bg-linear-to-t from-[#a97f22] to-gold"
                    style={{ height: `${(point.current / maxSales) * 100}%` }}
                  />
                </div>
                <span className="text-[9px] uppercase tracking-[0.14em] text-[#e7dccb]/35">
                  {point.label}
                </span>
              </div>
            ))}
          </div>
        </AdminPanel>

        <AdminPanel title={t('admin.topRituals')}>
          <ul className="space-y-4">
            {topRituals.map((ritual) => (
              <li key={ritual.id}>
                <div className="flex items-center justify-between text-sm">
                  <span className="text-[#e7dccb]/80">{ritual.name}</span>
                  <span className="text-gold">{ritual.revenue}</span>
                </div>
                <div className="mt-2 h-1 overflow-hidden rounded-full bg-white/6">
                  <div
                    className="h-full rounded-full bg-linear-to-r from-[#a97f22] to-gold"
                    style={{ width: `${(ritual.sales / topRituals[0].sales) * 100}%` }}
                  />
                </div>
              </li>
            ))}
          </ul>
        </AdminPanel>
      </div>

      <div className="mt-5 grid gap-5 md:grid-cols-2">
        <AdminPanel title="Canaux d’acquisition">
          <ShareList rows={CHANNELS} />
        </AdminPanel>
        <AdminPanel title="Marchés">
          <ShareList rows={MARKETS} />
        </AdminPanel>
      </div>
    </>
  )
}

function ShareList({ rows }: { rows: { label: string; share: number }[] }) {
  return (
    <ul className="space-y-4">
      {rows.map((row) => (
        <li key={row.label}>
          <div className="flex items-center justify-between text-sm">
            <span className="text-[#e7dccb]/75">{row.label}</span>
            <span className="text-[#e7dccb]/45">{row.share}%</span>
          </div>
          <div className="mt-2 h-1 overflow-hidden rounded-full bg-white/6">
            <div
              className="h-full rounded-full bg-linear-to-r from-[#c97b2a] to-gold"
              style={{ width: `${row.share}%` }}
            />
          </div>
        </li>
      ))}
    </ul>
  )
}

export default AdminAnalytics
