import { useEffect, useState } from 'react'
import { createRoot } from 'react-dom/client'

const COLORS = [
  { key: 'BLUE', label: 'Bleu' },
  { key: 'WHITE', label: 'Blanc' },
  { key: 'RED', label: 'Rouge' },
]
const LABEL = { BLUE: 'Bleu', WHITE: 'Blanc', RED: 'Rouge' }
const MONTHS = ['Sept', 'Oct', 'Nov', 'Déc', 'Janv', 'Févr', 'Mars', 'Avr', 'Mai', 'Juin', 'Juil', 'Août']

// Quotas annuels Tempo : 22 rouges, 43 blancs, le reste en bleu (300 ou 301 selon l'année bissextile)
function quotas(season) {
  const days = (Date.UTC(season + 1, 8, 1) - Date.UTC(season, 8, 1)) / 864e5
  return { RED: 22, WHITE: 43, BLUE: days - 65 }
}

const parisDay = (offset) =>
  new Date(Date.now() + offset * 864e5).toLocaleDateString('sv-SE', { timeZone: 'Europe/Paris' })

const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches

// Compte de 0 à n (rythmé comme le remplissage de l'anneau)
function useCountUp(n, delay = 500, duration = 1600) {
  const [v, setV] = useState(reduced ? n : 0)
  useEffect(() => {
    if (reduced) return
    let raf
    const t0 = performance.now() + delay
    const tick = (t) => {
      const k = Math.min(1, Math.max(0, (t - t0) / duration))
      setV(Math.round(n * (1 - (1 - k) ** 3)))
      if (k < 1) raf = requestAnimationFrame(tick)
    }
    raf = requestAnimationFrame(tick)
    return () => cancelAnimationFrame(raf)
  }, [n, delay, duration])
  return v
}

const longDate = (iso) =>
  new Date(`${iso}T12:00:00`).toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' })

function Header({ season }) {
  return (
    <header className="header reveal">
      <div className="brand">
        <img src="/favicon.svg" alt="" width="40" height="41" />
        <span className="wordmark">elec<b>note</b></span>
      </div>
      {season && <span className="season">Saison {season}–{season + 1}</span>}
    </header>
  )
}

function DayTile({ title, date, color, i }) {
  const cls = color ? color.toLowerCase() : 'unknown'
  return (
    <article className={`tile reveal ${cls}`} style={{ '--i': i }}>
      <span className="tile-when">{title}</span>
      <span className="tile-date">{longDate(date)}</span>
      <strong className="tile-color">{color ? `Jour ${LABEL[color]}` : 'Pas encore publié'}</strong>
      {!color && <span className="tile-hint">RTE publie la couleur vers 10h40</span>}
    </article>
  )
}

function QuotaCard({ label, color, used, quota, i }) {
  const left = useCountUp(quota - used)
  return (
    <article className={`quota reveal ${color.toLowerCase()}`} style={{ '--p': (used / quota) * 100, '--i': i }}>
      <div className="ring" role="img" aria-label={`${used} jours ${label.toLowerCase()} faits sur ${quota}`}>
        <div className="ring-inner">
          <strong>{left}</strong>
          <span>restants</span>
        </div>
      </div>
      <div className="quota-text">
        <h3>{label}</h3>
        <p><b>{used}</b> / {quota} jours faits</p>
      </div>
    </article>
  )
}

function SeasonCalendar({ season, byDate, today }) {
  return (
    <section className="panel reveal" style={{ '--i': 6 }}>
      <h2>La saison jour par jour</h2>
      <div className="calendar">
        {MONTHS.map((name, i) => {
          const year = i < 4 ? season : season + 1
          const month = (i + 8) % 12
          const count = new Date(Date.UTC(year, month + 1, 0)).getUTCDate()
          return (
            <div className="month" key={name}>
              <span className="month-name">{name}</span>
              <div className="month-days">
                {Array.from({ length: count }, (_, d) => {
                  const iso = `${year}-${String(month + 1).padStart(2, '0')}-${String(d + 1).padStart(2, '0')}`
                  const c = byDate[iso]
                  const d0 = (Date.UTC(year, month, d + 1) - Date.UTC(season, 8, 1)) / 864e5
                  return (
                    <span
                      key={iso}
                      className={`dot ${c ? c.toLowerCase() : ''} ${iso === today ? 'today' : ''}`}
                      style={{ '--d': d0 }}
                      title={`${longDate(iso)}${c ? ` · ${LABEL[c]}` : ''}`}
                    />
                  )
                })}
              </div>
            </div>
          )
        })}
      </div>
      <div className="legend" aria-hidden="true">
        <span><i className="dot blue" /> Bleu</span>
        <span><i className="dot white" /> Blanc</span>
        <span><i className="dot red" /> Rouge</span>
        <span><i className="dot" /> À venir</span>
      </div>
    </section>
  )
}

function App() {
  const [data, setData] = useState(null)
  const [error, setError] = useState(null)

  useEffect(() => {
    fetch('/api/tempo.php')
      .then((r) => r.json())
      .then((d) => (d.error ? setError(d.error) : setData(d)))
      .catch((e) => setError(e.message))
  }, [])

  if (error)
    return (
      <main>
        <Header />
        <p className="panel error" role="alert">Impossible de récupérer les données Tempo : {error}</p>
      </main>
    )
  if (!data)
    return (
      <main aria-busy="true">
        <Header />
        <div className="tiles"><div className="tile skeleton" /><div className="tile skeleton" /></div>
        <div className="quotas"><div className="quota skeleton" /><div className="quota skeleton" /><div className="quota skeleton" /></div>
      </main>
    )

  const today = parisDay(0)
  const tomorrow = parisDay(1)
  const byDate = Object.fromEntries(data.days.map((d) => [d.date, d.color]))
  // "Fait" = jours écoulés jusqu'à aujourd'hui inclus (demain est publié mais pas encore consommé)
  const used = { BLUE: 0, WHITE: 0, RED: 0 }
  for (const d of data.days) if (d.date <= today && used[d.color] !== undefined) used[d.color]++
  const quota = quotas(data.season)

  return (
    <main>
      <Header season={data.season} />

      <section className="tiles" aria-label="Couleur du jour">
        <DayTile title="Aujourd'hui" date={today} color={byDate[today]} i={1} />
        <DayTile title="Demain" date={tomorrow} color={byDate[tomorrow]} i={2} />
      </section>

      <section className="quotas" aria-label="Quotas de la saison">
        {COLORS.map(({ key, label }, i) => (
          <QuotaCard key={key} label={label} color={key} used={used[key]} quota={quota[key]} i={i + 3} />
        ))}
      </section>

      <SeasonCalendar season={data.season} byDate={byDate} today={today} />

      <footer className="reveal" style={{ '--i': 7 }}>Données <a href="https://data.rte-france.com">RTE</a> · offre Tempo EDF</footer>
    </main>
  )
}

createRoot(document.getElementById('root')).render(<App />)
