# Il Festaiolo

Sito web statico per **Il Festaiolo**, realizzato con HTML, CSS e JavaScript vanilla.

## Avvio locale

Dalla cartella del progetto:

```bash
python3 -m http.server 8000
```

Apri <http://localhost:8000>.

## Pubblicazione

Il progetto è pubblicato su GitHub:

<https://github.com/sashujke/sito-festaiolo>

Il deploy automatico su GitHub Pages viene gestito dal workflow
[Deploy static site to GitHub Pages](.github/workflows/pages.yml).

La versione MP4 del video è inclusa nel repository. Il file PHP per l'invio delle recensioni richiede un hosting che supporti PHP 7.3+ e non viene eseguito da GitHub Pages; le richieste sono validate e le recensioni in attesa vengono scritte con accesso concorrente protetto.

## Materiale universitario

Gli esercizi C del primo anno UNIBS sono raccolti in
[`C/UNIBS-primo-anno`](C/UNIBS-primo-anno), con una cartella numerata per
ogni esercizio e istruzioni di compilazione.