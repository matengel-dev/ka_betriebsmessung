PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS kunden (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    strasse TEXT,
    plz TEXT,
    ort TEXT,
    bemerkung TEXT
);

CREATE TABLE IF NOT EXISTS anlagen (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    kunde_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    beschreibung TEXT,
    gps_lat REAL,
    gps_lon REAL,
    FOREIGN KEY(kunde_id) REFERENCES kunden(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS messtechniker (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    rolle TEXT,
    telefon TEXT,
    email TEXT
);

CREATE TABLE IF NOT EXISTS messreihe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    kunde_id INTEGER NOT NULL,
    start TEXT NOT NULL,
    ende TEXT NOT NULL,
    messtechniker_id INTEGER,
    laborant_id INTEGER,
    bemerkung TEXT,
    status TEXT DEFAULT 'open',
    FOREIGN KEY(kunde_id) REFERENCES kunden(id) ON DELETE CASCADE,
    FOREIGN KEY(messtechniker_id) REFERENCES messtechniker(id),
    FOREIGN KEY(laborant_id) REFERENCES messtechniker(id)
);

CREATE INDEX IF NOT EXISTS idx_messreihe_kunde_start ON messreihe(kunde_id, start);

CREATE TABLE IF NOT EXISTS temperatur_datei (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    messreihe_id INTEGER NOT NULL,
    dateiname TEXT NOT NULL,
    messdatum TEXT NOT NULL,
    importzeit TEXT,
    anzahl_punkte INTEGER DEFAULT 0,
    valid INTEGER DEFAULT 0,
    bemerkung TEXT,
    FOREIGN KEY(messreihe_id) REFERENCES messreihe(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_tempfile_messreihe ON temperatur_datei(messreihe_id);

CREATE TABLE IF NOT EXISTS measurements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    messreihe_id INTEGER,
    temperatur_datei_id INTEGER,
    sensor_id INTEGER,
    typ TEXT NOT NULL,
    timestamp TEXT NOT NULL,
    wert REAL NOT NULL,
    einheit TEXT,
    qualitaet TEXT DEFAULT 'ok',
    created_at TEXT,
    FOREIGN KEY(messreihe_id) REFERENCES messreihe(id) ON DELETE SET NULL,
    FOREIGN KEY(temperatur_datei_id) REFERENCES temperatur_datei(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_measurements_timestamp ON measurements(timestamp);
CREATE INDEX IF NOT EXISTS idx_measurements_messreihe ON measurements(messreihe_id);
CREATE INDEX IF NOT EXISTS idx_measurements_typ_timestamp ON measurements(typ, timestamp);

CREATE TABLE IF NOT EXISTS lab_parameter_template (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    einheit TEXT,
    reihenfolge INTEGER DEFAULT 0
);

CREATE INDEX IF NOT EXISTS idx_labparam_reihenfolge ON lab_parameter_template(reihenfolge);

CREATE TABLE IF NOT EXISTS lab_values (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    messreihe_id INTEGER NOT NULL,
    datum TEXT NOT NULL,
    parameter_id INTEGER NOT NULL,
    wert REAL,
    created_at TEXT,
    FOREIGN KEY(messreihe_id) REFERENCES messreihe(id) ON DELETE CASCADE,
    FOREIGN KEY(parameter_id) REFERENCES lab_parameter_template(id) ON DELETE RESTRICT,
    UNIQUE(messreihe_id, datum, parameter_id)
);

CREATE INDEX IF NOT EXISTS idx_labvalues_messreihe_datum ON lab_values(messreihe_id, datum);

CREATE TABLE IF NOT EXISTS protokoll_export (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    messreihe_id INTEGER NOT NULL,
    erzeugt TEXT,
    dateipfad TEXT,
    typ TEXT,
    bemerkung TEXT,
    FOREIGN KEY(messreihe_id) REFERENCES messreihe(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_protokoll_export_messreihe ON protokoll_export(messreihe_id);

CREATE TABLE IF NOT EXISTS config (
    key TEXT PRIMARY KEY,
    value TEXT
);