# Archivio Nemici di Adam — AlterVista (my_mesko)

Applicazione PHP + MySQL per gestire l’archivio dei nemici di Adam, con immagini, accesso utenti, import CSV/Mockaroo, ricerca e paginazione. Nell’interfaccia il campo `salary` viene mostrato come **Taglia**; il nome del campo nel database e il campo richiesto da Mockaroo restano `salary`.

Quando `employees` è vuota, la numerazione `AUTO_INCREMENT` viene riportata a 1 prima di un nuovo inserimento. Nessun altro dato o campo del database viene modificato da questa operazione.

## Deploy automatico su AlterVista (FTP)

Il workflow `.github/workflows/ftp-deploy.yml` carica i file su `ftp.mesko.altervista.org` a ogni push su `main`.
