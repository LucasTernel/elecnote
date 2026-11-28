import { useEffect, useState } from 'react'
import { createRoot } from 'react-dom/client'

const COLORS = [
  { key: 'BLUE', label: 'Bleu' },
  { key: 'WHITE', label: 'Blanc' },
  { key: 'RED', label: 'Rouge' },
]
const LABEL = { BLUE: 'Bleu', WHITE: 'Blanc', RED: 'Rouge' }

// Quotas annuels Tempo : 22 rouges, 43 blancs, le reste en bleu (300 ou 301 selon l'année bissextile)
function quotas(season) {
  const days = (Date.UTC(season + 1, 8, 1) - Date.UTC(season, 8, 1)) / 864e5
  return { RED: 22, WHITE: 43, BLUE: days - 65 }
}

const parisDay = (offset) =>
  new Date(Date.now() + offset * 864e5).toLocaleDateString('sv-SE', { timeZone: 'Europe/Paris' })

function DayChip({ title, color }) {
  return (
    <div className={`chip ${color ? color.toLowerCase() : 'unknown'}`}>
      <span>{title}</span>
      <strong>{color ? LABEL[color] : 'Non publié'}</strong>
    </div>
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

  if (error) return <main><p className="error" role="alert">Erreur : {error}</p></main>
  if (!data) return <main><p aria-busy="true">Chargement…</p></main>

  const today = parisDay(0)
  const byDate = Object.fromEntries(data.days.map((d) => [d.date, d.color]))
  // "Fait" = jours écoulés jusqu'à aujourd'hui inclus (demain est publié mais pas encore consommé)
  const used = { BLUE: 0, WHITE: 0, RED: 0 }
  for (const d of data.days) if (d.date <= today && used[d.color] !== undefined) used[d.color]++
  const quota = quotas(data.season)

  return (
    <main>
      <h1><img src="/logo.svg" alt="ElecNote" width="120" height="124" /></h1>
      <p className="sub">Jours Tempo · saison {data.season}–{data.season + 1}</p>

      <section className="days" aria-label="Couleur du jour">
        <DayChip title="Aujourd'hui" color={byDate[today]} />
        <DayChip title="Demain" color={byDate[parisDay(1)]} />
      </section>

      <section className="cards">
        {COLORS.map(({ key, label }) => (
          <article key={key} className={`card ${key.toLowerCase()}`}>
            <h2>{label}</h2>
            <p className="big">
              {quota[key] - used[key]} <small>restants</small>
            </p>
            <progress max={quota[key]} value={used[key]} aria-label={`Jours ${label.toLowerCase()} utilisés`} />
            <p>{used[key]} / {quota[key]} jours faits</p>
          </article>
        ))}
      </section>
    </main>
  )
}

createRoot(document.getElementById('root')).render(<App />)
