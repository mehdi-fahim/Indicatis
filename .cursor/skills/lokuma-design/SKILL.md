---
name: lokuma-design
description: >-
  Use when improving Indicatis UI/UX with Lokuma Design Agent, refining Twig
  templates, Tailwind layout, typography, or when the user mentions Lokuma,
  design quality, or visual hierarchy.
---
# Lokuma + Indicatis

## Prerequis

- MCP Lokuma configure dans `.cursor/mcp.json` (voir `mcp.json.example`)
- Charte dans `DESIGN.md` a la racine du projet
- Stack : Symfony Twig + Tailwind v4 (`assets/styles/app.css`)

## Workflow

1. Lire `DESIGN.md` et la direction choisie (A, B ou C)
2. **Appeler Lokuma** (outil MCP) avant de modifier le HTML/Twig :
   - planifier la hierarchie
   - proposer espacements et typo
   - affiner un ecran cible (login, dashboard, vacance, admin acces)
3. Implementer en reutilisant les classes existantes : `panel`, `panel-accent`, `btn-primary`, `data-table`, tokens `@theme`
4. Ne pas introduire React, npm UI libs, ni gradients excessifs
5. Rebuild CSS : `php bin/console tailwind:build`

## Prompts types pour Lokuma

- Login : split-screen institutionnel, or discret, formulaire compact
- Dashboard : cartes KPI, perimetre utilisateur visible
- Vacance : onglets + strip KPI + graphiques Chart.js
- Admin acces : filtres une ligne, toggles admin/actif

## Contraintes metier

- Public COMEX / directions — sobriete, confiance, lisibilite des chiffres
- Francais dans les libelles UI
- Accessibilite : contrastes, focus rings, labels formulaires
