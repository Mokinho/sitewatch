import { useState, type FormEvent } from 'react'
import { ApiError, type Site, type SiteInput } from '../api'

const INTERVALS = [1, 5, 15, 30, 60]

interface Props {
  site?: Site
  onSubmit: (input: SiteInput) => Promise<void>
  onCancel: () => void
}

export function SiteForm({ site, onSubmit, onCancel }: Props) {
  const [name, setName] = useState(site?.name ?? '')
  const [url, setUrl] = useState(site?.url ?? 'https://')
  const [interval, setInterval] = useState(site?.check_interval_minutes ?? 5)
  const [active, setActive] = useState(site?.is_active ?? true)
  const [errors, setErrors] = useState<Record<string, string[]>>({})
  const [saving, setSaving] = useState(false)

  async function submit(e: FormEvent) {
    e.preventDefault()
    setSaving(true)
    setErrors({})
    try {
      await onSubmit({ name, url, check_interval_minutes: interval, is_active: active })
    } catch (err) {
      setErrors(err instanceof ApiError && Object.keys(err.errors).length ? err.errors : { form: [err instanceof Error ? err.message : 'Could not save.'] })
    } finally {
      setSaving(false)
    }
  }

  return (
    <form className="form" onSubmit={submit} noValidate>
      <label className="field">
        <span>Name</span>
        <input value={name} onChange={(e) => setName(e.target.value)} placeholder="Company website" required autoFocus />
        {errors.name && <small className="error">{errors.name[0]}</small>}
      </label>
      <label className="field">
        <span>URL</span>
        <input value={url} onChange={(e) => setUrl(e.target.value)} placeholder="https://example.com" inputMode="url" required />
        {errors.url && <small className="error">{errors.url[0]}</small>}
      </label>
      <label className="field">
        <span>Check every</span>
        <select value={interval} onChange={(e) => setInterval(Number(e.target.value))}>
          {INTERVALS.map((m) => (
            <option key={m} value={m}>{m === 60 ? '1 hour' : `${m} minute${m > 1 ? 's' : ''}`}</option>
          ))}
        </select>
        {errors.check_interval_minutes && <small className="error">{errors.check_interval_minutes[0]}</small>}
      </label>
      {site && (
        <label className="check">
          <input type="checkbox" checked={active} onChange={(e) => setActive(e.target.checked)} />
          <span>Monitoring active</span>
        </label>
      )}
      {errors.form && <p className="error">{errors.form[0]}</p>}
      <div className="form-actions">
        <button type="button" className="btn btn-ghost" onClick={onCancel}>Cancel</button>
        <button type="submit" className="btn btn-primary" disabled={saving}>{saving ? 'Saving…' : site ? 'Save changes' : 'Add site'}</button>
      </div>
    </form>
  )
}
