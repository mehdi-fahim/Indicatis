-- Requete de validation de la connexion Oracle.
-- Ne lit aucune donnee metier : uniquement le contexte de session.
SELECT
    USER                                                        AS compte_oracle,
    SYS_CONTEXT('USERENV', 'DB_NAME')                           AS base,
    SYS_CONTEXT('USERENV', 'SERVICE_NAME')                       AS service,
    SYS_CONTEXT('USERENV', 'SESSION_USER')                       AS session_user,
    TO_CHAR(SYSTIMESTAMP, 'DD/MM/YYYY HH24:MI:SS')               AS horodatage,
    SYS_CONTEXT('USERENV', 'LANGUAGE')                           AS jeu_de_caracteres
FROM dual
