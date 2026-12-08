import { useState } from 'react'
import { api, type SiteInput } from '../api'
import { Modal } from '../components/Modal'
import { SiteForm } from '../components/SiteForm'
import { SiteTable } from '../components/SiteTable'
import { SummaryTiles } from '../components/SummaryTiles'
import { useAsync } from '../lib/useAsync'
import { usePolling } from '../lib/usePolling'

export function DashboardPage() {
  const sites = useAsync(() => api.sites())
  const summary = useAsync(() => api.summary())
  const [adding, setAdding] = useState(false)

  usePolling(() => {
    void sites.reload()
    void summary.reload()
  }, 60_000)

  async function addSite(input: SiteInput) {
    await api.createSite(input)
    setAdding(false)
    await Promise.all([sites.reload(), summary.reload()])
  }

  return (
    <>
      <div className="page-head">
        <div>
          <h1>Dashboard</h1>
          <p className="muted">Refreshes every minute.</p>
        </div>
        <button className="btn btn-primary" onClick={() => setAdding(true)}>Add site</button>
      </div>

      {summary.data && <SummaryTiles summary={summary.data} />}

      {sites.error && <p className="error">{sites.error}</p>}
      {sites.loading && !sites.data ? <div className="skeleton" /> : sites.data && <SiteTable sites={sites.data} />}

      {adding && (
        <Modal title="Add a site" onClose={() => setAdding(false)}>
          <SiteForm onSubmit={addSite} onCancel={() => setAdding(false)} />
        </Modal>
      )}
    </>
  )
}
