-- Parc par typologie (requete legere, sans charger tous les lots).
SELECT
    v.R01_TYPO AS typo,
    COUNT(*) AS total
FROM vacances v
WHERE (:scope_unrestricted = 1 OR v.R01_ESO IN (:scope_agencies))
GROUP BY v.R01_TYPO
ORDER BY total DESC
