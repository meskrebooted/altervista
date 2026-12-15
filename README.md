# App CRUD Dipendenti — AlterVista (my_mesko)

Applicazione PHP + MySQL con CRUD completa, immagini via link (no BLOB), utenti con password hashata, import automatico da Mockaroo con avatar random, ricerca filtrata e paginazione.

## Deploy automatico su AlterVista (FTP)

Il workflow `.github/workflows/ftp-deploy.yml` carica i file su `ftp.mesko.altervista.org` a ogni push su `main`.

Configura una sola volta: **Settings → Secrets and variables → Actions → New repository secret**

- Name: `FTP_PASSWORD`
- Secret: la password FTP dell'account

Poi fai push (o "Run workflow") e i file finiscono online da soli.

## Requisiti del progetto coperti

- CRUD tabella singola (`employees`)
- Informazione non testuale: immagine (solo link/path `image`, mai BLOB)
- CRUD utenti registrati
- Password mai in chiaro (`password_hash` / `password_verify`)
- Modifiche alla tabella solo se autenticati
- Controlli input con regex originali (nome, indirizzo con civico, stipendio, URL immagine, username, password)
- Generazione automatica di 1000+ record via API Mockaroo
- Filtro di ricerca (prepared statement)
- Paginazione
