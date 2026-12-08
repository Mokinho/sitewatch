import type { ReactNode } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api'
import { useAuth } from '../auth/AuthContext'

export function Layout({ children }: { children: ReactNode }) {
  const { user, logout } = useAuth()

  return (
    <div className="app">
      {api.isDemo && (
        <div className="demo-bar">
          Live demo with sample data — changes reset when you sign out.{' '}
          <a href="https://github.com/Mokinho/sitewatch" target="_blank" rel="noreferrer">View the code</a>
        </div>
      )}
      <header className="topbar">
        <Link to="/" className="brand">
          <span className="brand-dot" aria-hidden="true" />
          SiteWatch
        </Link>
        {user && (
          <div className="topbar-user">
            <span className="muted">{user.name}</span>
            <button className="btn btn-ghost" onClick={() => void logout()}>Sign out</button>
          </div>
        )}
      </header>
      <main className="container">{children}</main>
      <footer className="footer muted">
        Built with Laravel &amp; React by <a href="https://mokinho.github.io" target="_blank" rel="noreferrer">Faiq Zharfan</a>
      </footer>
    </div>
  )
}
