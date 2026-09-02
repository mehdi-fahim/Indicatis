UPDATE ACCESS_USER_INDICATIS
SET
    AGENCE = :agence,
    SERVICE = :service,
    IS_ADMIN = :is_admin,
    IS_ACTIVE = :is_active,
    DATE_MAJ = SYSDATE
WHERE UPPER(CODE_UTI) = UPPER(:code_uti)
