{# Charte visuelle Indicatis — Soft Analytics #}

## Direction : pro & coloré (inspiré dashboard soft UI)

Equilibre entre outil de direction et interface accueillante.

## Palette

| Token | Hex ref. | Usage |
|-------|----------|--------|
| Fond `ink-50` | `#F0F2F9` | Arriere-plan lavande clair |
| `brand-500` | `#5C6BC0` | Indigo — sidebar, CTA, series 1 |
| `accent-500` | `#FF8A65` | Corail — highlights, series 2 |
| Cartes | blanc | Conteneurs arrondis (radius 16px) |

## Regles

- **2 couleurs data** : indigo + corail (pas de rainbow)
- **KPI** : fond teinte douce (lavande ou peche), chiffre colore
- **Sidebar** : indigo fonce `#434E7A`, icones blanches, actif en corail
- **Ombres** : douces, teintees indigo (pas de gris plat)
- **Coins** : `rounded-2xl` sur cartes et boutons

Build : `php bin/console tailwind:build`
