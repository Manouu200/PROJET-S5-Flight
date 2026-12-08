# Conventions de commit

Pour garder un historique Git lisible, chaque message de commit commence par un type suivi de deux-points et d’une description courte, écrite à l’infinitif en anglais.

```text
<type>: <description>
```

Exemple :

```text
feat: add login page
```

## Types de commit

| Type | Utilisation | Exemple |
| --- | --- | --- |
| `feat` | Ajout d’une fonctionnalité | `feat: add login page` |
| `fix` | Correction d’un bug | `fix: correct login error` |
| `docs` | Modification de la documentation | `docs: update README` |
| `style` | Mise en forme du code sans changer son comportement | `style: format CSS` |
| `refactor` | Réorganisation du code sans changer son comportement | `refactor: simplify user service` |
| `test` | Ajout ou modification de tests | `test: add login tests` |
| `chore` | Tâche de maintenance | `chore: update dependencies` |
| `perf` | Amélioration des performances | `perf: optimize database query` |
| `build` | Modification du système de compilation ou des dépendances de build | `build: update Vite config` |
| `ci` | Modification de l’intégration continue | `ci: update GitHub Actions` |
| `revert` | Annulation d’un commit précédent | `revert: remove login feature` |

## Bonnes pratiques

- Garder le sujet court et précis, et commencer sa description par un verbe.
- Décrire le changement apporté, pas le travail effectué.
- Éviter le point final et les messages vagues comme `fix: bug` ou `chore: updates`.
- Pour un commit qui annule un autre commit, préciser si utile sa référence dans le corps du message.

Exemples :

```text
feat: add password reset form
fix: prevent empty email submission
docs: document local setup
```
