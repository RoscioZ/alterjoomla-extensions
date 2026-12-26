# Changelog — Estensioni AlterJoomla!

Registro ufficiale delle modifiche, delle release e della compatibilità con **Joomla! CMS** e **PHP**.

---

## — 2026-12-26

### `plg_schemaorg_website` (Schema.org - WebSite)
- Supporto nativo allo schema `WebSite` nella scheda *Schema* di Joomla! 6 (ideale per la voce di menu *Home*).
- Campi `name`, `alternateName`, `url` (normalizzato tramite `Uri::root()`) e `inLanguage`.
- Collegamento automatico al nodo `Organization` del `@graph`.

### `plg_schemaorg_videoobject` (Schema.org - VideoObject)
- Supporto nativo allo schema `VideoObject` nella scheda *Schema* degli articoli di Joomla! 6.
- Normalizzazione automatica della miniatura locale tramite `SchemaorgPrepareImageTrait` + `Uri::root()` e fallback su miniatura esterna (`thumbnailUrlExternal`).
- Conversione automatica di `uploadDate` in ISO 8601 completo con fuso orario locale e gestione sicura con `try / catch`.
- Conversione durata (`duration`) in formato ISO 8601 (`PTxHxMxS`), supporto a `embedUrl` / `contentUrl` e supporto completo a `creator` (`Person` / `Organization`) con `creatorUrl`.
- Rimossi gli attributi `required="true"` in `forms/schemaorg.xml` per evitare errori di salvataggio sugli articoli senza `VideoObject`.

### `plg_system_schemavideo` (Sistema - Schema VideoObject)
- Plugin di sistema alternativo con interruttore `schemavideo_enabled`, `creatorType`, `creator` e `creatorUrl`.

### `mod_ajtutorial` (Modulo Percorso Guidato AlterJoomla!)
- Navigazione sequenziale tra le tappe dei percorsi didattici di *alterJoomla!* con barra di avanzamento e indice espandibile.

---

## Registro Compatibilità Ambiente

| Versione | Joomla! CMS | PHP | Note |
| :--- | :--- | :--- | :--- |
| `1.0.0` | Joomla! 6.x | PHP 8.4 | Piena compatibilità con `BeforeCompileHeadEvent` e `SchemaorgPluginTrait` |
