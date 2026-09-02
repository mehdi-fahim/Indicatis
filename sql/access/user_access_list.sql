SELECT
    a.CODE_UTI,
    a.AGENCE,
    a.SERVICE,
    a.IS_ADMIN,
    a.IS_ACTIVE,
    a.DATE_CREATE,
    a.DATE_MAJ,
    m.MGUTI_NOM AS NOM,
    m.MGUTI_PRENOM AS PRENOM
FROM ACCESS_USER_INDICATIS a
LEFT JOIN MGUTI m ON m.MGUTI_COD = a.CODE_UTI
WHERE UPPER(a.CODE_UTI) LIKE UPPER(:user_filter)
  AND (
        :service_filter = '%'
        OR UPPER(NVL(a.SERVICE, ' ')) LIKE UPPER(:service_filter)
      )
  AND (
        :agency_filter = '%'
        OR UPPER(NVL(a.AGENCE, ' ')) LIKE UPPER(:agency_filter)
      )
  AND (
        :active_filter = -1
        OR a.IS_ACTIVE = :active_filter
      )
  AND (
        :admin_filter = -1
        OR a.IS_ADMIN = :admin_filter
      )
ORDER BY a.CODE_UTI
